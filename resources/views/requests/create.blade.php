<x-app-layout>
<x-slot name="header"><h2 class="font-semibold text-xl">Request a resource</h2></x-slot>
@php $inp = 'w-full border rounded px-3 py-2'; @endphp
<div class="py-6 w-full px-4 sm:px-6 lg:px-8 max-w-3xl text-sm">
  @if($errors->any())<div class="p-3 mb-4 bg-red-100 rounded">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif
  <form method="POST" action="{{ route('requests.store') }}" class="bg-white shadow rounded p-6 grid grid-cols-2 gap-4">@csrf
    <label class="col-span-2">What do you need? <input name="title" value="{{ old('title') }}" placeholder="e.g. Laptop for the new clerk" class="{{ $inp }}" required></label>
    <label>Type of resource <select name="category_id" class="{{ $inp }}">@foreach($categories as $c)<option value="{{ $c->id }}" @selected(old('category_id') == $c->id)>{{ $c->name }}</option>@endforeach</select></label>
    <label>How many <input type="number" min="1" name="quantity" value="{{ old('quantity', 1) }}" class="{{ $inp }}" required></label>
    <label>How urgent <select name="urgency" class="{{ $inp }}">@foreach(['low', 'normal', 'high', 'urgent'] as $u)<option @selected(old('urgency', 'normal') === $u)>{{ $u }}</option>@endforeach</select></label>
    <label>Needed by (optional) <input type="date" name="needed_by" value="{{ old('needed_by') }}" class="{{ $inp }}"></label>
    <label class="col-span-2">Why is it needed? <textarea name="justification" rows="4" class="{{ $inp }}" required>{{ old('justification') }}</textarea></label>
    <div class="col-span-2 flex gap-2"><button class="px-4 py-2 bg-green-800 text-white rounded">Submit request</button><a href="{{ route('requests.index') }}" class="px-4 py-2 border rounded">Cancel</a></div>
  </form>
</div>
</x-app-layout>
