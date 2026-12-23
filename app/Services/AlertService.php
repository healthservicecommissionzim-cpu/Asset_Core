<?php

namespace App\Services;

use App\Models\{Asset, AssetAssignment, AssetDocument, AlertLog, MaintenancePlan, SoftwareLicense, User, VehicleDetail};
use App\Notifications\AssetAlert;
use Generator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Notification;

/**
 * Scans the register for things that need attention and notifies the right people in-app, by email and by SMS.
 * Each alert has a key (what + which record + how urgent), so people are told once per stage, not every night.
 */
class AlertService
{
    private array $visible = [];
    private array $pools = [];

    /** Days left -> [stage, severity]. Escalates at 30, 14, 7 and 1 days, then once when expired. */
    public static function stage(int $days): array
    {
        return match (true) {
            $days < 0 => ['expired', 'critical'],
            $days <= 1 => ['d1', 'critical'],
            $days <= 7 => ['d7', 'critical'],
            $days <= 14 => ['d14', 'warning'],
            default => ['d30', 'info'],
        };
    }

    public static function when(int $days): string
    {
        return match (true) {
            $days < 0 => 'expired '.abs($days).' day(s) ago',
            $days === 0 => 'expires today',
            default => "expires in {$days} day(s)",
        };
    }

    /** @return array<string,int> number of alerts raised per type */
    public function run(): array
    {
        $counts = [];
        foreach ($this->collect() as $c) {
            if ($this->send($c) !== null) {
                $counts[$c['type']] = ($counts[$c['type']] ?? 0) + 1;
            }
        }
        return $counts;
    }

    // ---------------------------------------------------------------- collectors
    private function collect(): Generator
    {
        $lead = today()->addDays((int) \App\Support\Settings::get('alert_lead_days', 30));
        $days = fn ($date) => (int) round(today()->diffInDays($date, false));

        foreach (Asset::whereNotNull('warranty_expiry')->where('warranty_expiry', '<=', $lead)->where('status', '!=', 'retired')->get() as $a) {
            [$st, $sev] = self::stage($d = $days($a->warranty_expiry));
            yield $this->c('warranty', "warranty:{$a->id}:{$a->warranty_expiry->toDateString()}:{$st}", $sev,
                "Warranty ".self::when($d)." – {$a->name}", "{$a->asset_tag} · {$a->name}: warranty ".self::when($d).'.', route('assets.show', $a), 'assets.update', $a->id);
        }

        foreach (VehicleDetail::with('asset')->get() as $v) {
            if (! $v->asset || $v->asset->status->value === 'retired') {
                continue;
            }
            foreach (['insurance_expiry' => ['vehicle_insurance', 'Insurance'], 'road_licence_expiry' => ['vehicle_licence', 'Road licence']] as $f => [$type, $label]) {
                if ($v->$f && $v->$f->lte($lead)) {
                    [$st, $sev] = self::stage($d = $days($v->$f));
                    yield $this->c($type, "{$type}:{$v->asset_id}:{$v->$f->toDateString()}:{$st}", $sev, "{$label} ".self::when($d)." – {$v->asset->name}",
                        "{$v->asset->asset_tag} · {$v->asset->name}: {$label} ".self::when($d).'.', route('assets.show', $v->asset), 'fleet.manage', $v->asset_id);
                }
            }
            if ($v->serviceStatus() !== 'ok') {
                $over = $v->serviceStatus() === 'overdue';
                yield $this->c('service', "service:{$v->asset_id}:{$v->last_service_km}:{$v->serviceStatus()}", $over ? 'critical' : 'warning',
                    'Service '.($over ? 'overdue' : 'due soon')." – {$v->asset->name}",
                    "{$v->asset->asset_tag} · {$v->asset->name}: ".($over ? 'service overdue by '.number_format(-$v->kmToService()).' km.' : 'service due in '.number_format($v->kmToService()).' km.'),
                    route('assets.show', $v->asset), 'fleet.manage', $v->asset_id);
            }
        }

        foreach (AssetDocument::with('asset.vehicle')->whereNotNull('expires_on')->where('expires_on', '<=', $lead)->get() as $doc) {
            if ($doc->asset->vehicle && in_array($doc->type, ['insurance', 'road_licence'], true)) {
                continue;   // already covered by the vehicle's own insurance / licence dates
            }
            [$st, $sev] = self::stage($d = $days($doc->expires_on));
            yield $this->c('document', "doc:{$doc->id}:{$doc->expires_on->toDateString()}:{$st}", $sev, "{$doc->title} ".self::when($d),
                "{$doc->asset->asset_tag} · {$doc->asset->name}: {$doc->title} ".self::when($d).'.', route('assets.show', $doc->asset), 'documents.manage', $doc->asset_id);
        }

        foreach (SoftwareLicense::whereNotNull('expires_on')->where('expires_on', '<=', $lead)->get() as $l) {
            [$st, $sev] = self::stage($d = $days($l->expires_on));
            yield $this->c('licence', "licence:{$l->id}:{$l->expires_on->toDateString()}:{$st}", $sev, "Licence {$l->name} ".self::when($d),
                "Software licence {$l->name} ".self::when($d).'.', route('licenses.show', $l), 'licenses.manage', null);
        }

        foreach (MaintenancePlan::with('asset.vehicle')->where('active', true)->get() as $p) {
            if (in_array($s = $p->status(), ['due_soon', 'overdue'], true)) {
                yield $this->c('maintenance', "plan:{$p->id}:{$p->last_done_at?->toDateString()}:{$s}", $s === 'overdue' ? 'critical' : 'warning',
                    "Maintenance {$p->dueText()} – {$p->asset->name}", "{$p->asset->asset_tag} · {$p->asset->name}: {$p->title} {$p->dueText()}.",
                    route('assets.show', $p->asset), 'workorders.manage', $p->asset_id);
            }
        }

        foreach (Asset::whereNotNull('min_quantity')->whereColumn('quantity', '<=', 'min_quantity')->get() as $a) {
            yield $this->c('low_stock', "stock:{$a->id}:".now()->format('o-W'), 'warning', "Low stock – {$a->name}",
                "{$a->asset_tag} · {$a->name}: {$a->quantity} left (reorder level {$a->min_quantity}).", route('assets.show', $a), 'stock.manage', $a->id);
        }

        foreach (AssetAssignment::with('asset')->whereNull('checked_in_at')->whereNotNull('due_at')->where('due_at', '<', now())->get() as $as) {
            $late = (int) floor($as->due_at->diffInDays(now()));
            $st = $late < 3 ? 'd1' : ($late < 7 ? 'd3' : ($late < 14 ? 'd7' : 'w'.intdiv($late, 7)));
            yield $this->c('overdue_return', "overdue:{$as->id}:{$st}", 'critical', "Overdue return – {$as->asset->name}",
                "{$as->asset->asset_tag} · {$as->asset->name} was due back {$as->due_at->format('d M Y')}. Please return it.",
                route('assets.show', $as->asset), 'assets.checkout', $as->asset_id, $as->assignee_type === 'user' ? [$as->assignee_id] : []);
        }
    }

