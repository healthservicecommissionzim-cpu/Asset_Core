<x-app-layout>
<x-slot name="header"><h2 class="font-semibold text-xl">Import · {{ $batch->filename }}</h2></x-slot>
<div class="py-6 w-full px-4 sm:px-6 lg:px-8 space-y-4 text-sm">
  @if(session('status'))<div class="p-3 bg-green-100 rounded">{{ session('status') }}</div>@endif
  <div class="bg-white shadow rounded p-4 flex flex-wrap gap-6 items-center">
    <div><b>Status</b><br>{{ ucfirst($batch->status) }}</div><div><b>Imported</b><br>{{ $batch->created_count }}</div><div><b>Skipped</b><br>{{ $batch->error_rows }}</div>
    <div><b>By</b><br>{{ $batch->user->name }} · {{ $batch->created_at->format('d M Y H:i') }}</div>
    @if($batch->status === 'committed')
      <form method="POST" action="{{ route('imports.undo', $batch) }}" onsubmit="return confirm('Undo this import? Assets without any history are archived.')" class="ml-auto">@csrf<button class="px-3 py-2 border border-red-400 text-red-600 rounded">Undo this import</button></form>
    @endif
    <a class="px-3 py-2 border rounded {{ $batch->status === 'committed' ? '' : 'ml-auto' }}" href="{{ route('imports.errors', $batch) }}">Rows that were skipped (CSV)</a>
  </div>
  <div class="bg-white shadow rounded overflow-x-auto"><table class="min-w-full">
    <thead class="bg-gray-50 text-left"><tr><th class="p-2">Tag</th><th class="p-2">Name</th><th class="p-2">Category</th><th class="p-2">Status</th></tr></thead><tbody>
    @forelse($assets as $a)<tr class="border-t"><td class="p-2 font-mono"><a class="text-green-800 underline" href="{{ route('assets.show', $a) }}">{{ $a->asset_tag }}</a></td><td class="p-2">{{ $a->name }}</td><td class="p-2">{{ $a->category->name }}</td><td class="p-2">{{ $a->status->label() }}</td></tr>
    @empty<tr><td colspan="4" class="p-6 text-center text-gray-500">No assets from this import are in the register.</td></tr>@endforelse
  </tbody></table></div>
  @if($assets->count() >= 100)<p class="text-gray-500">Showing the first 100.</p>@endif
</div>
</x-app-layout>
