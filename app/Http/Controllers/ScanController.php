<?php

namespace App\Http\Controllers;

use App\Models\Asset;

class ScanController extends Controller
{
    /** Camera scanner page (html5-qrcode) with manual tag entry fallback. */
    public function index() { return view('scan.index'); }

    /** QR code target: /a/{asset_tag} -> asset page if the scanner has access. */
    public function lookup(Asset $asset)
    {
        $this->authorize('view', $asset);
        return redirect()->route('assets.show', $asset);
    }
}
