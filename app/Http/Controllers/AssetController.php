<?php

namespace App\Http\Controllers;

use App\Enums\AssetStatus;
use App\Models\{Asset, Branch, Category, Department, Location, Vendor};
use App\Services\ApprovalService;
use Illuminate\Http\Request;

class AssetController extends Controller
{
    public function index(Request $r)
    {
        $this->authorize('viewAny', Asset::class);

        $assets = Asset::visibleTo($r->user())
            ->with(['category', 'branch', 'location', 'holder'])
            ->when($r->q, fn ($q, $s) => $q->where(fn ($w) => $w
                ->where('asset_tag', 'like', "%$s%")->orWhere('name', 'like', "%$s%")->orWhere('serial_number', 'like', "%$s%")))
            ->when($r->category_id, fn ($q, $v) => $q->where('category_id', $v))
            ->when($r->status, fn ($q, $v) => $q->where('status', $v))
            ->latest()->paginate(20)->withQueryString();

        return view('assets.index', [
            'assets' => $assets,
            'categories' => Category::orderBy('name')->get(),
            'statuses' => AssetStatus::cases(),
        ]);
    }

    public function create()
    {
        $this->authorize('create', Asset::class);
        return view('assets.form', ['asset' => new Asset(), ...$this->lookups()]);
    }

    public function store(Request $r)
    {
        $this->authorize('create', Asset::class);
        $data = $this->validated($r);
        abort_unless($r->user()->canManageCategory($data['category_id']), 403, 'Category outside your scope.');

        $asset = Asset::create($data);
        return redirect()->route('assets.show', $asset)->with('status', "Asset {$asset->asset_tag} registered.");
    }

    public function show(Request $r, Asset $asset)
    {
        $this->authorize('view', $asset);
        $asset->load(['category', 'vendor', 'branch', 'department', 'location', 'holder', 'parent', 'children']);

        $extra = [
            'documents' => $asset->documents()->with('uploader')->get(),
            'plans' => $asset->maintenancePlans()->with('asset.vehicle')->get(),
            'orders' => $asset->workOrders()->with('reporter')->limit(8)->get(),
        ];
        if ($asset->category->kind === 'vehicle') {
            $extra += [
                'vehicle' => $asset->vehicle ?? new \App\Models\VehicleDetail(['odometer_km' => 0, 'service_interval_km' => 10000, 'last_service_km' => 0]),
                'trips' => $asset->trips()->with('driver')->latest('started_at')->limit(10)->get(),
                'fuelLogs' => $asset->fuelLogs()->latest('filled_at')->limit(10)->get(),
                'incidents' => $asset->incidents()->latest('occurred_at')->limit(10)->get(),
                'drivers' => \App\Models\User::orderBy('name')->get(['id', 'name']),
            ];
        }

        if (auth()->user()->can('reports.view')) {
            $dep = app(\App\Services\DepreciationService::class);
            $ok = $dep->isDepreciable($asset);
            $extra += ['tco' => $dep->tco($asset), 'depreciable' => $ok, 'exclusion' => $dep->exclusionReason($asset)]
                + ($ok ? ['rules' => $dep->rules($asset), 'bookValue' => $dep->bookValue($asset), 'accumulated' => $dep->accumulated($asset), 'schedule' => $dep->schedule($asset)] : []);
        }
        if ($asset->category->kind === 'movable') {
            $extra['movements'] = $asset->stockMovements()->with('user')->limit(10)->get();
        }
        if ($asset->category->kind === 'ict') {
            $extra += [
                'ict' => $asset->ict ?? new \App\Models\IctDetail(['requires_wipe' => true]),
                'children' => $asset->children()->get(),
                'seats' => $asset->licenseSeats()->with('license')->get(),
                'pendingWipe' => $asset->dataWipes()->whereNull('completed_at')->latest()->first(),
                'licenses' => auth()->user()->can('licenses.manage') ? \App\Models\SoftwareLicense::withCount('seats')->orderBy('name')->get() : collect(),
            ];
        }

        return view('assets.show', [
            ...$extra,
            'asset' => $asset,
            'assignments' => $asset->assignments()->with(['assignee', 'checkedOutBy', 'checkedInBy'])->limit(50)->get(),
            'logs' => $r->user()->can('audit.view') ? $asset->auditLogs()->with('user')->limit(30)->get() : collect(),
            'users' => $r->user()->can('assets.checkout') ? \App\Models\User::orderBy('name')->get(['id', 'name']) : collect(),
            'departments' => Department::orderBy('name')->get(['id', 'name']),
            'locations' => Location::orderBy('name')->get(),
            'allowed' => $asset->status->allowedTransitions(),
        ]);
    }

    public function edit(Asset $asset)
    {
        $this->authorize('update', $asset);
        return view('assets.form', ['asset' => $asset, ...$this->lookups()]);
    }

    public function update(Request $r, Asset $asset)
    {
        $this->authorize('update', $asset);
        $data = $this->validated($r, $asset);
        $msg = 'Asset updated.';

        // Cost edits are high-risk -> maker-checker
        $costChanged = array_key_exists('purchase_cost', $data)
            && round((float) $data['purchase_cost'], 2) !== round((float) $asset->purchase_cost, 2);
        if ($costChanged && \App\Support\Settings::get('approval_cost_edit', true)) {
            app(ApprovalService::class)->request('cost_edit', $asset, ['purchase_cost' => $data['purchase_cost']], $r->input('cost_reason'));
            $msg = 'Asset updated. The cost change was sent for approval.';
            unset($data['purchase_cost']);
        } elseif (! $costChanged) {
            unset($data['purchase_cost']);
        }

        $asset->update($data);
        return redirect()->route('assets.show', $asset)->with('status', $msg);
    }

    public function destroy(Asset $asset)
    {
        $this->authorize('delete', $asset);
        $asset->delete(); // soft delete, audited
        return redirect()->route('assets.index')->with('status', 'Asset deleted.');
    }

    private function lookups(): array
    {
        $cats = auth()->user()->hasRole('super-admin') ? Category::orderBy('name')->get() : auth()->user()->categories;
        return [
            'categories' => $cats,
            'vendors' => Vendor::orderBy('name')->get(),
            'branches' => Branch::orderBy('name')->get(),
            'departments' => Department::orderBy('name')->get(),
            'locations' => Location::orderBy('name')->get(),
        ];
    }

    private function validated(Request $r, ?Asset $asset = null): array
    {
        return $r->validate([
            'category_id' => [$asset ? 'prohibited' : 'required', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'serial_number' => ['nullable', 'string', 'max:100'],
            'vendor_id' => ['nullable', 'exists:vendors,id'],
            'purchase_date' => ['nullable', 'date'],
            'purchase_cost' => ['nullable', 'numeric', 'min:0'],
            'warranty_start' => ['nullable', 'date'],
            'warranty_expiry' => ['nullable', 'date', 'after_or_equal:warranty_start'],
            'condition' => ['nullable', 'in:new,good,fair,poor'],
            'branch_id' => ['required', 'exists:branches,id'],
            'department_id' => ['nullable', 'exists:departments,id'],
            'location_id' => ['nullable', 'exists:locations,id'],
            'quantity' => ['nullable', 'integer', 'min:1'],
            'notes' => ['nullable', 'string'],
        ]);
    }
}
