@props(['data', 'center' => null, 'money' => false])
@php
  $pal = ['#15803d', '#2563eb', '#d97706', '#dc2626', '#6b7280', '#7c3aed', '#0891b2', '#be185d'];
  $total = array_sum(array_column($data, 'value'));
  $acc = 0;
  $fmt = fn ($v) => $money ? 'USD '.number_format($v) : number_format($v);
@endphp
@if($total > 0)
<div class="flex items-center gap-4">
  <svg viewBox="0 0 42 42" class="w-32 h-32 shrink-0" role="img" aria-label="{{ collect($data)->map(fn ($d) => $d['label'].' '.$fmt($d['value']))->join(', ') }}">
    <circle cx="21" cy="21" r="15.9155" fill="none" stroke="#e5e7eb" stroke-width="6"/>
    @foreach($data as $i => $d)
      @php $pct = $d['value'] / $total * 100; $col = $d['color'] ?? $pal[$i % count($pal)]; @endphp
      <circle cx="21" cy="21" r="15.9155" fill="none" stroke="{{ $col }}" stroke-width="6" stroke-dasharray="{{ round($pct, 3) }} {{ round(100 - $pct, 3) }}" stroke-dashoffset="{{ round(25 - $acc, 3) }}"><title>{{ $d['label'] }}: {{ $fmt($d['value']) }}</title></circle>
      @php $acc += $pct; @endphp
    @endforeach
    <text x="21" y="22.6" text-anchor="middle" style="font-size:6.5px;font-weight:700;fill:#1f2937">{{ $center ?? ($money ? number_format($total / 1000, 1).'k' : $total) }}</text>
  </svg>
  <ul class="text-sm space-y-1">
    @foreach($data as $i => $d)<li class="flex items-center gap-2"><span class="inline-block w-3 h-3 rounded-full shrink-0" style="background:{{ $d['color'] ?? $pal[$i % count($pal)] }}"></span>{{ $d['label'] }} <b>{{ $fmt($d['value']) }}</b></li>@endforeach
  </ul>
</div>
@else<p class="text-sm text-gray-500">Nothing to show yet.</p>@endif
