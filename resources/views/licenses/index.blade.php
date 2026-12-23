<x-app-layout>
<x-slot name="header"><h2 class="font-semibold text-xl">Software licences</h2></x-slot>
<div class="py-6 w-full px-4 sm:px-6 lg:px-8 space-y-4">
  @if(session('status'))<div class="p-3 bg-green-100 rounded">{{ session('status') }}</div>@endif
  @can('licenses.manage')<a href="{{ route('licenses.create') }}" class="inline-block px-4 py-2 bg-green-800 text-white rounded">+ New licence</a>@endcan
  <div class="bg-white shadow rounded overflow-x-auto"><table class="min-w-full text-sm">
    <thead class="bg-gray-50 text-left"><tr><th class="p-3">Licence</th><th class="p-3">Seats used</th><th class="p-3">Expires</th><th class="p-3">Key</th></tr></thead><tbody>
    @forelse($licenses as $l)
      @php $used = $l->seats_count; $pct = min(100, $used / max(1, $l->seats_total) * 100); $days = $l->expires_on ? (int) today()->diffInDays($l->expires_on, false) : null; @endphp
      <tr class="border-t"><td class="p-3"><a class="text-green-800 underline" href="{{ route('licenses.show', $l) }}">{{ $l->name }}</a></td>
        <td class="p-3 w-64"><div class="h-2 bg-gray-200 rounded"><div class="h-2 rounded {{ $pct >= 100 ? 'bg-red-600' : ($pct >= 90 ? 'bg-amber-500' : 'bg-green-600') }}" style="width:{{ $pct }}%"></div></div>{{ $used }} of {{ $l->seats_total }}</td>
        <td class="p-3 {{ $days !== null && $days < 0 ? 'text-red-600 font-semibold' : ($days !== null && $days <= 30 ? 'text-amber-600' : '') }}">{{ $l->expires_on?->toFormattedDateString() ?? '—' }}@if($days !== null && $days <= 30) ({{ $days < 0 ? 'expired' : "in $days days" }})@endif</td>
        <td class="p-3 font-mono">{{ $l->maskedKey() }}</td></tr>
    @empty<tr><td colspan="4" class="p-6 text-center text-gray-500">No licences recorded.</td></tr>@endforelse
  </tbody></table></div>
</div>
</x-app-layout>