    private function c(string $type, string $key, string $sev, string $title, string $body, string $url, ?string $perm, ?int $assetId, array $extra = []): array
    {
        return compact('type', 'key', 'sev', 'title', 'body', 'url', 'perm', 'extra') + ['asset_id' => $assetId];
    }

    // ---------------------------------------------------------------- sending
    /** @return int|null number of people notified, or null if it was already sent / nobody to tell */
    public function send(array $c, array $exclude = []): ?int
    {
        if (AlertLog::where('alert_key', $c['key'])->exists()) {
            return null;
        }
        $users = $this->recipients($c)->reject(fn ($u) => in_array($u->id, $exclude, true))->values();
        if ($users->isEmpty()) {
            return null;   // retried on the next run, once someone is assigned
        }
        if (! AlertLog::insertOrIgnore(['alert_key' => $c['key'], 'type' => $c['type'], 'severity' => $c['sev'], 'title' => $c['title'], 'recipients' => $users->count(), 'created_at' => now()])) {
            return null;
        }
        Notification::send($users, new AssetAlert($c['type'], $c['sev'], $c['title'], $c['body'], $c['url']));
        return $users->count();
    }

    /** Event-driven alert to everyone holding a permission who can see the asset (e.g. a new approval request). */
    public function notifyPermission(string $perm, ?int $assetId, string $type, string $key, string $sev, string $title, string $body, string $url, array $exclude = []): ?int
    {
        return $this->send($this->c($type, $key, $sev, $title, $body, $url, $perm, $assetId), $exclude);
    }

    /** Event-driven alert to specific people. */
    public function notifyUsers(Collection $users, string $type, string $key, string $sev, string $title, string $body, string $url): ?int
    {
        return $this->send($this->c($type, $key, $sev, $title, $body, $url, null, null, $users->pluck('id')->all()));
    }

    private function recipients(array $c): Collection
    {
        $users = collect();
        if ($c['perm']) {
            $users = ($this->pools[$c['perm']] ??= User::permission($c['perm'])->get())
                ->filter(fn (User $u) => ! $c['asset_id'] || $this->canSee($u, $c['asset_id']));
        }
        if ($c['extra']) {
            $users = $users->merge(User::whereIn('id', $c['extra'])->get());
        }
        return $users->unique('id')->values();
    }

    private function canSee(User $u, int $assetId): bool
    {
        $this->visible[$u->id] ??= Asset::visibleTo($u)->pluck('assets.id')->flip()->all();
        return isset($this->visible[$u->id][$assetId]);
    }
}
