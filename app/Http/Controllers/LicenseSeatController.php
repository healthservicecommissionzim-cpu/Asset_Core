<?php

namespace App\Http\Controllers;

use App\Models\{Asset, LicenseSeat, SoftwareLicense};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LicenseSeatController extends Controller
{
    /** From the licence page: give a seat to a device (by tag) or to a person. */
    public function assign(Request $r, SoftwareLicense $license)
    {
        abort_unless($r->user()->can('licenses.manage'), 403);
        $v = $r->validate([
            'asset_tag' => ['nullable', 'exists:assets,asset_tag'],
            'user_id' => ['nullable', 'exists:users,id'],
        ]);
        if (filled($v['asset_tag'] ?? null) === filled($v['user_id'] ?? null)) {
            throw ValidationException::withMessages(['seat' => 'Choose either a device or a person.']);
        }

        $assetId = null;
        if (filled($v['asset_tag'] ?? null)) {
            $asset = Asset::where('asset_tag', $v['asset_tag'])->firstOrFail();
            $this->authorize('view', $asset);
            $assetId = $asset->id;
        }

        $this->grant($license, $assetId, $v['user_id'] ?? null, $r->user()->id);
        return back()->with('status', 'Seat assigned.');
    }

    /** From an asset page. */
    public function assignToAsset(Request $r, Asset $asset)
    {
        abort_unless($r->user()->can('licenses.manage'), 403);
        $this->authorize('view', $asset);
        $v = $r->validate(['license_id' => ['required', 'exists:software_licenses,id']]);
        $this->grant(SoftwareLicense::findOrFail($v['license_id']), $asset->id, null, $r->user()->id);
        return back()->with('status', 'Licence seat assigned to this device.');
    }

    public function release(Request $r, LicenseSeat $seat)
    {
        abort_unless($r->user()->can('licenses.manage'), 403);
        $seat->delete(); // audited
        return back()->with('status', 'Seat released.');
    }

    private function grant(SoftwareLicense $license, ?int $assetId, ?int $userId, int $by): void
    {
        DB::transaction(function () use ($license, $assetId, $userId, $by) {
            $l = SoftwareLicense::whereKey($license->id)->lockForUpdate()->firstOrFail(); // serialise concurrent assignments

            if ($l->expires_on && $l->expires_on->isPast()) {
                throw ValidationException::withMessages(['seat' => 'This licence has expired.']);
            }
            if ($l->seats()->count() >= $l->seats_total) {
                throw ValidationException::withMessages(['seat' => 'No seats left on this licence.']);
            }
            if ($l->seats()->where('asset_id', $assetId)->where('user_id', $userId)->exists()) {
                throw ValidationException::withMessages(['seat' => 'That seat is already assigned.']);
            }
            LicenseSeat::create(['software_license_id' => $l->id, 'asset_id' => $assetId, 'user_id' => $userId, 'assigned_by' => $by]);
        });
    }
}
