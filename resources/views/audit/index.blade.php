<x-app-layout>
<x-slot name="header"><h2 class="font-semibold text-xl">Audit trail</h2></x-slot>
<div class="py-6 w-full px-4 sm:px-6 lg:px-8 space-y-3">
  <form class="flex gap-2"><select name="event" class="border rounded px-2 py-1"><option value="">All events</option>
    @foreach(['created','updated','status_changed','deleted'] as $e)<option @selected(request('event')==$e)>{{ $e }}</option>@endforeach</select>
    <button class="px-3 py-1 border rounded">Filter</button></form>
  <div class="bg-white shadow rounded overflow-x-auto"><table class="min-w-full text-sm">
    <thead class="bg-gray-50 text-left"><tr><th class="p-2">When</th><th class="p-2">User</th><th class="p-2">Event</th><th class="p-2">Record</th><th class="p-2">Old</th><th class="p-2">New</th><th class="p-2">IP</th></tr></thead><tbody>
    @foreach($logs as $l)
      <tr class="border-t align-top"><td class="p-2 whitespace-nowrap">{{ $l->created_at->format('Y-m-d H:i:s') }}</td><td class="p-2">{{ $l->user?->name ?? 'system' }}</td>
        <td class="p-2">{{ $l->event }}</td><td class="p-2">{{ $l->auditable_type }} #{{ $l->auditable_id }}</td>
        <td class="p-2 font-mono text-xs">{{ json_encode($l->old_values) }}</td><td class="p-2 font-mono text-xs">{{ json_encode($l->new_values) }}</td><td class="p-2">{{ $l->ip_address }}</td></tr>
    @endforeach</tbody></table></div>
  {{ $logs->links() }}
</div>
</x-app-layout>
