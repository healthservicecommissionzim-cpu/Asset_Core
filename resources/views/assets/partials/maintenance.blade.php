@php
  $canTicket = auth()->user()->can('ticket', $asset);
  $canPlan = auth()->user()->can('schedule', $asset);
  $isVehicle = $asset->category->kind === 'vehicle';
  $pill = ['ok' => 'bg-green-100 text-green-700', 'due_soon' => 'bg-amber-100 text-amber-700', 'overdue' => 'bg-red-100 text-red-700', 'inactive' => 'bg-gray-100 text-gray-500'];
  $inp = 'border rounded px-2 py-1';
@endphp
<div class="grid lg:grid-cols-2 gap-4 text-sm">
  <div class="bg-white shadow rounded p-4 space-y-3">
    <h3 class="font-semibold">Preventive maintenance plans</h3>
    @error('trigger_type')<div class="text-red-600">{{ $message }}</div>@enderror
    <table class="w-full"><tbody>
    @forelse($plans as $p)
      <tr class="border-t"><td class="py-1">{{ $p->title }}<div class="text-xs text-gray-500">every {{ $p->trigger_type === 'time' ? $p->interval_days.' days' : number_format($p->interval_usage).' '.$p->usage_unit }}</div></td>
        <td><span class="px-2 py-0.5 rounded-full text-xs {{ $pill[$p->status()] }}">{{ $p->active ? $p->dueText() : 'paused' }}</span></td>
        <td>@if($canPlan)<form method="POST" action="{{ route('plans.toggle', $p) }}">@csrf<button class="text-green-800 underline">{{ $p->active ? 'Pause' : 'Resume' }}</button></form>@endif</td></tr>
    @empty<tr><td class="text-gray-500">No plans yet.</td></tr>@endforelse
    </tbody></table>

    @if($canPlan)
    <form method="POST" action="{{ route('plans.store', $asset) }}" class="grid grid-cols-2 gap-2 border-t pt-3" x-data="{ t: 'time' }">@csrf
      <input name="title" placeholder="e.g. Clean and inspect" class="{{ $inp }} col-span-2" required>
      <select name="trigger_type" x-model="t" class="{{ $inp }}"><option value="time">Every N days</option>@if($isVehicle)<option value="usage">Every N km / hours</option>@endif</select>
      <div x-show="t === 'time'"><input type="number" min="1" name="interval_days" placeholder="Days" class="{{ $inp }} w-full"></div>
      <div x-show="t === 'usage'" class="flex gap-1"><input type="number" min="1" name="interval_usage" placeholder="Interval" class="{{ $inp }} w-full">
        <select name="usage_unit" class="{{ $inp }}"><option>km</option><option>hours</option></select></div>
      <label>Last done <input type="date" name="last_done_at" class="{{ $inp }} w-full"></label>
      <label x-show="t === 'usage'">Reading then <input type="number" min="0" name="last_done_usage" class="{{ $inp }} w-full"></label>
      <div class="col-span-2"><button class="px-3 py-1 bg-green-800 text-white rounded">Add plan</button></div>
    </form>
    @endif
  </div>

  <div class="bg-white shadow rounded p-4 space-y-3">
    <h3 class="font-semibold">Repairs and work orders</h3>
    <ul class="space-y-1">
    @forelse($orders as $o)
      <li class="flex justify-between border-t pt-1"><a class="text-green-800 underline" href="{{ route('work-orders.show', $o) }}">{{ $o->title }}</a>
        <span class="text-gray-500">{{ $o->kind }} · {{ str_replace('_', ' ', $o->status) }} · {{ $o->reported_at->format('d M') }}</span></li>
    @empty<li class="text-gray-500">No work orders for this asset.</li>@endforelse
    </ul>
    @if($canTicket)
    <form method="POST" action="{{ route('work-orders.store', $asset) }}" class="space-y-2 border-t pt-3">@csrf
      <h4 class="font-medium">Report a problem</h4>
      <input name="title" placeholder="What is wrong?" class="{{ $inp }} w-full" required>
      <textarea name="description" placeholder="More detail (optional)" class="{{ $inp }} w-full"></textarea>
      <div class="flex gap-2"><select name="priority" class="{{ $inp }}">@foreach(['low','normal','high','urgent'] as $pr)<option @selected($pr === 'normal')>{{ $pr }}</option>@endforeach</select>
        <button class="px-3 py-1 bg-green-800 text-white rounded">Submit ticket</button></div>
    </form>
    @endif
  </div>
</div>
