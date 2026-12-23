<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\VehicleDetail;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class VehicleController extends Controller
{
    public function update(Request $r, Asset $asset)
    {
        $this->authorize('fleet', $asset);

        $v = $r->validate([
            'registration_plate' => ['nullable', 'string', 'max:20', Rule::unique('vehicle_details', 'registration_plate')->ignore($asset->vehicle?->id)],
            'fuel_type' => ['nullable', 'in:petrol,diesel,hybrid,electric'],
            'odometer_km' => ['required', 'integer', 'min:0'],
            'service_interval_km' => ['required', 'integer', 'min:1000'],
            'insurance_provider' => ['nullable', 'string', 'max:120'],
            'insurance_policy_no' => ['nullable', 'string', 'max:60'],
            'insurance_expiry' => ['nullable', 'date'],
            'road_licence_expiry' => ['nullable', 'date'],
            'assigned_driver_id' => ['nullable', 'exists:users,id'],
        ]);

        $vehicle = VehicleDetail::firstOrNew(['asset_id' => $asset->id]);
        if ((int) $v['odometer_km'] !== (int) $vehicle->odometer_km) {
            $v['odometer_updated_at'] = now(); // manual correction is audited by the Auditable trait
        }
        $vehicle->fill($v)->save();

        return back()->with('status', 'Vehicle details saved.');
    }

    /** Resets the service counter (full maintenance records arrive in Phase 3). */
    public function serviced(Request $r, Asset $asset)
    {
        $this->authorize('fleet', $asset);
        $vehicle = VehicleDetail::firstOrCreate(['asset_id' => $asset->id]);
        $vehicle->update(['last_service_km' => $vehicle->odometer_km, 'last_service_date' => today()]);
        return back()->with('status', 'Service recorded. The next service is due in '.number_format($vehicle->service_interval_km).' km.');
    }
}
