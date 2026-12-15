<?php

namespace App\Http\Controllers;

use App\Enums\AssetStatus;
use App\Models\Asset;
use App\Services\{ApprovalService, CustodyService};
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class StatusController extends Controller
{
    public function update(Request $r, Asset $asset, CustodyService $custody, ApprovalService $approvals)
    {
        $this->authorize('status', $asset);

        $v = $r->validate(['status' => ['required', Rule::enum(AssetStatus::class)], 'reason' => ['nullable', 'string', 'max:500']]);
        $to = AssetStatus::from($v['status']);

        if (! $asset->status->canTransitionTo($to)) {
            return back()->withErrors(['status' => "Cannot move from {$asset->status->label()} to {$to->label()}."]);
        }
        if ($to === AssetStatus::Deployed) {
            return back()->withErrors(['status' => 'Use Check-out to deploy an asset.']);
        }

        if ($to === AssetStatus::InStock && $asset->dataWipes()->whereNull('completed_at')->exists()) {
            return back()->withErrors(['status' => 'Complete the data-wipe checklist first.']);
        }

        // Retire / dispose = maker-checker
        if ($to === AssetStatus::Retired && \App\Support\Settings::get('approval_disposal', true)) {
            $approvals->request('disposal', $asset, [], $v['reason'] ?? null);
            return back()->with('status', 'Disposal submitted for approval.');
        }

        if ($asset->openAssignment) {
            if ($to !== AssetStatus::Missing && $to !== AssetStatus::InMaintenance) {
                return back()->withErrors(['status' => 'Check the asset in first.']);
            }
            $custody->checkIn($asset, $r->user(), null, 'Closed: marked '.$to->label().'. '.($v['reason'] ?? ''));
            $asset->refresh();
        }

        $asset->forceFill(['status' => $to])->save();
        return back()->with('status', 'Status updated.');
    }
}
