<?php

namespace App\Http\Controllers;

use App\Models\{Asset, FuelLog, VehicleDetail};
use Illuminate\Http\Request;

class FuelLogController extends Controller
{
    public function store(Request $r, Asset $asset)
    {
        $this->authorize('logTrip', $asset);

        $v = $r->validate([
            'filled_at' => ['required', 'date', 'before_or_equal:today'],
            'litres' => ['required', 'numeric', 'gt:0', 'max:2000'],
            'total_cost' => ['nullable', 'numeric', 'min:0'],
            'odometer_km' => ['required', 'integer', 'min:0'],
            'station' => ['nullable', 'string', 'max:120'],
        ]);

        FuelLog::create($v + ['asset_id' => $asset->id, 'user_id' => $r->user()->id, 'total_cost' => $v['total_cost'] ?? 0]);

        $vehicle = VehicleDetail::firstOrCreate(['asset_id' => $asset->id]);
        if ($v['odometer_km'] > $vehicle->odometer_km) {
            $vehicle->update(['odometer_km' => $v['odometer_km'], 'odometer_updated_at' => now()]);
        }

        return back()->with('status', 'Fuel purchase logged.');
    }
}
