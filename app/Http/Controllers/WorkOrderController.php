<?php

namespace App\Http\Controllers;

use App\Models\{Asset, User, WorkOrder, WorkOrderCost};
use App\Services\MaintenanceService;
use DomainException;
use Illuminate\Http\Request;

class WorkOrderController extends Controller
{
    public function index(Request $r)
    {
        $u = $r->user();
        $orders = WorkOrder::visibleTo($u)->with(['asset', 'reporter', 'assignee'])
            ->when($r->status === 'all', fn ($q) => $q, fn ($q) => $q->whereIn('status', ['open', 'in_progress']))
            ->when($r->kind, fn ($q, $k) => $q->where('kind', $k))
            ->when($r->boolean('mine'), fn ($q) => $q->where(fn ($w) => $w->where('reported_by', $u->id)->orWhere('assigned_to', $u->id)))
            ->orderByRaw("field(priority,'urgent','high','normal','low')")->latest('reported_at')->paginate(25)->withQueryString();

        return view('workorders.index', ['orders' => $orders]);
    }

    public function show(Request $r, WorkOrder $workOrder)
    {
        $this->authorize('view', $workOrder);
        $workOrder->load(['asset.category', 'plan', 'reporter', 'assignee', 'costs.logger']);

        return view('workorders.show', [
            'wo' => $workOrder,
            'canManage' => $r->user()->can('manage', $workOrder),
            'showCosts' => $r->user()->can('workorders.manage') || $r->user()->can('reports.view'),
            'staff' => $r->user()->can('workorders.manage') ? User::orderBy('name')->get(['id', 'name']) : collect(),
        ]);
    }

    /** Employees and staff report a fault on an asset they can see. */
    public function store(Request $r, Asset $asset)
    {
        $this->authorize('ticket', $asset);
        $v = $r->validate([
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
            'priority' => ['required', 'in:low,normal,high,urgent'],
        ]);
        $wo = WorkOrder::create($v + ['asset_id' => $asset->id, 'kind' => 'repair', 'reported_by' => $r->user()->id]);

        if (in_array($v['priority'], ['high', 'urgent'], true)) {
            app(\App\Services\AlertService::class)->notifyPermission('workorders.manage', $asset->id, 'ticket', "ticket:{$wo->id}", $v['priority'] === 'urgent' ? 'critical' : 'warning',
                ucfirst($v['priority']).' repair ticket: '.$v['title'], "{$asset->asset_tag} · {$asset->name}: {$v['title']}", route('work-orders.show', $wo), [$r->user()->id]);
        }

        return redirect()->route('work-orders.show', $wo)->with('status', 'Repair ticket submitted.');
    }

    public function assign(Request $r, WorkOrder $workOrder)
    {
        $this->authorize('manage', $workOrder);
        $v = $r->validate(['assigned_to' => ['required', 'exists:users,id']]);
        $workOrder->update($v);
        return back()->with('status', 'Assigned.');
    }

    public function start(Request $r, WorkOrder $workOrder, MaintenanceService $svc)
    {
        $this->authorize('manage', $workOrder);
        return $this->run(fn () => $svc->start($workOrder, $r->user()), 'Work started. The asset is marked In Maintenance.');
    }

    public function complete(Request $r, WorkOrder $workOrder, MaintenanceService $svc)
    {
        $this->authorize('manage', $workOrder);
        $v = $r->validate(['usage' => ['nullable', 'integer', 'min:0'], 'resolution' => ['nullable', 'string', 'max:2000']]);
        return $this->run(fn () => $svc->complete($workOrder, $v['usage'] ?? null, $v['resolution'] ?? null), 'Work order completed.');
    }

    public function cancel(Request $r, WorkOrder $workOrder, MaintenanceService $svc)
    {
        $this->authorize('manage', $workOrder);
        return $this->run(fn () => $svc->cancel($workOrder), 'Work order cancelled.');
    }

    /** Repair cost log: add-only, so the history cannot be quietly rewritten. */
    public function cost(Request $r, WorkOrder $workOrder)
    {
        $this->authorize('manage', $workOrder);
        abort_unless($workOrder->isOpen(), 409, 'Costs can only be added while the work order is open.');
        $v = $r->validate([
            'type' => ['required', 'in:labour,parts,other'],
            'description' => ['required', 'string', 'max:200'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:10000000'],
        ]);
        WorkOrderCost::create($v + ['work_order_id' => $workOrder->id, 'logged_by' => $r->user()->id]);
        return back()->with('status', 'Cost logged.');
    }

    private function run(\Closure $fn, string $ok)
    {
        try {
            $fn();
        } catch (DomainException $e) {
            return back()->withErrors(['work_order' => $e->getMessage()]);
        }
        return back()->with('status', $ok);
    }
}
