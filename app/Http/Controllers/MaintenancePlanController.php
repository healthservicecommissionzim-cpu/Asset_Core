<?php

namespace App\Http\Controllers;

use App\Models\{Asset, MaintenancePlan};
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class MaintenancePlanController extends Controller
{
    public function store(Request $r, Asset $asset)
    {
        $this->authorize('schedule', $asset);

        $v = $r->validate([
            'title' => ['required', 'string', 'max:150'],
            'trigger_type' => ['required', 'in:time,usage'],
            'interval_days' => ['required_if:trigger_type,time', 'nullable', 'integer', 'min:1', 'max:3650'],
            'interval_usage' => ['required_if:trigger_type,usage', 'nullable', 'integer', 'min:1'],
            'usage_unit' => ['required_if:trigger_type,usage', 'nullable', 'in:km,hours'],
            'last_done_at' => ['nullable', 'date', 'before_or_equal:today'],
            'last_done_usage' => ['nullable', 'integer', 'min:0'],
        ]);

        if ($v['trigger_type'] === 'usage' && ! $asset->vehicle) {
            throw ValidationException::withMessages(['trigger_type' => 'Usage-based plans need a vehicle with an odometer or engine-hours reading.']);
        }
        if ($v['trigger_type'] === 'time') {
            $v['interval_usage'] = $v['usage_unit'] = $v['last_done_usage'] = null;
        } else {
            $v['interval_days'] = null;
            $v['last_done_usage'] ??= $asset->vehicle->odometer_km;   // assume serviced now unless told otherwise
        }

        MaintenancePlan::create($v + ['asset_id' => $asset->id, 'created_by' => $r->user()->id]);
        return back()->with('status', 'Maintenance plan added.');
    }

    public function toggle(Request $r, MaintenancePlan $plan)
    {
        $this->authorize('schedule', $plan->asset);
        $plan->update(['active' => ! $plan->active]);
        return back()->with('status', $plan->active ? 'Plan resumed.' : 'Plan paused.');
    }
}
