<x-app-layout>
<x-slot name="header"><h2 class="font-semibold text-xl">{{ $license->name }}</h2></x-slot>
<div class="py-6 w-full px-4 sm:px-6 lg:px-8 space-y-4 text-sm">
  @if(session('status'))<div class="p-3 bg-green-100 rounded">{{ session('status') }}</div>@endif
  @error('seat')<div class="p-3 bg-red-100 rounded">{{ $message }}</div>@enderror

  <div class="bg-white shadow rounded p-4 grid md:grid-cols-4 gap-3">
    <div><b>Seats</b><br>{{ $license->seats_count }} used of {{ $license->seats_total }} ({{ $license->seatsFree() }} free)</div>
    <div><b>Expires</b><br>{{ $license->expires_on?->toFormattedDateString() ?? '—' }}</div>
    <div><b>Key</b><br><span class="font-mono">{{ $license->maskedKey() }}</span></div>
    <div><b>Vendor</b><br>{{ $license->vendor?->name ?? '—' }}</div>
    @can('licenses.manage')<div class="md:col-span-4"><a class="px-3 py-1 border rounded" href="{{ route('licenses.edit', $license) }}">Edit licence</a></div>@endcan
  </div>

  @can('licenses.manage')
  <form method="POST" action="{{ route('licenses.seats.assign', $license) }}" class="bg-white shadow rounded p-4 flex flex-wrap gap-2 items-end">@csrf
    <label>Device <select name="asset_tag" class="border rounded px-2 py-1"><option value="">—</option>@foreach($assets as $a)<option value="{{ $a->asset_tag }}">{{ $a->asset_tag }} · {{ $a->name }}</option>@endforeach</select></label>
    <span class="pb-1">or</span>
    <label>Person <select name="user_id" class="border rounded px-2 py-1"><option value="">—</option>@foreach($users as $u)<option value="{{ $u->id }}">{{ $u->name }}</option>@endforeach</select></label>
    <button class="px-3 py-1 bg-green-800 text-white rounded">Assign seat</button>
  </form>
  @endcan

  <div class="bg-white shadow rounded overflow-x-auto"><table class="min-w-full">
    <thead class="bg-gray-50 text-left"><tr><th class="p-3">Assigned to</th><th class="p-3">By</th><th class="p-3">Since</th><th class="p-3"></th></tr></thead><tbody>
    @forelse($license->seats as $s)
      <tr class="border-t"><td class="p-3">@if($s->asset)<a class="text-green-800 underline" href="{{ route('assets.show', $s->asset) }}">{{ $s->asset->asset_tag }} · {{ $s->asset->name }}</a>@else {{ $s->user?->name }} @endif</td>
        <td class="p-3">{{ $s->assigner->name }}</td><td class="p-3">{{ $s->created_at->toFormattedDateString() }}</td>
        <td class="p-3">@can('licenses.manage')<form method="POST" action="{{ route('seats.release', $s) }}">@csrf @method('DELETE')<button class="text-red-600">Release</button></form>@endcan</td></tr>
    @empty<tr><td colspan="4" class="p-6 text-center text-gray-500">No seats assigned yet.</td></tr>@endforelse
  </tbody></table></div>
</div>
</x-app-layout>
