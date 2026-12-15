@props(['data', 'money' => false, 'color' => '#15803d'])
@php $max = max([1, ...array_map('floatval', array_column($data, 'value'))]); @endphp
@if(array_sum(array_column($data, 'value')) > 0)
<ul class="space-y-2 text-sm">
  @foreach($data as $d)
    <li><div class="flex justify-between gap-2"><span class="truncate">{{ $d['label'] }}</span><b>{{ $money ? 'USD '.number_format($d['value']) : number_format($d['value']) }}</b></div>
      <div class="h-2.5 rounded bg-gray-100"><div class="h-2.5 rounded" style="width:{{ round($d['value'] / $max * 100, 1) }}%;background:{{ $d['color'] ?? $color }}"></div></div></li>
  @endforeach
</ul>
@else<p class="text-sm text-gray-500">Nothing to show yet.</p>@endif
