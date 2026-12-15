@props(['data'])   {{-- [['label' => 'Laptop', 'stage' => 'Approved', 'percent' => 40, 'color' => '#..', 'url' => '..'], ...] --}}
@if(count($data))
<ul class="space-y-3 text-sm">
  @foreach($data as $d)
    <li><div class="flex justify-between gap-2"><a class="truncate text-green-800 underline" href="{{ $d['url'] }}">{{ $d['label'] }}</a><span class="text-gray-600 whitespace-nowrap">{{ $d['stage'] }}</span></div>
      <div class="h-2.5 rounded bg-gray-100 mt-1" role="progressbar" aria-valuenow="{{ $d['percent'] }}" aria-valuemin="0" aria-valuemax="100"><div class="h-2.5 rounded" style="width:{{ $d['percent'] }}%;background:{{ $d['color'] ?? '#15803d' }}"></div></div></li>
  @endforeach
</ul>
@else<p class="text-sm text-gray-500">You have no open requests.</p>@endif
