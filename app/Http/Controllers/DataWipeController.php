<?php

namespace App\Http\Controllers;

use App\Enums\AssetStatus;
use App\Models\DataWipeCheck;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DataWipeController extends Controller
{
    public function complete(Request $r, DataWipeCheck $wipe)
    {
        $this->authorize('wipe', $wipe->asset);
        abort_unless($wipe->isPending(), 409, 'Checklist already completed.');

        // every item must be ticked
        $rules = ['notes' => ['nullable', 'string', 'max:1000']];
        foreach (array_keys(DataWipeCheck::ITEMS) as $k) {
            $rules["items.$k"] = ['accepted'];
        }
        $v = $r->validate($rules, ['items.*.accepted' => 'Every checklist item must be confirmed.']);

        DB::transaction(function () use ($wipe, $r, $v) {
            $wipe->update([
                'items' => array_map(fn () => true, DataWipeCheck::ITEMS),
                'completed_by' => $r->user()->id,
                'completed_at' => now(),
                'notes' => $v['notes'] ?? null,
            ]);

            $asset = $wipe->asset;
            $asset->licenseSeats()->get()->each->delete();   // release licence seats held by this device
            $asset->forceFill(['status' => AssetStatus::InStock])->save();
        });

        return back()->with('status', 'Checklist completed. The asset is back in stock and its licence seats were released.');
    }
}
