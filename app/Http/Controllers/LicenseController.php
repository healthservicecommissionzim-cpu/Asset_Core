<?php

namespace App\Http\Controllers;

use App\Models\{SoftwareLicense, Vendor};
use Illuminate\Http\Request;

class LicenseController extends Controller
{
    private function gate(string $perm = 'licenses.view'): void
    {
        abort_unless(auth()->user()->can($perm), 403);
    }

    public function index()
    {
        $this->gate();
        return view('licenses.index', ['licenses' => SoftwareLicense::withCount('seats')->orderBy('name')->get()]);
    }

    public function create()
    {
        $this->gate('licenses.manage');
        return view('licenses.form', ['license' => new SoftwareLicense(), 'vendors' => Vendor::orderBy('name')->get()]);
    }

    public function store(Request $r)
    {
        $this->gate('licenses.manage');
        $license = SoftwareLicense::create($this->data($r));
        return redirect()->route('licenses.show', $license)->with('status', 'Licence added.');
    }

    public function show(SoftwareLicense $license)
    {
        $this->gate();
        $license->loadCount('seats')->load(['seats.asset', 'seats.user', 'seats.assigner', 'vendor']);
        return view('licenses.show', [
            'license' => $license,
            'assets' => auth()->user()->can('licenses.manage')
                ? \App\Models\Asset::visibleTo(auth()->user())->whereHas('category', fn ($q) => $q->where('kind', 'ict'))->orderBy('name')->get(['id', 'asset_tag', 'name']) : collect(),
            'users' => auth()->user()->can('licenses.manage') ? \App\Models\User::orderBy('name')->get(['id', 'name']) : collect(),
        ]);
    }

    public function edit(SoftwareLicense $license)
    {
        $this->gate('licenses.manage');
        return view('licenses.form', ['license' => $license, 'vendors' => Vendor::orderBy('name')->get()]);
    }

    public function update(Request $r, SoftwareLicense $license)
    {
        $this->gate('licenses.manage');
        $data = $this->data($r);
        if ($data['seats_total'] < $license->seats()->count()) {
            return back()->withErrors(['seats_total' => 'There are already more seats in use than that.'])->withInput();
        }
        if (blank($data['license_key'] ?? null)) {
            unset($data['license_key']);   // leave the stored key unchanged
        }
        $license->update($data);
        return redirect()->route('licenses.show', $license)->with('status', 'Licence updated.');
    }

    private function data(Request $r): array
    {
        return $r->validate([
            'name' => ['required', 'string', 'max:150'],
            'vendor_id' => ['nullable', 'exists:vendors,id'],
            'license_key' => ['nullable', 'string', 'max:500'],
            'seats_total' => ['required', 'integer', 'min:1', 'max:100000'],
            'expires_on' => ['nullable', 'date'],
            'cost' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string'],
        ]);
    }
}
