<x-app-layout>
<x-slot name="header"><h2 class="font-semibold text-xl">{{ $asset->asset_tag }} — {{ $asset->name }}</h2></x-slot>
<div class="py-6 w-full px-4 sm:px-6 lg:px-8 space-y-6">
  @if(session('status'))<div class="p-3 bg-green-100 rounded">{{ session('status') }}</div>@endif
  @if($errors->any())<div class="p-3 bg-red-100 rounded">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif

  <div class="bg-white shadow rounded p-6 grid md:grid-cols-3 gap-4 text-sm">
    <div><b>Status</b><br>{{ $asset->status->label() }}</div>
    <div><b>Category</b><br>{{ $asset->category->name }}</div>
    <div><b>Serial / VIN</b><br>{{ $asset->serial_number ?? '—' }}</div>
    <div><b>Vendor</b><br>{{ $asset->vendor?->name ?? '—' }}</div>
    <div><b>Purchase</b><br>{{ $asset->purchase_date?->toFormattedDateString() ?? '—' }} · {{ $asset->purchase_cost ? $asset->currency.' '.number_format($asset->purchase_cost,2) : '—' }}</div>
    <div><b>Warranty expiry</b><br>{{ $asset->warranty_expiry?->toFormattedDateString() ?? '—' }}</div>
    <div><b>Branch / Dept</b><br>{{ $asset->branch->name }} / {{ $asset->department?->name ?? '—' }}</div>
    <div><b>Location</b><br>{{ $asset->location?->path ?? '—' }}</div>
    <div><b>Current holder</b><br>{{ $asset->holder?->name ?? '—' }}</div>
    <div class="md:col-span-3 flex gap-2">
      @can('update',$asset)<a class="px-3 py-1 border rounded" href="{{ route('assets.edit',$asset) }}">Edit</a>@endcan
      @can('label',$asset)<a class="px-3 py-1 border rounded" target="_blank" href="{{ route('assets.label',$asset) }}">Print label</a>@endcan
      @can('delete',$asset)<form method="POST" action="{{ route('assets.destroy',$asset) }}" onsubmit="return confirm('Delete this asset?')">@csrf @method('DELETE')<button class="px-3 py-1 border border-red-400 text-red-600 rounded">Delete</button></form>@endcan
    </div>
  </div>

  @can('checkout',$asset)
  <div class="grid md:grid-cols-3 gap-4">
    @if($asset->status === \App\Enums\AssetStatus::InStock)
    <form method="POST" action="{{ route('assets.checkout',$asset) }}" class="bg-white shadow rounded p-4 space-y-2 md:col-span-2">@csrf
      <h3 class="font-semibold">Check out</h3>
      <div class="flex gap-2">
        <select name="assignee_type" id="atype" class="border rounded px-2 py-1" onchange="swap()">
          <option value="user">Employee</option><option value="department">Department</option><option value="location">Room / Location</option></select>
        <select name="assignee_id" id="aid" class="border rounded px-2 py-1 flex-1"></select>
      </div>
      <input type="datetime-local" name="due_at" class="border rounded px-2 py-1"> <span class="text-xs">Due back (optional)</span>
      <input name="notes" placeholder="Notes" class="w-full border rounded px-2 py-1">
      <button class="px-3 py-1 bg-indigo-600 text-white rounded">Check out</button>
    </form>
    <script>
      const opts = {
        user: @json($users->map(fn($u)=>['id'=>$u->id,'name'=>$u->name])),
        department: @json($departments->map(fn($d)=>['id'=>$d->id,'name'=>$d->name])),
        location: @json($locations->map(fn($l)=>['id'=>$l->id,'name'=>$l->path])),
      };
      function swap(){ const s=document.getElementById('aid'); s.innerHTML=''; opts[document.getElementById('atype').value].forEach(o=>s.add(new Option(o.name,o.id))); }
      swap();
    </script>
    @elseif($asset->status === \App\Enums\AssetStatus::Deployed)
    <form method="POST" action="{{ route('assets.checkin',$asset) }}" class="bg-white shadow rounded p-4 space-y-2 md:col-span-2">@csrf
      <h3 class="font-semibold">Check in</h3>
      <select name="condition" class="border rounded px-2 py-1"><option value="">Condition on return</option>@foreach(['new','good','fair','poor'] as $c)<option>{{ $c }}</option>@endforeach</select>
      <select name="location_id" class="border rounded px-2 py-1"><option value="">Return location</option>@foreach($locations as $l)<option value="{{ $l->id }}">{{ $l->path }}</option>@endforeach</select>
      <input name="notes" placeholder="Notes" class="w-full border rounded px-2 py-1">
      <button class="px-3 py-1 bg-indigo-600 text-white rounded">Check in</button>
    </form>
    @endif

    @can('status',$asset)
    <form method="POST" action="{{ route('assets.status',$asset) }}" class="bg-white shadow rounded p-4 space-y-2">@csrf
      <h3 class="font-semibold">Change status</h3>
      <select name="status" class="border rounded px-2 py-1 w-full">
        @foreach($allowed as $s)@continue($s === \App\Enums\AssetStatus::Deployed)<option value="{{ $s->value }}">{{ $s->label() }}</option>@endforeach</select>
      <input name="reason" placeholder="Reason" class="w-full border rounded px-2 py-1">
      <button class="px-3 py-1 border rounded">Update</button>
      <p class="text-xs text-amber-700">Retiring/disposing needs a second approver.</p>
    </form>
    @endcan
  </div>
  @endcan

  @if($asset->category->kind === 'vehicle') @include('assets.partials.vehicle') @endif
  @if($asset->category->kind === 'ict') @include('assets.partials.ict') @endif
  @if($asset->category->kind === 'movable') @include('assets.partials.movable') @endif
  @isset($tco) @include('assets.partials.value') @endisset
  @include('assets.partials.maintenance')
  @include('assets.partials.documents')

  <div class="bg-white shadow rounded p-4">
    <h3 class="font-semibold mb-2">Custody history</h3>
    <table class="w-full text-sm"><thead class="text-left"><tr><th>Assignee</th><th>Out</th><th>Due</th><th>In</th><th>By</th><th>Handover</th></tr></thead><tbody>
    @forelse($assignments as $a)
      <tr class="border-t"><td>{{ $a->assignee?->name ?? '—' }}</td><td>{{ $a->checked_out_at->format('Y-m-d H:i') }}</td>
        <td class="{{ $a->isOverdue() ? 'text-red-600 font-semibold' : '' }}">{{ $a->due_at?->format('Y-m-d') ?? '—' }}</td>
        <td>{{ $a->checked_in_at?->format('Y-m-d H:i') ?? 'Open' }}</td><td>{{ $a->checkedOutBy->name }}</td>
        <td>@if($a->requires_ack){{ $a->ack_at ? 'Signed '.$a->ack_at->format('Y-m-d') : 'Pending' }}@else — @endif</td></tr>
    @empty<tr><td colspan="6" class="text-gray-500 py-2">No custody records.</td></tr>@endforelse
    </tbody></table>
  </div>

  @if($logs->isNotEmpty())
  <div class="bg-white shadow rounded p-4">
    <h3 class="font-semibold mb-2">Audit trail</h3>
    <table class="w-full text-sm"><tbody>
    @foreach($logs as $l)
      <tr class="border-t align-top"><td class="py-1 whitespace-nowrap">{{ $l->created_at->format('Y-m-d H:i') }}</td><td>{{ $l->user?->name ?? 'system' }}</td><td>{{ $l->event }}</td>
        <td class="font-mono text-xs">{{ json_encode($l->new_values) }}</td></tr>
    @endforeach</tbody></table>
  </div>
  @endif
</div>
</x-app-layout>
