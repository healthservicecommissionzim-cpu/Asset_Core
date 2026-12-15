<x-app-layout>
<x-slot name="header"><h2 class="font-semibold text-xl">Match your columns · {{ $batch->filename }}</h2></x-slot>
<div class="py-6 w-full px-4 sm:px-6 lg:px-8 space-y-4 text-sm">
  @if($errors->any())<div class="p-3 bg-red-100 rounded">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif
  <p class="text-gray-600">{{ number_format($total) }} rows found. We matched what we could from your column names. Check each one, and set the rest. <b>Name, Category and Branch are required.</b></p>

  <div class="bg-white shadow rounded p-4 overflow-x-auto"><h3 class="font-semibold mb-2">First rows of your file</h3>
    <table class="text-xs"><thead><tr>@foreach($headers as $h)<th class="px-2 py-1 text-left text-gray-500">{{ $h }}</th>@endforeach</tr></thead>
    <tbody>@foreach($sample as $row)<tr class="border-t">@foreach($headers as $i => $h)<td class="px-2 py-1">{{ $row[$i] ?? '' }}</td>@endforeach</tr>@endforeach</tbody></table></div>

  <form method="POST" action="{{ route('imports.preview', $batch) }}" class="bg-white shadow rounded p-4 space-y-4">@csrf
    <div class="grid md:grid-cols-3 gap-3">
      @foreach(\App\Services\AssetImportService::FIELDS as $field => $label)
        <label class="block"><span class="{{ in_array($field, \App\Services\AssetImportService::REQUIRED) ? 'font-semibold' : '' }}">{{ $label }}{{ in_array($field, \App\Services\AssetImportService::REQUIRED) ? ' *' : '' }}</span>
          <select name="map[{{ $field }}]" class="mt-1 w-full border rounded px-2 py-1"><option value="">— not in my file —</option>
            @foreach($headers as $i => $h)<option value="{{ $i }}" @selected(($map[$field] ?? null) === $i)>{{ $h }}</option>@endforeach</select></label>
      @endforeach
    </div>
    <label class="flex items-center gap-2"><input type="checkbox" name="create_vendors" value="1" @checked($batch->options['create_vendors'] ?? true)> Create vendors that do not exist yet</label>
    <button class="px-4 py-2 bg-green-800 text-white rounded">Check my file</button>
  </form>
</div>
</x-app-layout>
