<x-app-layout>
<x-slot name="header"><h2 class="font-semibold text-xl">Asset Registry</h2></x-slot>
<div class="py-6 w-full px-4 sm:px-6 lg:px-8 space-y-4">
  @if(session('status'))<div class="p-3 bg-green-100 rounded">{{ session('status') }}</div>@endif

  <form method="GET" class="flex flex-wrap gap-2 items-end">
    <input name="q" value="{{ request('q') }}" placeholder="Tag, name or serial" class="border rounded px-3 py-2">
    <select name="category_id" class="border rounded px-3 py-2"><option value="">All categories</option>
      @foreach($categories as $c)<option value="{{ $c->id }}" @selected(request('category_id')==$c->id)>{{ $c->name }}</option>@endforeach</select>
    <select name="status" class="border rounded px-3 py-2"><option value="">All statuses</option>
      @foreach($statuses as $s)<option value="{{ $s->value }}" @selected(request('status')==$s->value)>{{ $s->label() }}</option>@endforeach</select>
    <button class="px-4 py-2 bg-gray-800 text-white rounded">Filter</button>
    <a href="{{ route('scan.index') }}" class="px-4 py-2 border rounded">Scan</a>
    @can('assets.create')<a href="{{ route('assets.create') }}" class="px-4 py-2 bg-indigo-600 text-white rounded">+ New asset</a>@endcan
  </form>

  <form method="GET" action="{{ route('labels.sheet') }}" target="_blank">
  <div class="bg-white shadow rounded overflow-x-auto">
    <table class="min-w-full text-sm">
      <thead class="bg-gray-50 text-left"><tr>
        <th class="p-3"></th><th class="p-3">Tag</th><th class="p-3">Name</th><th class="p-3">Category</th>
        <th class="p-3">Status</th><th class="p-3">Branch</th><th class="p-3">Holder / Location</th></tr></thead>
      <tbody>
      @forelse($assets as $a)
        <tr class="border-t">
          <td class="p-3"><input type="checkbox" name="ids[]" value="{{ $a->id }}"></td>
          <td class="p-3 font-mono"><a class="text-indigo-600" href="{{ route('assets.show',$a) }}">{{ $a->asset_tag }}</a></td>
          <td class="p-3">{{ $a->name }}</td>
          <td class="p-3">{{ $a->category->name }}</td>
          <td class="p-3">{{ $a->status->label() }}</td>
          <td class="p-3">{{ $a->branch->name }}</td>
          <td class="p-3">{{ $a->holder?->name ?? $a->location?->name ?? '—' }}</td>
        </tr>
      @empty<tr><td colspan="7" class="p-6 text-center text-gray-500">No assets found.</td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
  @can('labels.print')<button class="mt-2 px-4 py-2 border rounded">Print labels for selected</button>@endcan
  </form>
  {{ $assets->links() }}
</div>
</x-app-layout>
