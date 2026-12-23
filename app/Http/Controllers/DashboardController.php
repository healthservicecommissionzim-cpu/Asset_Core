<?php

namespace App\Http\Controllers;

use App\Enums\AssetStatus;
use App\Models\{ApprovalRequest, Asset, AssetAssignment, AuditLog, Category};
use Illuminate\Http\Request;

/** Landing page after sign-in. Everything is scoped to what the user may see. */
class DashboardController extends Controller
{
    public function __invoke(Request $r)
    {
        $u = $r->user();
        $scope = fn () => Asset::visibleTo($u);
        $employee = $u->hasRole('employee');

        $byStatus = $scope()->selectRaw('status, count(*) c')->groupBy('status')->pluck('c', 'status');
        $byCategory = $scope()->selectRaw('category_id, count(*) c')->groupBy('category_id')->pluck('c', 'category_id');

        $unsigned = AssetAssignment::with('asset')
            ->where('requires_ack', true)->whereNull('ack_at')->whereNull('checked_in_at')
            ->when($employee, fn ($q) => $q->where('assignee_type', 'user')->where('assignee_id', $u->id))
            ->whereIn('asset_id', $scope()->select('assets.id'))->get();

        $pending = $u->can('assets.approve')
            ? ApprovalRequest::pending()->where('requested_by', '!=', $u->id)
                ->where('subject_type', 'asset')->whereIn('subject_id', $scope()->select('assets.id'))->count()
            : 0;

        $fleet = \App\Models\VehicleDetail::with('asset')
            ->whereIn('asset_id', $scope()->select('assets.id'))->get()
            ->flatMap(function ($v) {
                $out = [];
                foreach (['road_licence_expiry' => 'Road licence', 'insurance_expiry' => 'Insurance'] as $f => $label) {
                    if ($v->$f && $v->$f->lte(today()->addDays(30))) {
                        $out[] = [$v->asset, $label.($v->$f->isPast() ? ' expired ' : ' expires ').$v->$f->diffForHumans()];
                    }
                }
                if ($v->serviceStatus() !== 'ok') {
                    $out[] = [$v->asset, 'service '.($v->serviceStatus() === 'overdue' ? 'overdue' : 'due in '.number_format($v->kmToService()).' km')];
                }
                return $out;
            });

        $licences = $u->can('licenses.view')
            ? \App\Models\SoftwareLicense::whereNotNull('expires_on')->where('expires_on', '<=', today()->addDays(30))->orderBy('expires_on')->limit(8)->get()
            : collect();
        $wipes = \App\Models\DataWipeCheck::with('asset')->whereNull('completed_at')
            ->whereIn('asset_id', $scope()->select('assets.id'))->limit(8)->get();

        $lowStock = $scope()->whereNotNull('min_quantity')->whereColumn('quantity', '<=', 'min_quantity')->limit(8)->get();
        $overdue = $u->can('assets.checkout')
            ? AssetAssignment::with(['asset', 'assignee'])->whereNull('checked_in_at')->whereNotNull('due_at')->where('due_at', '<', now())
                ->whereIn('asset_id', $scope()->select('assets.id'))->orderBy('due_at')->limit(8)->get()
            : collect();
        $signoffs = $u->can('audits.signoff')
            ? \App\Models\AuditSession::visibleTo($u)->where('status', 'submitted')->where('started_by', '!=', $u->id)->count() : 0;

        $plansDue = $u->can('workorders.manage')
            ? \App\Models\MaintenancePlan::with('asset.vehicle')->where('active', true)->whereIn('asset_id', $scope()->select('assets.id'))->get()
                ->filter(fn ($p) => in_array($p->status(), ['due_soon', 'overdue'], true))->take(8)
            : collect();
        $openTickets = \App\Models\WorkOrder::visibleTo($u)->whereIn('status', ['open', 'in_progress'])
            ->when(! $u->can('workorders.manage'), fn ($q) => $q->where('reported_by', $u->id));
        $urgent = (clone $openTickets)->where('priority', 'urgent')->count();
        $ticketCount = (clone $openTickets)->count();

        $requestsAction = \App\Models\ResourceRequest::visibleTo($u)->actionableBy($u)->count();
        $myOpenRequests = \App\Models\ResourceRequest::where('requested_by', $u->id)->whereNotIn('status', ['rejected', 'issued', 'cancelled'])->count();

        return view('dashboard', [
            'charts' => (new \App\Services\DashboardCharts($u))->all(),
            'requestsAction' => $requestsAction, 'myOpenRequests' => $myOpenRequests,
            'plansDue' => $plansDue, 'urgent' => $urgent, 'ticketCount' => $ticketCount,
            'lowStock' => $lowStock, 'overdue' => $overdue, 'signoffs' => $signoffs,
            'licences' => $licences,
            'wipes' => $wipes,
            'fleet' => $fleet,
            'employee' => $employee,
            'total' => $scope()->count(),
            'byStatus' => $byStatus,
            'statuses' => AssetStatus::cases(),
            'categories' => Category::whereIn('id', $byCategory->keys())->get()->map(fn ($c) => [$c->name, $byCategory[$c->id]]),
            'value' => $u->hasRole('employee') ? null : $scope()->sum('purchase_cost'),
            'nbv' => $u->can('reports.view') ? $this->netBookValue($scope()->with('category')->get()) : null,
            'expiring' => $scope()->whereBetween('warranty_expiry', [today(), today()->addDays(30)])->orderBy('warranty_expiry')->limit(8)->get(),
            'missing' => $scope()->where('status', AssetStatus::Missing->value)->limit(8)->get(),
            'unsigned' => $unsigned,
            'pending' => $pending,
            'mine' => $employee ? $scope()->latest()->limit(20)->get() : collect(),
            'recent' => $u->can('audit.view') ? AuditLog::with('user')->latest('id')->limit(6)->get() : collect(),
        ]);
    }

    private function netBookValue($assets): float
    {
        $dep = app(\App\Services\DepreciationService::class);
        return $assets->filter(fn ($a) => $dep->isDepreciable($a))->sum(fn ($a) => $dep->bookValue($a));
    }
}
