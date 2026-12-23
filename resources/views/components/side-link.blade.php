@props(['href', 'active' => false])
<a href="{{ $href }}" @if($active) aria-current="page" @endif
   {{ $attributes->class(['flex items-center gap-3 px-3 py-2 rounded text-sm', 'bg-green-800 text-white' => $active, 'text-gray-700 hover:bg-gray-100' => ! $active]) }}>{{ $slot }}</a>
