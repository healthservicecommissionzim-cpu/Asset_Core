<?php

namespace App\Services;

use App\Enums\AssetStatus;
use App\Models\{AlertLog, Asset, AssetAssignment, AuditLog, Category, FuelLog, ResourceRequest, User, VehicleDetail, VehicleIncident, VehicleTrip, WorkOrder, WorkOrderCost};
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * The charts on each person's dashboard. What is drawn depends on the role, and every chart
 * only counts what that person is allowed to see.
 */
class DashboardCharts
{
    private const GREEN = '#15803d';
    private const BLUE = '#2563eb';
    private const AMBER = '#d97706';
    private const RED = '#dc2626';
    private const GREY = '#9ca3af';

    public function __construct(private User $u, private ?DepreciationService $dep = null)
    {
        $this->dep ??= app(DepreciationService::class);
    }

    /** @return array<int,array{title:string,sub:?string,component:string,data:array,money?:bool,wide?:bool,center?:string}> */
    public function all(): array
    {
        $u = $this->u;

        if ($u->hasRole('super-admin')) {                              // IT – System Administrators
            $keys = ['usersByRole', 'activity', 'statusDonut', 'pipeline', 'alerts'];
        } elseif ($u->hasRole('employee')) {                           // Everyone
            $keys = ['myRequests', 'myItems'];
        } else {
            $keys = [];
            if ($u->can('assets.approve')) array_push($keys, 'costVsNbv', 'depreciation', 'spendCategory', 'repairSpend', 'topTco');   // Accounts
            if ($u->can('requests.procure')) array_push($keys, 'pipeline', 'spendMonth', 'spendCategory', 'topVendors');               // Procurement
            if ($u->can('fleet.manage')) array_push($keys, 'serviceDonut', 'fuelMonth', 'kmMonth', 'compliance', 'incidents');         // Transport Officer
            if ($u->can('assets.update')) array_push($keys, 'statusDonut', 'categoryBars', 'checkouts', 'workOrders', 'pipeline');     // Administration
            $keys = array_values(array_unique($keys));
        }

        return collect($keys)->map(fn ($k) => $this->{$k}())->filter()->values()->all();
    }

    // ------------------------------------------------------------------ helpers
    private function assets() { return Asset::visibleTo($this->u); }
    private function ids() { return Asset::visibleTo($this->u)->select('assets.id'); }

    /** @return Collection<int,Carbon> first day of each of the last $n months, oldest first */
    private function months(int $n): Collection
    {
        return collect(range($n - 1, 0))->map(fn ($i) => now()->startOfMonth()->subMonths($i));
    }

    /** Sums ['date' => Carbon, 'amount' => number] rows into the last $n calendar months. */
    private function monthly(iterable $rows, int $n): array
    {
        $months = $this->months($n);
        $sums = array_fill(0, $n, 0.0);
        foreach ($rows as [$date, $amount]) {
            $i = $months->search(fn ($m) => $date->isSameMonth($m) && $date->isSameYear($m));
            if ($i !== false) {
                $sums[$i] += (float) $amount;
            }
        }
        return [$months->map(fn ($m) => $m->format('M'))->all(), array_map(fn ($v) => round($v, 2), $sums)];
    }

    private function bars(string $title, ?string $sub, array $labels, array $values, bool $money = false, ?string $color = null): ?array
    {
        if (array_sum($values) <= 0) return null;
        $data = [];
        foreach ($labels as $i => $l) $data[] = ['label' => $l, 'value' => $values[$i]] + ($color ? ['color' => $color] : []);
        return ['title' => $title, 'sub' => $sub, 'component' => 'bars', 'data' => $data, 'money' => $money];
    }

    // ------------------------------------------------------------------ Administration
    private function statusDonut(): ?array
    {
        $rows = $this->assets()->selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status');
        $colors = ['in_stock' => self::GREEN, 'deployed' => self::BLUE, 'in_maintenance' => self::AMBER, 'missing' => self::RED, 'retired' => self::GREY];
        $data = collect(AssetStatus::cases())->map(fn ($s) => ['label' => $s->label(), 'value' => (int) ($rows[$s->value] ?? 0), 'color' => $colors[$s->value]])
            ->filter(fn ($d) => $d['value'] > 0)->values()->all();
        return $data ? ['title' => 'Assets by status', 'sub' => 'Everything you can see', 'component' => 'donut', 'data' => $data] : null;
    }

    private function categoryBars(): ?array
    {
        $rows = $this->assets()->selectRaw('category_id, count(*) as c')->groupBy('category_id')->pluck('c', 'category_id');
        $names = Category::whereIn('id', $rows->keys())->pluck('name', 'id');
        $data = $rows->map(fn ($c, $id) => ['label' => $names[$id] ?? '—', 'value' => (int) $c])->sortByDesc('value')->values()->all();
        return $data ? ['title' => 'Assets by category', 'sub' => null, 'component' => 'hbars', 'data' => $data] : null;
    }

