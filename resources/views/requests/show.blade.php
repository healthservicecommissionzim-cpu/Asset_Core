<x-app-layout>
<x-slot name="header"><h2 class="font-semibold text-xl">{{ $req->reference }} · {{ $req->title }}</h2></x-slot>
@php
  $inp = 'border rounded px-2 py-1';
  $steps = $req->route === 'stock' ? ['submitted' => 'Requested', 'approved' => 'Approved', 'issued' => 'Issued']
         : ['submitted' => 'Requested', 'approved' => 'Approved', 'ordered' => 'Ordered', 'received' => 'Received', 'issued' => 'Issued'];
  $keys = array_keys($steps); $at = array_search($req->status, $keys);
@endphp
<div class="py-6 w-full px-4 sm:px-6 lg:px-8 space-y-4 text-sm">
  @if(session('status'))<div class="p-3 bg-green-100 rounded">{{ session('status') }}</div>@endif
  @if($errors->any())<div class="p-3 bg-red-100 rounded">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif

  <div class="bg-white shadow rounded p-4">
    @if(in_array($req->status, ['rejected', 'cancelled']))<p class="font-semibold {{ $req->status === 'rejected' ? 'text-red-600' : 'text-gray-500' }}">{{ $req->statusLabel() }}</p>
    @else
      <ol class="flex flex-wrap gap-2">@foreach($steps as $k => $label)@php $done = $at !== false && array_search($k, $keys) <= $at; @endphp
        <li class="px-3 py-1 rounded-full border {{ $done ? 'bg-green-800 text-white border-green-800' : 'text-gray-500' }}">{{ $label }}</li>@endforeach</ol>
    @endif
  </div>

  <div class="bg-white shadow rounded p-4 grid md:grid-cols-4 gap-3">
    <div><b>Requested by</b><br>{{ $req->requester->name }}{{ $req->department ? ' · '.$req->department->name : '' }}</div>
    <div><b>Category / quantity</b><br>{{ $req->category->name }} · {{ $req->quantity }}</div>
    <div><b>Urgency</b><br>{{ $req->urgency }}{{ $req->needed_by ? ' · needed by '.$req->needed_by->format('d M Y') : '' }}</div>
    <div><b>Status</b><br>{{ $req->statusLabel() }}@if($req->issued_count) · {{ $req->issued_count }} of {{ $req->quantity }} issued @endif</div>
    <div class="md:col-span-4"><b>Reason</b><br>{{ $req->justification }}</div>
    @if($req->decider)<div class="md:col-span-4"><b>Decision</b><br>{{ $req->decider->name }} · {{ $req->decided_at->format('d M Y H:i') }}{{ $req->route ? ' · '.($req->route === 'stock' ? 'issue from stock' : 'send to Procurement') : '' }}{{ $req->decision_note ? ' · '.$req->decision_note : '' }}</div>@endif
    @if($req->po_number)<div class="md:col-span-4"><b>Purchase</b><br>PO {{ $req->po_number }} · {{ $req->vendor?->name }}{{ $req->expected_at ? ' · expected '.$req->expected_at->format('d M Y') : '' }}{{ $req->estimated_cost ? ' · estimated '.number_format($req->estimated_cost, 2) : '' }}</div>@endif
  </div>

  @if($canApprove)
  <div class="grid md:grid-cols-2 gap-4">
    <form method="POST" action="{{ route('requests.approve', $req) }}" class="bg-white shadow rounded p-4 space-y-2">@csrf<h3 class="font-semibold">Approve</h3>
      <label class="flex gap-2"><input type="radio" name="route" value="stock" checked> Issue from stock we already hold</label>
      <label class="flex gap-2"><input type="radio" name="route" value="procure"> We do not have it: send to Procurement to buy</label>
      <input name="note" placeholder="Note (optional)" class="{{ $inp }} w-full"><button class="px-3 py-1 bg-green-800 text-white rounded">Approve</button></form>
    <form method="POST" action="{{ route('requests.reject', $req) }}" class="bg-white shadow rounded p-4 space-y-2">@csrf<h3 class="font-semibold">Decline</h3>
      <input name="note" placeholder="Reason (required)" class="{{ $inp }} w-full" required><button class="px-3 py-1 border border-red-400 text-red-600 rounded">Decline request</button></form>
  </div>
  @endif

  @if($canProcure && $req->status === 'approved' && $req->route === 'procure')
  <form method="POST" action="{{ route('requests.order', $req) }}" class="bg-white shadow rounded p-4 grid md:grid-cols-4 gap-2">@csrf<h3 class="font-semibold md:col-span-4">Record the order</h3>
    <input name="vendor" placeholder="Supplier" class="{{ $inp }}" required><input name="po_number" placeholder="Purchase order no." class="{{ $inp }}" required>
    <label>Expected <input type="date" name="expected_at" class="{{ $inp }} w-full"></label><input type="number" step="0.01" min="0" name="estimated_cost" placeholder="Estimated total cost" class="{{ $inp }}">
    <div class="md:col-span-4"><button class="px-3 py-1 bg-green-800 text-white rounded">Mark as ordered</button></div></form>
  @endif

  @if($canProcure && $req->status === 'ordered')
  <form method="POST" action="{{ route('requests.receive', $req) }}" class="bg-white shadow rounded p-4 grid md:grid-cols-4 gap-2">@csrf<h3 class="font-semibold md:col-span-4">Goods received: register them as assets ({{ $req->quantity }} item(s), one record each)</h3>
    <label>Cost per item <input type="number" step="0.01" min="0" name="unit_cost" class="{{ $inp }} w-full" required></label>
    <label>Date received <input type="date" name="purchase_date" value="{{ today()->toDateString() }}" class="{{ $inp }} w-full" required></label>
    <label>Warranty expiry <input type="date" name="warranty_expiry" class="{{ $inp }} w-full"></label>
    <label>Branch <select name="branch_id" class="{{ $inp }} w-full">@foreach($branches as $b)<option value="{{ $b->id }}" @selected($b->id === $req->requester->branch_id)>{{ $b->name }}</option>@endforeach</select></label>
    <label class="md:col-span-2">Store location <select name="location_id" class="{{ $inp }} w-full"><option value="">—</option>@foreach($locations as $l)<option value="{{ $l->id }}">{{ $l->path }}</option>@endforeach</select></label>
    <label class="md:col-span-4">Serial numbers, one per line (optional) <textarea name="serials" rows="3" class="{{ $inp }} w-full"></textarea></label>
    <div class="md:col-span-4"><button class="px-3 py-1 bg-green-800 text-white rounded">Register received items</button></div></form>
  @endif

  @if($canIssue)
  <form method="POST" action="{{ route('requests.issue', $req) }}" class="bg-white shadow rounded p-4 space-y-2">@csrf
    <h3 class="font-semibold">Issue to {{ $req->requester->name }} ({{ $req->remaining() }} still to issue)</h3>
    @forelse($stock as $a)<label class="flex gap-2"><input type="checkbox" name="assets[]" value="{{ $a->id }}"> <span class="font-mono">{{ $a->asset_tag }}</span> {{ $a->name }}{{ $a->serial_number ? ' · '.$a->serial_number : '' }}</label>
    @empty<p class="text-gray-500">No matching items are in stock. Decline, or ask Procurement to buy: cancel this request and approve a new one with “send to Procurement”.</p>@endforelse
    @if($stock->isNotEmpty())<button class="px-3 py-1 bg-green-800 text-white rounded">Check out to requester</button>@endif
  </form>
  @endif

  @if($req->assets->isNotEmpty())
  <div class="bg-white shadow rounded p-4"><h3 class="font-semibold mb-2">Items linked to this request</h3><ul class="space-y-1">
    @foreach($req->assets as $a)<li><a class="text-green-800 underline" href="{{ route('assets.show', $a) }}">{{ $a->asset_tag }} · {{ $a->name }}</a> · {{ $a->status->label() }}</li>@endforeach</ul></div>
  @endif

  @if($canCancel)<form method="POST" action="{{ route('requests.cancel', $req) }}" onsubmit="return confirm('Cancel this request?')">@csrf<button class="text-red-600 underline">Cancel request</button></form>@endif
</div>
</x-app-layout>
