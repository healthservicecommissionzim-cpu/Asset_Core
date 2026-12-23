<x-app-layout>
<x-slot name="header"><h2 class="font-semibold text-xl">Data and backups</h2></x-slot>
<div class="py-6 w-full px-4 sm:px-6 lg:px-8 space-y-4 text-sm">
  @if(session('status'))<div class="p-3 bg-green-100 rounded">{{ session('status') }}</div>@endif
  @if($errors->any())<div class="p-3 bg-red-100 rounded">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif

  <div class="bg-white shadow rounded p-4 space-y-2"><h3 class="font-semibold">Exports</h3>
    <div class="flex gap-2"><a class="px-3 py-1 border rounded" href="{{ route('admin.data.export', 'assets') }}">Asset register (CSV)</a><a class="px-3 py-1 border rounded" href="{{ route('admin.data.export', 'audit') }}">Audit trail (CSV)</a></div></div>

  <div class="bg-white shadow rounded p-4 space-y-2"><h3 class="font-semibold">Database backups</h3>
    <form method="POST" action="{{ route('admin.data.backup') }}">@csrf<button class="px-3 py-1 bg-green-800 text-white rounded">Run backup now</button></form>
    <p class="text-gray-500">Nightly backups run automatically once scheduled (see the README). They are stored privately on the server; copy them off-site too.</p>
    <table class="w-full"><tbody>@forelse($backups as $b)<tr class="border-t"><td class="py-1"><a class="text-green-800 underline" href="{{ route('admin.data.backup.download', $b['name']) }}">{{ $b['name'] }}</a></td><td>{{ number_format($b['size'] / 1024) }} KB</td><td>{{ $b['at']->format('d M Y H:i') }}</td></tr>
      @empty<tr><td class="text-gray-500">No backups yet.</td></tr>@endforelse</tbody></table></div>

  <div class="bg-white shadow rounded p-4 overflow-x-auto"><h3 class="font-semibold mb-2">Deleted assets (archive)</h3>
    <table class="w-full"><tbody>
    @forelse($trashed as $a)
      <tr class="border-t"><td class="py-1 font-mono">{{ $a->asset_tag }}</td><td>{{ $a->name }}</td><td>{{ $a->deleted_at->format('d M Y') }}</td>
        <td><form method="POST" action="{{ route('admin.data.restore', $a->id) }}">@csrf<button class="px-2 py-0.5 border rounded">Restore</button></form></td>
        <td><form method="POST" action="{{ route('admin.data.purge', $a->id) }}" class="flex gap-1">@csrf @method('DELETE')<input name="confirm_tag" placeholder="Type {{ $a->asset_tag }}" class="border rounded px-2 py-0.5"><button class="px-2 py-0.5 border border-red-400 text-red-600 rounded">Delete permanently</button></form></td></tr>
    @empty<tr><td class="text-gray-500">No deleted assets.</td></tr>@endforelse
    </tbody></table>
    <p class="text-gray-500 mt-2">Permanent deletion only works for assets with no custody, repair or other history; everything else must be kept for the audit trail.</p></div>
</div>
</x-app-layout>
