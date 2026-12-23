<x-app-layout>
<x-slot name="header"><h2 class="font-semibold text-xl">Import assets</h2></x-slot>
<div class="py-6 w-full px-4 sm:px-6 lg:px-8 space-y-4 text-sm">
  @if(session('status'))<div class="p-3 bg-green-100 rounded">{{ session('status') }}</div>@endif
  @if($errors->any())<div class="p-3 bg-red-100 rounded">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif

  <div class="bg-white shadow rounded p-4 space-y-3">
    <h3 class="font-semibold">Bring in an existing asset register</h3>
    <ol class="list-decimal ml-5 text-gray-600 space-y-1"><li>Save your spreadsheet as a <b>CSV</b> file (in Excel: File → Save As → CSV).</li><li>Upload it, and confirm which column is which.</li>
      <li>We check every row and show the problems. <b>Nothing is saved yet.</b></li><li>Import the good rows. The whole import can be undone.</li></ol>
    <form method="POST" action="{{ route('imports.store') }}" enctype="multipart/form-data" class="flex flex-wrap gap-2 items-center">@csrf
      <input type="file" name="file" accept=".csv,.txt" required class="text-sm"><button class="px-4 py-2 bg-green-800 text-white rounded">Upload and continue</button>
      <a class="underline text-green-800" href="{{ route('imports.template') }}">Download the template</a></form>
    <p class="text-gray-500">Up to {{ number_format(\App\Services\AssetImportService::MAX_ROWS) }} rows per file. Dates can be 2025-03-31 or 31/03/2025. Branches, departments, locations and categories must already exist; people are matched by email.</p>
  </div>

  <div class="bg-white shadow rounded overflow-x-auto"><table class="min-w-full">
    <thead class="bg-gray-50 text-left"><tr><th class="p-3">File</th><th class="p-3">By</th><th class="p-3">When</th><th class="p-3">Status</th><th class="p-3">Imported</th></tr></thead><tbody>
    @forelse($batches as $b)
      <tr class="border-t"><td class="p-3"><a class="text-green-800 underline" href="{{ in_array($b->status, ['uploaded', 'previewed']) ? route('imports.mapping', $b) : route('imports.show', $b) }}">{{ $b->filename }}</a></td>
        <td class="p-3">{{ $b->user->name }}</td><td class="p-3">{{ $b->created_at->format('d M Y H:i') }}</td><td class="p-3">{{ ucfirst($b->status) }}</td><td class="p-3">{{ $b->created_count }}</td></tr>
    @empty<tr><td colspan="5" class="p-6 text-center text-gray-500">No imports yet.</td></tr>@endforelse
  </tbody></table></div>
</div>
</x-app-layout>
