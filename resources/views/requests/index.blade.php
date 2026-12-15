<x-app-layout>
<x-slot name="header"><h2 class="font-semibold text-xl">Resource requests</h2></x-slot>
<div class="py-6 w-full px-4 sm:px-6 lg:px-8 space-y-4 text-sm">
  @if(session('status'))<div class="p-3 bg-green-100 rounded">{{ session('status') }}</div>@endif
  <div class="flex flex-wrap gap-2 items-center">
    @foreach(['action' => 'Needs my action'.($actionCount ? " ($actionCount)" : ''), 'mine' => 'My requests', 'all' => 'Everything I can see'] as $k => $label)
      <a href="{{ route('requests.index', ['tab' => $k]) }}" class="px-3 py-1 border rounded {{ $tab === $k ? 'bg-green-800 text-white' : '' }}">{{ $label }}</a>
    @endforeach
    <a href="{{ route('requests.create') }}" class="ml-auto px-4 py-1.5 bg-green-800 text-white rounded">+ New request</a>
  </div>
  <div class="bg-white shadow rounded overflow-x-auto"><table class="min-w-full">
    <thead class="bg-gray-50 text-left"><tr><th class="p-3">Reference</th><th class="p-3">Request</th><th class="p-3">Category</th><th class="p-3">Qty</th><th class="p-3">Urgency</th><th class="p-3">By</th><th class="p-3">Status</th></tr></thead><tbody>
    @forelse($requests as $q)
      <tr class="border-t"><td class="p-3 font-mono"><a class="text-green-800 underline" href="{{ route('requests.show', $q) }}">{{ $q->reference }}</a></td><td class="p-3">{{ $q->title }}</td><td class="p-3">{{ $q->category->name }}</td><td class="p-3">{{ $q->quantity }}</td>
        <td class="p-3 {{ ['urgent' => 'text-red-600 font-semibold', 'high' => 'text-amber-600'][$q->urgency] ?? '' }}">{{ $q->urgency }}</td><td class="p-3">{{ $q->requester->name }}</td><td class="p-3">{{ $q->statusLabel() }}</td></tr>
    @empty<tr><td colspan="7" class="p-6 text-center text-gray-500">{{ $tab === 'action' ? 'Nothing is waiting for you.' : 'No requests.' }}</td></tr>@endforelse
  </tbody></table></div>
  {{ $requests->links() }}
</div>
</x-app-layout>
