<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\VehicleDetail;
use App\Models\VehicleTrip;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TripController extends Controller
{
    /** Trip / odometer logging – allowed for the employee the vehicle is checked out to, and for fleet staff. */
    public function store(Request $r, Asset $asset)
    {
        $this->authorize('logTrip', $asset);

        $v = $r->validate([
            'start_odometer' => ['required', 'integer', 'min:0'],
            'end_odometer' => ['required', 'integer', 'gte:start_odometer'],
            'started_at' => ['required', 'date', 'before_or_equal:now'],
            'ended_at' => ['required', 'date', 'after_or_equal:started_at', 'before_or_equal:now'],
            'origin' => ['nullable', 'string', 'max:120'],
            'destination' => ['nullable', 'string', 'max:120'],
            'purpose' => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($asset, $v, $r) {
            VehicleDetail::firstOrCreate(['asset_id' => $asset->id]);
            $vehicle = VehicleDetail::where('asset_id', $asset->id)->lockForUpdate()->first();

            if ($v['start_odometer'] < $vehicle->odometer_km) {
                throw ValidationException::withMessages([
                    'start_odometer' => "Start reading is lower than the vehicle's recorded odometer (".number_format($vehicle->odometer_km).' km).',
                ]);
            }

            VehicleTrip::create($v + ['asset_id' => $asset->id, 'driver_id' => $r->user()->id]);
            $vehicle->update(['odometer_km' => $v['end_odometer'], 'odometer_updated_at' => now()]);
        });

        return back()->with('status', 'Trip logged.');
    }
}
