<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\IctDetail;
use Illuminate\Http\Request;

class IctController extends Controller
{
    public function update(Request $r, Asset $asset)
    {
        $this->authorize('ict', $asset);

        $v = $r->validate([
            'hostname' => ['nullable', 'string', 'max:100'],
            'mac_address' => ['nullable', 'regex:/^([0-9A-Fa-f]{2}[:-]){5}[0-9A-Fa-f]{2}$/'],
            'ip_address' => ['nullable', 'ip'],
            'os' => ['nullable', 'string', 'max:100'],
            'cpu' => ['nullable', 'string', 'max:100'],
            'ram_gb' => ['nullable', 'integer', 'min:1', 'max:4096'],
            'storage_gb' => ['nullable', 'integer', 'min:1', 'max:1000000'],
        ]);
        $v['requires_wipe'] = $r->boolean('requires_wipe');
        if (! empty($v['mac_address'])) {
            $v['mac_address'] = strtoupper(str_replace('-', ':', $v['mac_address']));
        }

        IctDetail::firstOrNew(['asset_id' => $asset->id])->fill($v)->save();
        return back()->with('status', 'ICT details saved.');
    }
}
