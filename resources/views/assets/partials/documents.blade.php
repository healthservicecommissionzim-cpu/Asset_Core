@php $canDocs = auth()->user()->can('documents', $asset); @endphp
<div class="bg-white shadow rounded p-4 text-sm">
  <h3 class="font-semibold mb-2">Compliance vault</h3>
  <table class="w-full"><thead class="text-left text-gray-500"><tr><th>Type</th><th>Title</th><th>Expires</th><th>Added by</th><th></th></tr></thead><tbody>
  @forelse($documents as $d)
    @php $ex = $d->expiryState(); @endphp
    <tr class="border-t"><td>{{ \App\Models\AssetDocument::TYPES[$d->type] ?? $d->type }}</td>
      <td><a class="text-green-800 underline" href="{{ route('documents.download', $d) }}">{{ $d->title }}</a></td>
      <td class="{{ $ex === 'expired' ? 'text-red-600 font-semibold' : ($ex === 'expiring' ? 'text-amber-600' : '') }}">{{ $d->expires_on?->toFormattedDateString() ?? '—' }}{{ $ex === 'expired' ? ' (expired)' : ($ex === 'expiring' ? ' (soon)' : '') }}</td>
      <td>{{ $d->uploader->name }}</td>
      <td>@if($canDocs)<form method="POST" action="{{ route('documents.destroy', $d) }}" onsubmit="return confirm('Remove this document?')">@csrf @method('DELETE')<button class="text-red-600">Remove</button></form>@endif</td></tr>
  @empty<tr><td colspan="5" class="text-gray-500 py-2">No documents yet.</td></tr>@endforelse
  </tbody></table>

  @if($canDocs)
  <form method="POST" action="{{ route('documents.store', $asset) }}" enctype="multipart/form-data" class="grid md:grid-cols-5 gap-2 border-t mt-3 pt-3">@csrf
    <select name="type" class="border rounded px-2 py-1">@foreach(\App\Models\AssetDocument::TYPES as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select>
    <input name="title" placeholder="Title" class="border rounded px-2 py-1" required>
    <input type="date" name="expires_on" class="border rounded px-2 py-1" title="Expiry date (if any)">
    <input type="file" name="file" class="text-xs" required>
    <button class="px-3 py-1 bg-green-800 text-white rounded">Upload</button>
    @error('file')<div class="md:col-span-5 text-red-600">{{ $message }}</div>@enderror
  </form>
  @endif
</div>
