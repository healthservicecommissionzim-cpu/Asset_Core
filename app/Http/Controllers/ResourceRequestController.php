<?php

namespace App\Http\Controllers;

use App\Models\{Asset, Branch, Category, Location, ResourceRequest};
use App\Services\RequestWorkflow;
use DomainException;
use Illuminate\Http\Request;

class ResourceRequestController extends Controller
{
    public function __construct(private RequestWorkflow $flow) {}

    public function index(Request $r)
    {
        $u = $r->user();
        $tab = in_array($r->query('tab'), ['mine', 'action', 'all'], true) ? $r->query('tab') : (ResourceRequest::visibleTo($u)->actionableBy($u)->exists() ? 'action' : 'mine');

        $q = ResourceRequest::visibleTo($u)->with(['requester', 'category'])
            ->when($tab === 'mine', fn ($q) => $q->where('requested_by', $u->id))
            ->when($tab === 'action', fn ($q) => $q->actionableBy($u))
            ->when($r->status, fn ($q, $s) => $q->where('status', $s))
            ->orderByRaw("field(urgency,'urgent','high','normal','low')")->latest();

        return view('requests.index', [
            'requests' => $q->paginate(20)->withQueryString(), 'tab' => $tab,
            'actionCount' => ResourceRequest::visibleTo($u)->actionableBy($u)->count(),
        ]);
    }

    public function create()
    {
        return view('requests.create', ['categories' => Category::orderBy('name')->get()]);
    }

    public function store(Request $r)
    {
        $v = $r->validate([
            'category_id' => ['required', 'exists:categories,id'],
            'title' => ['required', 'string', 'max:150'],
            'quantity' => ['required', 'integer', 'min:1', 'max:1000'],
            'urgency' => ['required', 'in:low,normal,high,urgent'],
            'needed_by' => ['nullable', 'date', 'after_or_equal:today'],
            'justification' => ['required', 'string', 'min:10', 'max:2000'],
        ]);
        $req = $this->flow->submit($r->user(), $v);
        return redirect()->route('requests.show', $req)->with('status', "Request {$req->reference} submitted.");
    }

    public function show(Request $r, ResourceRequest $resourceRequest)
    {
        $this->authorize('view', $resourceRequest);
        $req = $resourceRequest->load(['requester', 'category', 'department', 'vendor', 'decider', 'assets']);
        $u = $r->user();

        $canProcure = $u->can('procure', $req);
        $canIssue = $u->can('issue', $req) && $req->remaining() > 0 && (($req->status === 'approved' && $req->route === 'stock') || $req->status === 'received');
        return view('requests.show', [
            'req' => $req,
            'canApprove' => $req->status === 'submitted' && $u->can('approve', $req),
            'canProcure' => $canProcure,
            'canIssue' => $canIssue,
            'canCancel' => in_array($req->status, ['submitted', 'approved', 'ordered'], true) && $u->can('cancel', $req),
            'stock' => $canIssue ? Asset::visibleTo($u)->where('category_id', $req->category_id)->where('status', 'in_stock')
                ->where(fn ($q) => $q->whereNull('request_id')->orWhere('request_id', $req->id))->orderBy('asset_tag')->limit(200)->get() : collect(),
            'branches' => $canProcure ? Branch::orderBy('name')->get() : collect(),
            'locations' => $canProcure ? Location::orderBy('name')->get() : collect(),
        ]);
    }

    public function approve(Request $r, ResourceRequest $resourceRequest)
    {
        $this->authorize('approve', $resourceRequest);
        $v = $r->validate(['route' => ['required', 'in:stock,procure'], 'note' => ['nullable', 'string', 'max:1000']]);
        return $this->run(fn () => $this->flow->approve($resourceRequest, $r->user(), $v['route'], $v['note'] ?? null), 'Request approved.');
    }

    public function reject(Request $r, ResourceRequest $resourceRequest)
    {
        $this->authorize('approve', $resourceRequest);
        $v = $r->validate(['note' => ['required', 'string', 'max:1000']], ['note.required' => 'Say why the request is declined.']);
        return $this->run(fn () => $this->flow->reject($resourceRequest, $r->user(), $v['note']), 'Request declined.');
    }

    public function order(Request $r, ResourceRequest $resourceRequest)
    {
        $this->authorize('procure', $resourceRequest);
        $v = $r->validate([
            'vendor' => ['required', 'string', 'max:150'], 'po_number' => ['required', 'string', 'max:60'],
            'expected_at' => ['nullable', 'date'], 'estimated_cost' => ['nullable', 'numeric', 'min:0'],
        ]);
        return $this->run(fn () => $this->flow->order($resourceRequest, $r->user(), $v), 'Order recorded.');
    }

    public function receive(Request $r, ResourceRequest $resourceRequest)
    {
        $this->authorize('procure', $resourceRequest);
        $v = $r->validate([
            'unit_cost' => ['required', 'numeric', 'min:0'], 'purchase_date' => ['required', 'date', 'before_or_equal:today'],
            'warranty_expiry' => ['nullable', 'date'], 'branch_id' => ['required', 'exists:branches,id'], 'location_id' => ['nullable', 'exists:locations,id'],
            'serials' => ['nullable', 'string', 'max:20000'],
        ]);
        return $this->run(fn () => $this->flow->receive($resourceRequest, $r->user(), $v), 'Goods received and registered as assets.');
    }

    public function issue(Request $r, ResourceRequest $resourceRequest)
    {
        $this->authorize('issue', $resourceRequest);
        $v = $r->validate(['assets' => ['required', 'array', 'min:1'], 'assets.*' => ['integer']], ['assets.required' => 'Tick the items to hand over.']);
        return $this->run(fn () => $this->flow->issue($resourceRequest, $r->user(), $v['assets']), 'Issued to the requester.');
    }

    public function cancel(Request $r, ResourceRequest $resourceRequest)
    {
        $this->authorize('cancel', $resourceRequest);
        return $this->run(fn () => $this->flow->cancel($resourceRequest), 'Request cancelled.');
    }

    private function run(\Closure $fn, string $ok)
    {
        try {
            $fn();
        } catch (DomainException $e) {
            return back()->withErrors(['request' => $e->getMessage()])->withInput();
        }
        return back()->with('status', $ok);
    }
}
