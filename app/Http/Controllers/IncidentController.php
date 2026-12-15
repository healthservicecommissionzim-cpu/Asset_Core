<?php

namespace App\Http\Controllers;

use App\Models\{Asset, VehicleIncident};
use Illuminate\Http\Request;

class IncidentController extends Controller
{
    public function store(Request $r, Asset $asset)
    {
        $this->authorize('logTrip', $asset);

        $v = $r->validate([
            'occurred_at' => ['required', 'date', 'before_or_equal:now'],
            'type' => ['required', 'in:accident,breakdown,theft,damage,other'],
            'description' => ['required', 'string', 'max:2000'],
            'police_report_no' => ['nullable', 'string', 'max:60'],
            'estimated_cost' => ['nullable', 'numeric', 'min:0'],
        ]);

        VehicleIncident::create($v + ['asset_id' => $asset->id, 'reported_by' => $r->user()->id]);
        return back()->with('status', 'Incident reported.');
    }

    public function close(Request $r, VehicleIncident $incident)
    {
        $this->authorize('fleet', $incident->asset);
        $incident->update(['status' => 'closed']);
        return back()->with('status', 'Incident closed.');
    }
}
