<x-app-layout>
<x-slot name="header"><h2 class="font-semibold text-xl">Overdue returns</h2></x-slot>
<div class="py-6 w-full px-4 sm:px-6 lg:px-8">
  <div class="bg-white shadow rounded overflow-x-auto"><table class="min-w-full text-sm">
    <thead class="bg-gray-50 text-left"><tr><th class="p-3">Asset</th><th class="p-3">Held by</th><th class="p-3">Due</th><th class="p-3">Overdue by</th><th class="p-3">Checked out by</th></tr></thead><tbody>
    @forelse($rows as $a)
      <tr class="border-t"><td class="p-3"><a class="text-green-800 underline" href="{{ route('assets.show', $a->asset) }}">{{ $a->asset->asset_tag }} · {{ $a->asset->name }}</a>@if($a->asset->is_shared_tool) <span class="text-xs text-blue-700">(shared tool)</span>@endif</td>
        <td class="p-3">{{ $a->assignee?->name ?? '—' }}</td><td class="p-3">{{ $a->due_at->format('d M Y H:i') }}</td>
        <td class="p-3 text-red-600 font-semibold">{{ $a->due_at->diffForHumans(null, true) }}</td><td class="p-3">{{ $a->checkedOutBy->name }}</td></tr>
    @empty<tr><td colspan="5" class="p-6 text-center text-gray-500">Nothing is overdue.</td></tr>@endforelse
  </tbody></table></div>
</div>
</x-app-layout>