    private function checkouts(): ?array
    {
        $from = now()->subWeeks(7)->startOfWeek();
        $weeks = collect(range(0, 7))->map(fn ($i) => $from->copy()->addWeeks($i));
        $out = AssetAssignment::whereIn('asset_id', $this->ids())->where('checked_out_at', '>=', $from)->pluck('checked_out_at');
        $in = AssetAssignment::whereIn('asset_id', $this->ids())->where('checked_in_at', '>=', $from)->pluck('checked_in_at');
        $bucket = fn ($dates) => $weeks->map(fn ($w) => $dates->filter(fn ($d) => $d->between($w, $w->copy()->endOfWeek()))->count())->all();
        $series = [['name' => 'Checked out', 'color' => self::BLUE, 'values' => $bucket($out)], ['name' => 'Returned', 'color' => self::GREEN, 'values' => $bucket($in)]];
        return ['title' => 'Check-outs and returns', 'sub' => 'Per week, last 8 weeks', 'component' => 'line', 'wide' => true,
            'data' => ['labels' => $weeks->map(fn ($w) => $w->format('d M'))->all(), 'series' => $series]];
    }

    private function workOrders(): ?array
    {
        $rows = WorkOrder::visibleTo($this->u)->whereIn('status', ['open', 'in_progress'])->selectRaw('priority, count(*) as c')->groupBy('priority')->pluck('c', 'priority');
        $colors = ['urgent' => self::RED, 'high' => self::AMBER, 'normal' => self::BLUE, 'low' => self::GREY];
        $data = collect($colors)->map(fn ($c, $p) => ['label' => ucfirst($p), 'value' => (int) ($rows[$p] ?? 0), 'color' => $c])->values()->all();
        return array_sum(array_column($data, 'value')) ? ['title' => 'Open repairs and maintenance', 'sub' => 'By priority', 'component' => 'bars', 'data' => $data] : null;
    }

    private function pipeline(): ?array
    {
        $rows = ResourceRequest::visibleTo($this->u)->selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status');
        $colors = ['submitted' => self::AMBER, 'approved' => self::BLUE, 'ordered' => '#7c3aed', 'received' => '#0891b2', 'issued' => self::GREEN];
        $data = collect($colors)->map(fn ($c, $s) => ['label' => ResourceRequest::STATUSES[$s], 'value' => (int) ($rows[$s] ?? 0), 'color' => $c])->values()->all();
        return array_sum(array_column($data, 'value')) ? ['title' => 'Resource requests', 'sub' => 'Where they are in the process', 'component' => 'hbars', 'data' => $data] : null;
    }

    // ------------------------------------------------------------------ Procurement
    private function spendMonth(): ?array
    {
        $rows = $this->assets()->whereNotNull('purchase_cost')->where('purchase_date', '>=', now()->subMonths(5)->startOfMonth())->get(['purchase_date', 'purchase_cost', 'quantity'])
            ->map(fn ($a) => [$a->purchase_date, $a->purchase_cost * max(1, $a->quantity)]);
        [$labels, $values] = $this->monthly($rows, 6);
        return $this->bars('Purchases by month', 'Value of items bought, last 6 months', $labels, $values, true, self::BLUE);
    }

    private function spendCategory(): ?array
    {
        $names = Category::pluck('name', 'id');
        $data = $this->assets()->whereNotNull('purchase_cost')->get(['category_id', 'purchase_cost', 'quantity'])->groupBy('category_id')
            ->map(fn ($g, $id) => ['label' => $names[$id] ?? '—', 'value' => round($g->sum(fn ($a) => $a->purchase_cost * max(1, $a->quantity)), 2)])
            ->filter(fn ($d) => $d['value'] > 0)->sortByDesc('value')->values()->all();
        return $data ? ['title' => 'Value by category', 'sub' => 'Purchase cost of everything registered', 'component' => 'donut', 'data' => $data, 'money' => true] : null;
    }

    private function topVendors(): ?array
    {
        $data = $this->assets()->whereNotNull('vendor_id')->whereNotNull('purchase_cost')->with('vendor:id,name')->get(['vendor_id', 'purchase_cost', 'quantity'])
            ->groupBy(fn ($a) => $a->vendor->name)->map(fn ($g, $n) => ['label' => $n, 'value' => round($g->sum(fn ($a) => $a->purchase_cost * max(1, $a->quantity)), 2)])
            ->sortByDesc('value')->take(5)->values()->all();
        return $data ? ['title' => 'Top suppliers', 'sub' => 'By value bought', 'component' => 'hbars', 'data' => $data, 'money' => true] : null;
    }

