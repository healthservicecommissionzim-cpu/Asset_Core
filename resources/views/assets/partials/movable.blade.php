@php
  $canStock = auth()->user()->can('stock', $asset);
  $canEdit = auth()->user()->can('update', $asset);
  $low = $asset->isLowStock();
  $inp = 'border rounded px-2 py-1';
@endphp
<div class="grid lg:grid-cols-2 gap-4 text-sm">
  <div class="bg-white shadow rounded p-4 space-y-3">
    <h3 class="font-semibold">Stock</h3>
    <div class="flex items-baseline gap-3"><span class="text-3xl font-bold">{{ number_format($asset->quantity) }}</span><span class="text-gray-500">in stock</span>
      @if($low)<span class="px-2 py-0.5 rounded-full bg-red-100 text-red-700 text-xs">Low stock · reorder level {{ $asset->min_quantity }}</span>@endif
      @if($asset->is_shared_tool)<span class="px-2 py-0.5 rounded-full bg-blue-100 text-blue-700 text-xs">Shared tool</span>@endif</div>

    @if($canStock)
    <form method="POST" action="{{ route('stock.store', $asset) }}" class="flex flex-wrap gap-2 items-end">@csrf
      <label>Action <select name="type" class="{{ $inp }}"><option value="in">Receive stock</option><option value="out">Issue stock</option><option value="adjust">Correct to counted figure</option></select></label>
      <label>Quantity <input type="number" min="0" name="quantity" class="{{ $inp }} w-24" required></label>
      <label class="flex-1">Note / reason <input name="note" class="{{ $inp }} w-full"></label>
      <button class="px-3 py-1 bg-green-800 text-white rounded">Save</button>
      @error('quantity')<div class="w-full text-red-600">{{ $message }}</div>@enderror
      @error('note')<div class="w-full text-red-600">{{ $message }}</div>@enderror
    </form>
    @endif

    @if($canEdit)
    <form method="POST" action="{{ route('movable.update', $asset) }}" class="flex flex-wrap gap-3 items-end border-t pt-3">@csrf @method('PUT')
      <label>Reorder level <input type="number" min="0" name="min_quantity" value="{{ old('min_quantity', $asset->min_quantity) }}" class="{{ $inp }} w-24"></label>
      <label class="flex items-center gap-2"><input type="checkbox" name="is_shared_tool" value="1" @checked($asset->is_shared_tool)> Shared tool (loans need a return date)</label>
      <button class="px-3 py-1 border rounded">Save settings</button>
    </form>
    @endif
  </div>

  <div class="bg-white shadow rounded p-4 overflow-x-auto"><h3 class="font-semibold mb-2">Stock movements</h3>
    <table class="w-full"><tbody>
    @forelse($movements as $m)
      <tr class="border-t"><td class="py-1">{{ $m->created_at->format('d M H:i') }}</td><td>{{ ['in' => 'Received', 'out' => 'Issued', 'adjust' => 'Corrected'][$m->type] }}</td>
        <td class="{{ $m->quantity < 0 ? 'text-red-600' : 'text-green-700' }}">{{ $m->quantity > 0 ? '+' : '' }}{{ $m->quantity }}</td><td>→ {{ $m->balance_after }}</td><td>{{ $m->user->name }}</td><td class="text-gray-500">{{ $m->note }}</td></tr>
    @empty<tr><td class="text-gray-500">No movements recorded.</td></tr>@endforelse
    </tbody></table>
  </div>
</div>
