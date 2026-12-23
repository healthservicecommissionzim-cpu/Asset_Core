<x-app-layout>
<x-slot name="header"><h2 class="font-semibold text-xl">Maintenance and repairs</h2></x-slot>
<div class="py-6 w-full px-4 sm:px-6 lg:px-8 space-y-4 text-sm">
  @if(session('status'))<div class="p-3 bg-green-100 rounded">{{ session('status') }}</div>@endif
  <form class="flex flex-wrap gap-2">
    <select name="status" class="border rounded px-2 py-1"><option value="">Open only</option><option value="all" @selected(request('status') === 'all')>All</option></select>
    <select name="kind" class="border rounded px-2 py-1"><option value="">Repairs and preventive</option><option value="repair" @selected(request('kind') === 'repair')>Repairs</option><option value="preventive" @selected(request('kind') === 'preventive')>Preventive</option></select>
    <label class="flex items-center gap-1"><input type="checkbox" name="mine" value="1" @checked(request('mine'))> Mine</label>
    <button class="px-3 py-1 border rounded">Filter</button>
  </form>
  <div class="bg-white shadow rounded overflow-x-auto"><table class="min-w-full">
    <thead class="bg-gray-50 text-left"><tr><th class="p-3">Priority</th><th class="p-3">Title</th><th class="p-3">Asset</th><th class="p-3">Type</th><th class="p-3">Status</th><th class="p-3">Reported</th><th class="p-3">Assigned</th></tr></thead><tbody>
    @forelse($orders as $o)
      <tr class="border-t"><td class="p-3 {{ ['urgent' => 'text-red-600 font-semibold', 'high' => 'text-amber-600'][$o->priority] ?? '' }}">{{ $o->priority }}</td>
        <td class="p-3"><a class="text-green-800 underline" href="{{ route('work-orders.show', $o) }}">{{ $o->title }}</a></td>
        <td class="p-3">{{ $o->asset->asset_tag }} · {{ $o->asset->name }}</td><td class="p-3">{{ $o->kind }}</td><td class="p-3">{{ str_replace('_', ' ', $o->status) }}</td>
        <td class="p-3">{{ $o->reported_at->format('d M') }} by {{ $o->reporter->name }}</td><td class="p-3">{{ $o->assignee?->name ?? '—' }}</td></tr>
    @empty<tr><td colspan="7" class="p-6 text-center text-gray-500">No work orders.</td></tr>@endforelse
  </tbody></table></div>
  {{ $orders->links() }}
</div>
</x-app-layout>
