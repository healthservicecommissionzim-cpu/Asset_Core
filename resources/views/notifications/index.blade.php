<x-app-layout>
<x-slot name="header"><h2 class="font-semibold text-xl">Notifications</h2></x-slot>
<div class="py-6 w-full px-4 sm:px-6 lg:px-8 space-y-4 text-sm">
  <div class="flex gap-2 items-center">
    <a class="px-3 py-1 border rounded {{ request('filter') !== 'unread' ? 'bg-green-800 text-white' : '' }}" href="{{ route('notifications.index') }}">All</a>
    <a class="px-3 py-1 border rounded {{ request('filter') === 'unread' ? 'bg-green-800 text-white' : '' }}" href="{{ route('notifications.index', ['filter' => 'unread']) }}">Unread</a>
    <form method="POST" action="{{ route('notifications.read-all') }}">@csrf<button class="px-3 py-1 border rounded">Mark all as read</button></form>
    <a class="ml-auto text-green-800 underline" href="{{ route('notification-settings.edit') }}">Notification settings</a>
  </div>
  <div class="bg-white shadow rounded divide-y">
    @forelse($notifications as $n)
      @php $sev = $n->data['severity'] ?? 'info'; @endphp
      <form method="POST" action="{{ route('notifications.read', $n->id) }}">@csrf
        <button class="w-full text-left p-4 flex gap-3 hover:bg-gray-50 {{ $n->read_at ? 'opacity-60' : '' }}">
          <span class="mt-1 h-2.5 w-2.5 rounded-full shrink-0 {{ ['critical' => 'bg-red-600', 'warning' => 'bg-amber-500', 'info' => 'bg-blue-500'][$sev] ?? 'bg-gray-400' }}"></span>
          <span class="flex-1"><span class="block font-medium">{{ $n->data['title'] }}</span><span class="block text-gray-600">{{ $n->data['body'] }}</span></span>
          <span class="text-gray-400 whitespace-nowrap">{{ $n->created_at->diffForHumans() }}</span>
        </button>
      </form>
    @empty<div class="p-8 text-center text-gray-500">No notifications.</div>@endforelse
  </div>
  {{ $notifications->links() }}
</div>
</x-app-layout>
