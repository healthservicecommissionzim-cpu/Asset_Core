<x-app-layout>
<x-slot name="header"><h2 class="font-semibold text-xl">{{ $license->exists ? 'Edit '.$license->name : 'New software licence' }}</h2></x-slot>
<div class="py-6 w-full px-4 sm:px-6 lg:px-8">
@if($errors->any())<div class="p-3 mb-4 bg-red-100 rounded">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif
<form method="POST" action="{{ $license->exists ? route('licenses.update', $license) : route('licenses.store') }}" class="bg-white shadow rounded p-6 grid grid-cols-2 lg:grid-cols-4 gap-4">
  @csrf @if($license->exists) @method('PUT') @endif
  <label class="col-span-2">Name <input name="name" value="{{ old('name', $license->name) }}" class="w-full border rounded px-3 py-2" required></label>
  <label>Vendor <select name="vendor_id" class="w-full border rounded px-3 py-2"><option value="">—</option>@foreach($vendors as $v)<option value="{{ $v->id }}" @selected(old('vendor_id', $license->vendor_id) == $v->id)>{{ $v->name }}</option>@endforeach</select></label>
  <label>Seats <input type="number" min="1" name="seats_total" value="{{ old('seats_total', $license->seats_total ?? 1) }}" class="w-full border rounded px-3 py-2" required></label>
  <label>Expires <input type="date" name="expires_on" value="{{ old('expires_on', $license->expires_on?->toDateString()) }}" class="w-full border rounded px-3 py-2"></label>
  <label>Cost <input type="number" step="0.01" name="cost" value="{{ old('cost', $license->cost) }}" class="w-full border rounded px-3 py-2"></label>
  <label class="col-span-2">Licence key <input name="license_key" autocomplete="off" placeholder="{{ $license->exists ? 'Leave blank to keep the stored key' : '' }}" class="w-full border rounded px-3 py-2"></label>
  <label class="col-span-2 lg:col-span-4">Notes <textarea name="notes" class="w-full border rounded px-3 py-2">{{ old('notes', $license->notes) }}</textarea></label>
  <div class="col-span-2 lg:col-span-4"><button class="px-4 py-2 bg-green-800 text-white rounded">Save</button></div>
</form></div>
</x-app-layout>