    // ------------------------------------------------------------------ Transport Officer
    private function serviceDonut(): ?array
    {
        $g = VehicleDetail::whereIn('asset_id', $this->ids())->get()->groupBy(fn ($v) => $v->serviceStatus());
        $data = collect(['ok' => ['Up to date', self::GREEN], 'due_soon' => ['Due soon', self::AMBER], 'overdue' => ['Overdue', self::RED]])
            ->map(fn ($m, $k) => ['label' => $m[0], 'value' => ($g[$k] ?? collect())->count(), 'color' => $m[1]])->filter(fn ($d) => $d['value'] > 0)->values()->all();
        return $data ? ['title' => 'Vehicle service status', 'sub' => 'Service every 10,000 km', 'component' => 'donut', 'data' => $data, 'center' => (string) array_sum(array_column($data, 'value'))] : null;
    }

    private function fuelMonth(): ?array
    {
        $rows = FuelLog::whereIn('asset_id', $this->ids())->where('filled_at', '>=', now()->subMonths(5)->startOfMonth())->get(['filled_at', 'total_cost'])->map(fn ($f) => [$f->filled_at, $f->total_cost]);
        [$labels, $values] = $this->monthly($rows, 6);
        return $this->bars('Fuel spend by month', 'Last 6 months', $labels, $values, true, self::AMBER);
    }

    private function kmMonth(): ?array
    {
        $rows = VehicleTrip::whereIn('asset_id', $this->ids())->where('started_at', '>=', now()->subMonths(5)->startOfMonth())->get(['started_at', 'start_odometer', 'end_odometer'])
            ->map(fn ($t) => [$t->started_at, $t->end_odometer - $t->start_odometer]);
        [$labels, $values] = $this->monthly($rows, 6);
        return array_sum($values) > 0 ? ['title' => 'Kilometres driven', 'sub' => 'Per month, from logged trips', 'component' => 'line',
            'data' => ['labels' => $labels, 'series' => [['name' => 'km', 'color' => self::BLUE, 'values' => $values]]]] : null;
    }

    private function compliance(): ?array
    {
        $buckets = ['Expired' => 0, '0–30 days' => 0, '31–60' => 0, '61–90' => 0, 'Later' => 0];
        foreach (VehicleDetail::whereIn('asset_id', $this->ids())->get(['insurance_expiry', 'road_licence_expiry']) as $v) {
            foreach ([$v->insurance_expiry, $v->road_licence_expiry] as $d) {
                if (! $d) continue;
                $days = (int) round(today()->diffInDays($d, false));
                $buckets[match (true) { $days < 0 => 'Expired', $days <= 30 => '0–30 days', $days <= 60 => '31–60', $days <= 90 => '61–90', default => 'Later' }]++;
            }
        }
        $colors = [self::RED, self::AMBER, '#eab308', '#84cc16', self::GREEN];
        $data = [];
        foreach (array_keys($buckets) as $i => $l) $data[] = ['label' => $l, 'value' => $buckets[$l], 'color' => $colors[$i]];
        return array_sum($buckets) ? ['title' => 'Insurance and road licences', 'sub' => 'When they expire', 'component' => 'bars', 'data' => $data] : null;
    }

    private function incidents(): ?array
    {
        $rows = VehicleIncident::whereIn('asset_id', $this->ids())->where('occurred_at', '>=', now()->subYear())->selectRaw('type, count(*) as c')->groupBy('type')->pluck('c', 'type');
        $labels = ['accident', 'breakdown', 'damage', 'theft', 'other'];
        return $this->bars('Incidents', 'Last 12 months, by type', array_map('ucfirst', $labels), array_map(fn ($l) => (int) ($rows[$l] ?? 0), $labels), false, self::RED);
    }

    // ------------------------------------------------------------------ Accounts
    private function depreciable(): Collection
    {
        return $this->assets()->with('category')->whereNotNull('purchase_cost')->whereNotNull('purchase_date')->get()->filter(fn ($a) => $this->dep->isDepreciable($a));
    }

    private function costVsNbv(): ?array
    {
        $groups = $this->depreciable()->groupBy(fn ($a) => $a->category->name)->map(fn ($g, $name) => ['label' => $name,
            'values' => [round($g->sum(fn ($a) => $this->dep->totalCost($a)), 2), round($g->sum(fn ($a) => $this->dep->bookValue($a)), 2)]])->values()->all();
        return $groups ? ['title' => 'Cost and net book value', 'sub' => 'By category', 'component' => 'grouped', 'money' => true,
            'data' => ['names' => ['Cost', 'Net book value'], 'colors' => [self::GREY, self::GREEN], 'groups' => $groups]] : null;
    }

