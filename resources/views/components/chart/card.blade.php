@props(['title', 'sub' => null, 'wide' => false])
<div {{ $attributes->class(['bg-white shadow rounded p-4', 'md:col-span-2' => $wide]) }}>
  <h4 class="font-semibold">{{ $title }}</h4>
  @if($sub)<p class="text-xs text-gray-500 mb-2">{{ $sub }}</p>@endif
  {{ $slot }}
</div>
