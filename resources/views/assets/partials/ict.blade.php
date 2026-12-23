@php
  $canIct = auth()->user()->can('ict', $asset);
  $canWipe = auth()->user()->can('wipe', $asset);
  $canLic = auth()->user()->can('licenses.manage');
  $inp = 'border rounded px-2 py-1 w-full';
@endphp

@if($pendingWipe)
<div class="bg-amber-50 border border-amber-300 rounded p-4 text-sm">
  <h3 class="font-semibold text-amber-800">Data-wipe checklist required</h3>
  <p class="text-amber-800 mb-2">This device was returned by an employee. It stays In Maintenance until every step below is confirmed.</p>
  @error('items.*')<div class="text-red-600 mb-1">{{ $message }}</div>@enderror
  @if($canWipe)
  <form method="POST" action="{{ route('wipes.complete', $pendingWipe) }}" class="space-y-1">@csrf
    @foreach(\App\Models\DataWipeCheck::ITEMS as $k => $label)
      <label class="flex gap-2"><input type="checkbox" name="items[{{ $k }}]" value="1"> {{ $label }}</label>
    @endforeach
    <input name="notes" placeholder="Notes (optional)" class="{{ $inp }} mt-2">
    <button class="px-3 py-1 bg-green-800 text-white rounded mt-1">Complete checklist and return to stock</button>
  </form>
  @else<p class="text-gray-600">Waiting for an authorised person to complete it.</p>@endif
</div>
@endif

<div class="bg-white shadow rounded p-4 space-y-3 text-sm">
  <h3 class="font-semibold">ICT details</h3>
  <div class="grid md:grid-cols-4 gap-3">
    <div><b>Hostname</b><br>{{ $ict->hostname ?? '—' }}</div><div><b>MAC address</b><br>{{ $ict->mac_address ?? '—' }}</div>
    <div><b>IP address</b><br>{{ $ict->ip_address ?? '—' }}</div><div><b>Operating system</b><br>{{ $ict->os ?? '—' }}</div>
    <div><b>CPU</b><br>{{ $ict->cpu ?? '—' }}</div><div><b>RAM</b><br>{{ $ict->ram_gb ? $ict->ram_gb.' GB' : '—' }}</div>
    <div><b>Storage</b><br>{{ $ict->storage_gb ? $ict->storage_gb.' GB' : '—' }}</div><div><b>Data wipe on return</b><br>{{ $ict->requires_wipe ? 'Required' : 'Not required' }}</div>
  </div>
  @if($canIct)
  <form method="POST" action="{{ route('ict.update', $asset) }}" class="grid md:grid-cols-4 gap-2 border-t pt-3">@csrf @method('PUT')
    <label>Hostname <input name="hostname" value="{{ old('hostname', $ict->hostname) }}" class="{{ $inp }}"></label>
    <label>MAC <input name="mac_address" value="{{ old('mac_address', $ict->mac_address) }}" placeholder="AA:BB:CC:DD:EE:FF" class="{{ $inp }}"></label>
    <label>IP <input name="ip_address" value="{{ old('ip_address', $ict->ip_address) }}" class="{{ $inp }}"></label>
    <label>OS <input name="os" value="{{ old('os', $ict->os) }}" class="{{ $inp }}"></label>
    <label>CPU <input name="cpu" value="{{ old('cpu', $ict->cpu) }}" class="{{ $inp }}"></label>
    <label>RAM (GB) <input type="number" name="ram_gb" value="{{ old('ram_gb', $ict->ram_gb) }}" class="{{ $inp }}"></label>
    <label>Storage (GB) <input type="number" name="storage_gb" value="{{ old('storage_gb', $ict->storage_gb) }}" class="{{ $inp }}"></label>
    <label class="flex items-end gap-2"><input type="checkbox" name="requires_wipe" value="1" @checked(old('requires_wipe', $ict->requires_wipe))> Holds data (wipe on return)</label>
    @if($errors->hasAny(['mac_address','ip_address']))<div class="md:col-span-4 text-red-600">{{ $errors->first('mac_address') ?: $errors->first('ip_address') }}</div>@endif
    <div class="md:col-span-4"><button class="px-3 py-1 bg-green-800 text-white rounded">Save ICT details</button></div>
  </form>
  @endif
</div>

<div class="grid lg:grid-cols-2 gap-4 text-sm">
  <div class="bg-white shadow rounded p-4">
    <h3 class="font-semibold mb-2">Linked accessories</h3>
    @if($asset->parent)<p class="text-gray-600 mb-2">This item is an accessory of <a class="text-green-800 underline" href="{{ route('assets.show', $asset->parent) }}">{{ $asset->parent->asset_tag }} · {{ $asset->parent->name }}</a>. It is checked out and returned together with it.</p>@endif
    <ul class="space-y-1">
      @forelse($children as $c)
        <li class="flex justify-between border-t pt-1"><span><a class="text-green-800 underline" href="{{ route('assets.show', $c) }}">{{ $c->name }}</a> <span class="font-mono text-xs">{{ $c->asset_tag }}</span> · {{ $c->status->label() }}</span>
          @if($canIct)<form method="POST" action="{{ route('accessories.detach', [$asset, $c]) }}">@csrf @method('DELETE')<button class="text-red-600">Unlink</button></form>@endif</li>
      @empty<li class="text-gray-500">None linked.</li>@endforelse
    </ul>
    @if($canIct && ! $asset->parent_id)
    <form method="POST" action="{{ route('accessories.attach', $asset) }}" class="flex gap-2 mt-3">@csrf
      <input name="child_tag" placeholder="Accessory tag e.g. ICT-2026-000003" class="{{ $inp }}" required>
      <button class="px-3 py-1 border rounded">Link</button></form>
    @error('child_tag')<div class="text-red-600 mt-1">{{ $message }}</div>@enderror
    @endif
  </div>

  <div class="bg-white shadow rounded p-4">
    <h3 class="font-semibold mb-2">Software licences on this device</h3>
    @error('seat')<div class="text-red-600 mb-1">{{ $message }}</div>@enderror
    <ul class="space-y-1">
      @forelse($seats as $s)
        <li class="flex justify-between border-t pt-1"><span>{{ $s->license->name }}</span>
          @if($canLic)<form method="POST" action="{{ route('seats.release', $s) }}">@csrf @method('DELETE')<button class="text-red-600">Release</button></form>@endif</li>
      @empty<li class="text-gray-500">No licences assigned.</li>@endforelse
    </ul>
    @if($canLic)
    <form method="POST" action="{{ route('assets.licences', $asset) }}" class="flex gap-2 mt-3">@csrf
      <select name="license_id" class="{{ $inp }}">@foreach($licenses as $l)<option value="{{ $l->id }}">{{ $l->name }} ({{ max(0, $l->seats_total - $l->seats_count) }} free)</option>@endforeach</select>
      <button class="px-3 py-1 border rounded">Assign seat</button></form>
    @endif
  </div>
</div>
