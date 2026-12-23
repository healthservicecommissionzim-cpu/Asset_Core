@php $fmt = fn ($n) => number_format($n, 2); @endphp
<div class="bg-white shadow rounded p-4 text-sm space-y-3">
  <h3 class="font-semibold">Value and total cost</h3>
  @if($depreciable)
    <div class="grid md:grid-cols-5 gap-3">
      <div><b>Method</b><br>{{ $rules['method'] === 'straight_line' ? 'Straight-line' : 'Declining balance' }}</div>
      <div><b>Useful life / salvage</b><br>{{ $rules['life'] }} years · {{ $rules['salvage'] }}%</div>
      <div><b>Cost</b><br>{{ $asset->currency }} {{ $fmt($tco['purchase']) }}{{ $asset->quantity > 1 ? ' ('.$asset->quantity.' units)' : '' }}</div>
      <div><b>Accumulated depreciation</b><br>{{ $fmt($accumulated) }}</div>
      <div><b>Net book value today</b><br><span class="text-lg font-semibold">{{ $fmt($bookValue) }}</span></div>
    </div>
    <table class="w-full md:w-2/3"><thead class="text-left text-gray-500"><tr><th>Year</th><th class="text-right">Opening</th><th class="text-right">Depreciation</th><th class="text-right">Closing</th></tr></thead><tbody>
      @foreach($schedule as $row)<tr class="border-t {{ $row['current'] ? 'bg-green-50 font-semibold' : '' }}"><td>{{ $row['year'] }}{{ $row['current'] ? ' (now)' : '' }}</td><td class="text-right">{{ $fmt($row['opening']) }}</td><td class="text-right">{{ $fmt($row['expense']) }}</td><td class="text-right">{{ $fmt($row['closing']) }}</td></tr>@endforeach
    </tbody></table>
  @else
    <p class="text-gray-500">Not depreciated: {{ $exclusion ?? 'no purchase cost or date recorded' }}.</p>
  @endif
  <div class="grid md:grid-cols-4 gap-3 border-t pt-3">
    <div><b>Purchase</b><br>{{ $fmt($tco['purchase']) }}</div><div><b>Repairs</b><br>{{ $fmt($tco['repairs']) }}</div>
    <div><b>Fuel</b><br>{{ $fmt($tco['fuel']) }}</div><div><b>Total cost of ownership</b><br><span class="font-semibold">{{ $fmt($tco['total']) }}</span></div>
  </div>
</div>