    private function depreciation(): ?array
    {
        $assets = $this->depreciable();
        $year = now()->year;
        $labels = $values = [];
        foreach (range($year - 1, $year + 3) as $y) {
            $labels[] = (string) $y;
            $values[] = round($assets->sum(fn ($a) => $this->dep->expenseForYear($a, $y)), 2);
        }
        $r = $this->bars('Depreciation expense by year', 'This year and the next three', $labels, $values, true, self::BLUE);
        if ($r) $r['data'][1]['color'] = self::GREEN;   // the current year stands out
        return $r;
    }

    private function repairSpend(): ?array
    {
        $rows = WorkOrderCost::whereHas('workOrder', fn ($q) => $q->whereIn('asset_id', $this->ids()))->where('created_at', '>=', now()->subMonths(5)->startOfMonth())
            ->get(['amount', 'created_at'])->map(fn ($c) => [$c->created_at, $c->amount]);
        [$labels, $values] = $this->monthly($rows, 6);
        return $this->bars('Repair spend by month', 'Parts, labour and other', $labels, $values, true, self::AMBER);
    }

    private function topTco(): ?array
    {
        $assets = $this->assets()->whereNotNull('purchase_cost')->orderByDesc('purchase_cost')->limit(300)->get();
        $tco = $this->dep->tcoFor($assets);
        $data = $assets->map(fn ($a) => ['label' => "{$a->asset_tag} · ".Str::limit($a->name, 22), 'value' => $tco[$a->id]['total']])->sortByDesc('value')->take(5)->values()->all();
        return $data ? ['title' => 'Most expensive to own', 'sub' => 'Purchase + repairs + fuel', 'component' => 'hbars', 'data' => $data, 'money' => true] : null;
    }

    // ------------------------------------------------------------------ IT
    private function usersByRole(): ?array
    {
        $data = User::where('is_active', true)->with('roles')->get()->groupBy(fn ($u) => $u->getRoleNames()->first() ?? 'none')
            ->map(fn ($g, $role) => ['label' => Str::before(config("hsc.role_labels.{$role}", $role), ' – '), 'value' => $g->count()])->sortByDesc('value')->values()->all();
        return $data ? ['title' => 'Active users by department', 'sub' => null, 'component' => 'donut', 'data' => $data] : null;
    }

    private function activity(): ?array
    {
        $days = collect(range(13, 0))->map(fn ($i) => now()->subDays($i)->startOfDay());
        $dates = AuditLog::where('created_at', '>=', $days->first())->pluck('created_at');
        $values = $days->map(fn ($d) => $dates->filter(fn ($x) => $x->isSameDay($d))->count())->all();
        return $this->bars('System activity', 'Recorded actions per day, last 14 days', $days->map(fn ($d) => $d->format('d'))->all(), $values, false, self::BLUE);
    }

    private function alerts(): ?array
    {
        $data = AlertLog::where('created_at', '>=', now()->subDays(30))->selectRaw('type, count(*) as c')->groupBy('type')->orderByDesc('c')->pluck('c', 'type')
            ->map(fn ($c, $t) => ['label' => Str::headline($t), 'value' => (int) $c])->values()->all();
        return $data ? ['title' => 'Alerts raised', 'sub' => 'Last 30 days, by type', 'component' => 'hbars', 'data' => $data] : null;
    }

    // ------------------------------------------------------------------ Everyone
    private function myRequests(): ?array
    {
        $stage = ['submitted' => [20, '#d97706'], 'approved' => [45, '#2563eb'], 'ordered' => [65, '#7c3aed'], 'received' => [85, '#0891b2']];
        $data = ResourceRequest::where('requested_by', $this->u->id)->whereIn('status', array_keys($stage))->latest()->limit(6)->get()
            ->map(fn ($r) => ['label' => "{$r->reference} · {$r->title}", 'stage' => ResourceRequest::STATUSES[$r->status], 'percent' => $r->status === 'approved' && $r->route === 'stock' ? 70 : $stage[$r->status][0],
                'color' => $stage[$r->status][1], 'url' => route('requests.show', $r)])->all();
        return ['title' => 'My requests', 'sub' => 'How far each one has got', 'component' => 'steps', 'data' => $data];
    }

    private function myItems(): ?array
    {
        $rows = $this->assets()->selectRaw('category_id, count(*) as c')->groupBy('category_id')->pluck('c', 'category_id');
        $names = Category::whereIn('id', $rows->keys())->pluck('name', 'id');
        $data = $rows->map(fn ($c, $id) => ['label' => $names[$id] ?? '—', 'value' => (int) $c])->values()->all();
        return $data ? ['title' => 'Items assigned to me', 'sub' => 'By type', 'component' => 'donut', 'data' => $data] : null;
    }
}
