<x-app-layout>
<x-slot name="header"><h2 class="font-semibold text-xl">{{ $wo->title }}</h2></x-slot>
@php $inp = 'border rounded px-2 py-1'; @endphp
<div class="py-6 w-full px-4 sm:px-6 lg:px-8 space-y-4 text-sm">
  @if(session('status'))<div class="p-3 bg-green-100 rounded">{{ session('status') }}</div>@endif
  @if($errors->any())<div class="p-3 bg-red-100 rounded">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif

  <div class="bg-white shadow rounded p-4 grid md:grid-cols-4 gap-3">
    <div><b>Asset</b><br><a class="text-green-800 underline" href="{{ route('assets.show', $wo->asset) }}">{{ $wo->asset->asset_tag }} · {{ $wo->asset->name }}</a></div>
    <div><b>Type / priority</b><br>{{ $wo->kind }} · {{ $wo->priority }}</div>
    <div><b>Status</b><br>{{ str_replace('_', ' ', $wo->status) }}</div>
    <div><b>Assigned to</b><br>{{ $wo->assignee?->name ?? '—' }}</div>
    <div><b>Reported</b><br>{{ $wo->reported_at->format('d M Y H:i') }} by {{ $wo->reporter->name }}</div>
    <div><b>Started</b><br>{{ $wo->started_at?->format('d M Y H:i') ?? '—' }}</div>
    <div><b>Completed</b><br>{{ $wo->completed_at?->format('d M Y H:i') ?? '—' }}</div>
    <div><b>Plan</b><br>{{ $wo->plan?->title ?? '—' }}</div>
    @if($wo->description)<div class="md:col-span-4"><b>Details</b><br>{{ $wo->description }}</div>@endif
    @if($wo->resolution)<div class="md:col-span-4"><b>Resolution</b><br>{{ $wo->resolution }}</div>@endif
  </div>

  @if($canManage && $wo->isOpen())
  <div class="grid lg:grid-cols-3 gap-4">
    <form method="POST" action="{{ route('work-orders.assign', $wo) }}" class="bg-white shadow rounded p-4 space-y-2">@csrf<h3 class="font-semibold">Assign</h3>
      <select name="assigned_to" class="{{ $inp }} w-full">@foreach($staff as $s)<option value="{{ $s->id }}" @selected($wo->assigned_to === $s->id)>{{ $s->name }}</option>@endforeach</select>
      <button class="px-3 py-1 border rounded">Assign</button>
      @if($wo->status === 'open')</form><form method="POST" action="{{ route('work-orders.start', $wo) }}" class="pt-1">@csrf<button class="px-3 py-1 bg-green-800 text-white rounded">Start work</button>@endif
    </form>

    <form method="POST" action="{{ route('work-orders.cost', $wo) }}" class="bg-white shadow rounded p-4 space-y-2">@csrf<h3 class="font-semibold">Log a cost</h3>
      <div class="flex gap-2"><select name="type" class="{{ $inp }}"><option>labour</option><option>parts</option><option>other</option></select><input type="number" step="0.01" min="0.01" name="amount" placeholder="Amount" class="{{ $inp }} w-28" required></div>
      <input name="description" placeholder="Description" class="{{ $inp }} w-full" required>
      <button class="px-3 py-1 border rounded">Add cost</button><p class="text-xs text-gray-500">Costs cannot be edited once logged.</p>
    </form>

    <form method="POST" action="{{ route('work-orders.complete', $wo) }}" class="bg-white shadow rounded p-4 space-y-2">@csrf<h3 class="font-semibold">Complete</h3>
      @if($wo->plan?->trigger_type === 'usage')<input type="number" min="0" name="usage" placeholder="Current {{ $wo->plan->usage_unit }} reading" class="{{ $inp }} w-full">@endif
      <textarea name="resolution" placeholder="What was done?" class="{{ $inp }} w-full"></textarea>
      <button class="px-3 py-1 bg-green-800 text-white rounded">Mark completed</button>
    </form>
  </div>
  <form method="POST" action="{{ route('work-orders.cancel', $wo) }}" onsubmit="return confirm('Cancel this work order?')">@csrf<button class="text-red-600 underline">Cancel work order</button></form>
  @endif

  @if($showCosts)
  <div class="bg-white shadow rounded p-4"><h3 class="font-semibold mb-2">Cost log · total {{ number_format($wo->totalCost(), 2) }}</h3>
    <table class="w-full"><tbody>@forelse($wo->costs as $c)<tr class="border-t"><td class="py-1">{{ $c->created_at->format('d M') }}</td><td>{{ $c->type }}</td><td>{{ $c->description }}</td><td class="text-right">{{ number_format($c->amount, 2) }}</td><td>{{ $c->logger->name }}</td></tr>
      @empty<tr><td class="text-gray-500">No costs logged.</td></tr>@endforelse</tbody></table></div>
  @endif
</div>
</x-app-layout>
