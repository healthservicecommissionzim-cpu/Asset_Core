@props(['data', 'money' => false])   {{-- ['names' => ['Cost','Net book value'], 'colors' => [...], 'groups' => [['label' => '', 'values' => [a, b]], ...]] --}}
@php
  $groups = $data['groups']; $names = $data['names']; $colors = $data['colors'];
  $n = max(1, count($groups)); $k = count($names);
  $max = max([1, ...collect($groups)->flatMap(fn ($g) => $g['values'])->map(fn ($v) => (float) $v)->all()]);
  $W = 320; $H = 140; $slot = ($W - 16) / $n; $bw = min(26, ($slot * 0.8) / $k);
  $short = fn ($v) => ($money ? '$' : '').($v >= 1000000 ? round($v / 1000000, 1).'M' : ($v >= 1000 ? round($v / 1000, 1).'k' : round($v)));
@endphp
@if($groups && collect($groups)->flatMap(fn ($g) => $g['values'])->sum() > 0)
<svg viewBox="0 0 {{ $W }} {{ $H + 26 }}" class="w-full" role="img" aria-label="{{ collect($groups)->map(fn ($g) => $g['label'].': '.collect($g['values'])->map(fn ($v, $i) => $names[$i].' '.$short($v))->join(', '))->join('; ') }}">
  <line x1="8" x2="{{ $W - 8 }}" y1="{{ $H }}" y2="{{ $H }}" stroke="#d1d5db"/>
  @foreach($groups as $gi => $g)
    @foreach($g['values'] as $vi => $v)
      @php $bh = $v / $max * ($H - 22); $x = 8 + $gi * $slot + ($slot - $bw * $k) / 2 + $vi * $bw; @endphp
      <rect x="{{ round($x, 1) }}" y="{{ round($H - $bh, 1) }}" width="{{ round($bw - 2, 1) }}" height="{{ round(max($bh, $v > 0 ? 1 : 0), 1) }}" rx="2" fill="{{ $colors[$vi] }}"><title>{{ $g['label'] }} · {{ $names[$vi] }}: {{ $short($v) }}</title></rect>
    @endforeach
    <text x="{{ round(8 + $gi * $slot + $slot / 2, 1) }}" y="{{ $H + 14 }}" text-anchor="middle" style="font-size:9px;fill:#6b7280">{{ \Illuminate\Support\Str::limit($g['label'], 12) }}</text>
  @endforeach
</svg>
<div class="flex flex-wrap gap-4 text-xs text-gray-600 mt-1">@foreach($names as $i => $nm)<span class="flex items-center gap-1"><i class="inline-block w-3 h-3 rounded" style="background:{{ $colors[$i] }}"></i>{{ $nm }}</span>@endforeach</div>
@else<p class="text-sm text-gray-500">Nothing to show yet.</p>@endif
