@props(['data'])   {{-- ['labels' => [...], 'series' => [['name' => '', 'color' => '#...', 'values' => [...]], ...]] --}}
@php
  $labels = $data['labels']; $series = $data['series']; $n = count($labels);
  $all = collect($series)->flatMap(fn ($s) => $s['values']);
  $max = max(1, $all->max() ?? 1);
  $W = 320; $H = 130; $px = 14; $x = fn ($i) => $n > 1 ? $px + $i * (($W - 2 * $px) / ($n - 1)) : $W / 2;
  $y = fn ($v) => $H - ($v / $max) * ($H - 16);
@endphp
@if($all->sum() > 0)
<svg viewBox="0 0 {{ $W }} {{ $H + 24 }}" class="w-full" role="img" aria-label="{{ collect($series)->map(fn ($s) => $s['name'].': '.implode(', ', $s['values']))->join('; ') }}">
  <line x1="{{ $px }}" x2="{{ $W - $px }}" y1="{{ $H }}" y2="{{ $H }}" stroke="#d1d5db"/>
  @foreach($series as $s)
    @php $pts = collect($s['values'])->map(fn ($v, $i) => round($x($i), 1).','.round($y($v), 1))->join(' '); @endphp
    <polyline points="{{ $pts }}" fill="none" stroke="{{ $s['color'] }}" stroke-width="2.2" stroke-linejoin="round" stroke-linecap="round"/>
    @foreach($s['values'] as $i => $v)<circle cx="{{ round($x($i), 1) }}" cy="{{ round($y($v), 1) }}" r="3" fill="{{ $s['color'] }}"><title>{{ $s['name'] }}, {{ $labels[$i] }}: {{ number_format($v) }}</title></circle>@endforeach
  @endforeach
  @foreach($labels as $i => $l)<text x="{{ round($x($i), 1) }}" y="{{ $H + 14 }}" text-anchor="middle" style="font-size:8.5px;fill:#6b7280">{{ $l }}</text>@endforeach
</svg>
@if(count($series) > 1 || ($series[0]['name'] ?? ''))
<div class="flex flex-wrap gap-4 text-xs text-gray-600 mt-1">@foreach($series as $s)<span class="flex items-center gap-1"><i class="inline-block w-3 h-1 rounded" style="background:{{ $s['color'] }}"></i>{{ $s['name'] }}</span>@endforeach</div>
@endif
@else<p class="text-sm text-gray-500">Nothing to show yet.</p>@endif
