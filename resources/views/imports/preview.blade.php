<x-app-layout>
<x-slot name="header"><h2 class="font-semibold text-xl">Check results · {{ $batch->filename }}</h2></x-slot>
<div class="py-6 w-full px-4 sm:px-6 lg:px-8 space-y-4 text-sm">
  <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
    <div class="bg-white shadow rounded p-4"><div class="text-3xl font-bold">{{ $batch->total_rows }}</div><div class="text-gray-500">Rows in file</div></div>
    <div class="bg-white shadow rounded p-4"><div class="text-3xl font-bold text-green-700">{{ $batch->valid_rows }}</div><div class="text-gray-500">Ready to import</div></div>
    <div class="bg-white shadow rounded p-4"><div class="text-3xl font-bold text-red-600">{{ $batch->error_rows }}</div><div class="text-gray-500">Have problems (will be skipped)</div></div>
    <div class="bg-white shadow rounded p-4"><div class="text-3xl font-bold text-amber-600">{{ $warnRows }}</div><div class="text-gray-500">Ready, with a warning</div></div>
  </div>

  <div class="flex flex-wrap gap-2 items-center">
    <a class="px-3 py-2 border rounded" href="{{ route('imports.mapping', $batch) }}">← Change column matching</a>
    @if($batch->error_rows)<a class="px-3 py-2 border rounded" href="{{ route('imports.errors', $batch) }}">Download the rows to fix (CSV)</a>@endif
    @if($batch->valid_rows)
      <form method="POST" action="{{ route('imports.commit', $batch) }}" onsubmit="return confirm('Import {{ $batch->valid_rows }} asset(s) now?')">@csrf
        <button class="px-4 py-2 bg-green-800 text-white rounded">Import {{ $batch->valid_rows }} valid row(s)</button></form>
    @endif
  </div>
  @if($batch->error_rows)<p class="text-gray-600">Rows with problems are skipped. Fix them in your spreadsheet and upload them as a new file, or fix everything first and re-upload the whole file.</p>@endif

  <div class="bg-white shadow rounded overflow-x-auto"><table class="min-w-full">
    <thead class="bg-gray-50 text-left"><tr><th class="p-2">Line</th><th class="p-2">Name</th><th class="p-2">Tag</th><th class="p-2">Result</th></tr></thead><tbody>
    @foreach($shown as $x)
      <tr class="border-t align-top"><td class="p-2">{{ $x['line'] }}</td><td class="p-2">{{ $x['name'] ?: '—' }}</td><td class="p-2 font-mono">{{ $x['tag'] ?: 'auto' }}</td>
        <td class="p-2">@forelse($x['errors'] as $e)<div class="text-red-600">✗ {{ $e }}</div>@empty<span class="text-green-700">✓ OK</span>@endforelse
          @foreach($x['warnings'] as $w)<div class="text-amber-600">! {{ $w }}</div>@endforeach</td></tr>
    @endforeach
  </tbody></table></div>
  @if(count($results) > 300)<p class="text-gray-500">Showing the first 300 of {{ count($results) }} rows. The counts above cover the whole file; download the rows to fix for the full list of problems.</p>@endif
</div>
</x-app-layout>
