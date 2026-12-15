<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use Illuminate\Http\Request;

class LabelController extends Controller
{
    public function show(Asset $asset)
    {
        $this->authorize('label', $asset);
        return view('labels.sheet', ['assets' => collect([$asset])]);
    }

    /** /labels?ids[]=1&ids[]=2  (bulk label sheet for printing) */
    public function sheet(Request $r)
    {
        $ids = (array) $r->query('ids', []);
        $assets = Asset::visibleTo($r->user())->whereIn('id', $ids)->get();
        abort_unless($r->user()->can('labels.print') && $assets->isNotEmpty(), 403);
        return view('labels.sheet', compact('assets'));
    }

    /** Room-level QR: scanning it opens that room's physical audit. */
    public function room(\App\Models\Location $location)
    {
        abort_unless(auth()->user()->can('audits.run'), 403);
        return view('labels.room', compact('location'));
    }
}
