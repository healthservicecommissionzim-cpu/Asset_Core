<x-app-layout>
<x-slot name="header"><h2 class="font-semibold text-xl">Room audits</h2></x-slot>
<div class="py-6 w-full px-4 sm:px-6 lg:px-8 space-y-4 text-sm">
  @if(session('status'))<div class="p-3 bg-green-100 rounded">{{ session('status') }}</div>@endif

  @can('audits.run')
  <div class="bg-white shadow rounded p-4">
    <h3 class="font-semibold mb-2">Start or resume an audit</h3>
    <form class="flex flex-wrap gap-2" onsubmit="location.href='{{ url('audits/start') }}/'+this.loc.value;return false">
      <select name="loc" class="border rounded px-2 py-1">@foreach($locations as $l)<option value="{{ $l->id }}">{{ $l->path }}</option>@endforeach</select>
      <button class="px-3 py-1 bg-green-800 text-white rounded">Start audit</button>
    </form>
    <p class="text-gray-500 mt-2">Print a QR label for a room and stick it on the door: scanning it opens that room’s audit.
      @foreach($locations->take(6) as $l)<a class="text-green-800 underline mr-2" target="_blank" href="{{ route('locations.label', $l) }}">{{ $l->name }}</a>@endforeach</p>
  </div>
  @endcan

  <div class="bg-white shadow rounded overflow-x-auto"><table class="min-w-full">
    <thead class="bg-gray-50 text-left"><tr><th class="p-3">Room</th><th class="p-3">Started</th><th class="p-3">By</th><th class="p-3">Scanned</th><th class="p-3">Status</th></tr></thead><tbody>
    @forelse($sessions as $s)
      <tr class="border-t"><td class="p-3"><a class="text-green-800 underline" href="{{ route('audits.show', $s) }}">{{ $s->location->path }}</a></td>
        <td class="p-3">{{ $s->started_at->format('d M Y H:i') }}</td><td class="p-3">{{ $s->starter->name }}</td>
        <td class="p-3">{{ $s->found_count }} of {{ $s->items_count }}</td><td class="p-3">{{ ['open' => 'In progress', 'submitted' => 'Awaiting sign-off', 'signed_off' => 'Signed off'][$s->status] }}</td></tr>
    @empty<tr><td colspan="5" class="p-6 text-center text-gray-500">No audits yet.</td></tr>@endforelse
  </tbody></table></div>
  {{ $sessions->links() }}
</div>
</x-app-layout>
