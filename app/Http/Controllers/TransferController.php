<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Services\ApprovalService;
use Illuminate\Http\Request;

/** Inter-branch transfer -> maker-checker */
class TransferController extends Controller
{
    public function store(Request $r, Asset $asset, ApprovalService $approvals)
    {
        $this->authorize('update', $asset);
        $v = $r->validate([
            'branch_id' => ['required', 'exists:branches,id'],
            'location_id' => ['nullable', 'exists:locations,id'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);
        if ((int) $v['branch_id'] === $asset->branch_id) {
            return back()->withErrors(['branch_id' => 'Asset is already in that branch.']);
        }
        if (! \App\Support\Settings::get('approval_transfer', true)) {
            $asset->update(['branch_id' => $v['branch_id'], 'location_id' => $v['location_id'] ?? null]);
            return back()->with('status', 'Asset transferred.');
        }
        $approvals->request('branch_transfer', $asset, ['branch_id' => $v['branch_id'], 'location_id' => $v['location_id'] ?? null], $v['reason'] ?? null);
        return back()->with('status', 'Transfer submitted for approval.');
    }
}
