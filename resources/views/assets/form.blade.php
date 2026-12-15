<x-app-layout>
<x-slot name="header"><h2 class="font-semibold text-xl">{{ $asset->exists ? 'Edit '.$asset->asset_tag : 'Register asset' }}</h2></x-slot>
<div class="py-6 w-full px-4 sm:px-6 lg:px-8">
@if($errors->any())<div class="p-3 mb-4 bg-red-100 rounded"><ul class="list-disc ml-5">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
<form method="POST" action="{{ $asset->exists ? route('assets.update',$asset) : route('assets.store') }}" class="bg-white shadow rounded p-6 grid grid-cols-2 lg:grid-cols-4 gap-4">
  @csrf @if($asset->exists) @method('PUT') @endif

  @unless($asset->exists)
  <label class="col-span-2">Category
    <select name="category_id" class="w-full border rounded px-3 py-2" required>
      @foreach($categories as $c)<option value="{{ $c->id }}" @selected(old('category_id')==$c->id)>{{ $c->name }}</option>@endforeach</select></label>
  @endunless

  <label class="col-span-2">Name <input name="name" value="{{ old('name',$asset->name) }}" class="w-full border rounded px-3 py-2" required></label>
  <label>Serial / VIN <input name="serial_number" value="{{ old('serial_number',$asset->serial_number) }}" class="w-full border rounded px-3 py-2"></label>
  <label>Vendor <select name="vendor_id" class="w-full border rounded px-3 py-2"><option value="">—</option>
    @foreach($vendors as $v)<option value="{{ $v->id }}" @selected(old('vendor_id',$asset->vendor_id)==$v->id)>{{ $v->name }}</option>@endforeach</select></label>
  <label>Purchase date <input type="date" name="purchase_date" value="{{ old('purchase_date',$asset->purchase_date?->toDateString()) }}" class="w-full border rounded px-3 py-2"></label>
  <label>Purchase cost <input type="number" step="0.01" name="purchase_cost" value="{{ old('purchase_cost',$asset->purchase_cost) }}" class="w-full border rounded px-3 py-2">
    @if($asset->exists)<span class="text-xs text-amber-700">Changing the cost requires a second approver.</span>
      <input name="cost_reason" placeholder="Reason for cost change" class="w-full border rounded px-3 py-1 mt-1 text-sm">@endif</label>
  <label>Warranty start <input type="date" name="warranty_start" value="{{ old('warranty_start',$asset->warranty_start?->toDateString()) }}" class="w-full border rounded px-3 py-2"></label>
  <label>Warranty expiry <input type="date" name="warranty_expiry" value="{{ old('warranty_expiry',$asset->warranty_expiry?->toDateString()) }}" class="w-full border rounded px-3 py-2"></label>
  <label>Condition <select name="condition" class="w-full border rounded px-3 py-2"><option value="">—</option>
    @foreach(['new','good','fair','poor'] as $c)<option @selected(old('condition',$asset->condition)==$c)>{{ $c }}</option>@endforeach</select></label>
  <label>Quantity <input type="number" min="1" name="quantity" value="{{ old('quantity',$asset->quantity ?? 1) }}" class="w-full border rounded px-3 py-2"></label>
  <label>Branch <select name="branch_id" class="w-full border rounded px-3 py-2" required>
    @foreach($branches as $b)<option value="{{ $b->id }}" @selected(old('branch_id',$asset->branch_id)==$b->id)>{{ $b->name }}</option>@endforeach</select></label>
  <label>Department <select name="department_id" class="w-full border rounded px-3 py-2"><option value="">—</option>
    @foreach($departments as $d)<option value="{{ $d->id }}" @selected(old('department_id',$asset->department_id)==$d->id)>{{ $d->name }}</option>@endforeach</select></label>
  <label class="col-span-2">Location <select name="location_id" class="w-full border rounded px-3 py-2"><option value="">—</option>
    @foreach($locations as $l)<option value="{{ $l->id }}" @selected(old('location_id',$asset->location_id)==$l->id)>{{ $l->path }}</option>@endforeach</select></label>
  <label class="col-span-2 lg:col-span-4">Notes <textarea name="notes" class="w-full border rounded px-3 py-2">{{ old('notes',$asset->notes) }}</textarea></label>
  <div class="col-span-2 lg:col-span-4"><button class="px-4 py-2 bg-indigo-600 text-white rounded">Save</button></div>
</form>
</div>
</x-app-layout>
