@props(['data', 'money' => false, 'color' => '#15803d'])
@php
  $n = max(1, count($data));
  $max = max([1, ...array_map('floatval', array_column($data, 'value'))]);
  $W = 320; $H = 140; $slot = ($W - 16) / $n; $bw = min(40, $slot * 0.62);
  $short = fn ($v) => ($money ? '$' : '').($v >= 1000000 ? round($v / 1000000, 1).'M' : ($v >= 1000 ? round($v / 1000, 1).'k' : round($v)));
@endphp
@if(array_sum(array_column($data, 'value')) > 0)
<svg viewBox="0 0 {{ $W }} {{ $H + 26 }}" class="w-full" role="img" aria-label="{{ collect($data)->map(fn ($d) => $d['label'].' '.$short($d['value']))->join(', ') }}">
  <line x1="8" x2="{{ $W - 8 }}" y1="{{ $H }}" y2="{{ $H }}" stroke="#d1d5db"/>
  @foreach($data as $i => $d)
    @php $bh = $d['value'] / $max * ($H - 22); $x = 8 + $i * $slot + ($slot - $bw) / 2; @endphp
    <rect x="{{ round($x, 1) }}" y="{{ round($H - $bh, 1) }}" width="{{ round($bw, 1) }}" height="{{ round(max($bh, $d['value'] > 0 ? 1 : 0), 1) }}" rx="3" fill="{{ $d['color'] ?? $color }}"><title>{{ $d['label'] }}: {{ $short($d['value']) }}</title></rect>
    <text x="{{ round($x + $bw / 2, 1) }}" y="{{ round($H - $bh - 4, 1) }}" text-anchor="middle" style="font-size:9px;fill:#374151">{{ $short($d['value']) }}</text>
    <text x="{{ round($x + $bw / 2, 1) }}" y="{{ $H + 14 }}" text-anchor="middle" style="font-size:9px;fill:#6b7280">{{ $d['label'] }}</text>
  @endforeach
</svg>
@else<p class="text-sm text-gray-500">Nothing to show yet.</p>@endif
