<x-app-layout>
<x-slot name="header"><h2 class="font-semibold text-xl">Audit: {{ $session->location->path }}</h2></x-slot>
@php
  $found = $items->get('found', collect()); $missing = $items->get('missing', collect()); $unexpected = $items->get('unexpected', collect());
  $total = $found->count() + $missing->count();
  $u = auth()->user();
@endphp
<div class="py-6 w-full px-4 sm:px-6 lg:px-8 space-y-4 text-sm">
  @if(session('status'))<div class="p-3 bg-green-100 rounded">{{ session('status') }}</div>@endif
  @if($errors->any())<div class="p-3 bg-red-100 rounded">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif

  <div class="grid grid-cols-2 md:grid-cols-5 gap-3">
    <div class="bg-white shadow rounded p-4"><div class="text-3xl font-bold">{{ $found->count() }}<span class="text-lg text-gray-400"> / {{ $total }}</span></div><div class="text-gray-500">Found</div></div>
    <div class="bg-white shadow rounded p-4"><div class="text-3xl font-bold text-red-600">{{ $session->isOpen() ? '—' : $missing->count() }}</div><div class="text-gray-500">Missing</div></div>
    <div class="bg-white shadow rounded p-4"><div class="text-3xl font-bold text-amber-600">{{ $unexpected->count() }}</div><div class="text-gray-500">Unexpected</div></div>
    <div class="bg-white shadow rounded p-4 col-span-2"><div class="font-semibold">{{ ['open' => 'In progress', 'submitted' => 'Awaiting sign-off', 'signed_off' => 'Signed off'][$session->status] }}</div>
      <div class="text-gray-500">Started by {{ $session->starter->name }} · {{ $session->started_at->format('d M H:i') }}@if($session->signer)<br>Signed off by {{ $session->signer->name }} · {{ $session->signed_off_at->format('d M H:i') }}@endif</div></div>
  </div>

  @if($session->isOpen() && $u->can('audits.run'))
  <div class="bg-white shadow rounded p-4 space-y-3">
    <h3 class="font-semibold">Scan items in this room</h3>
    <div id="reader" class="max-w-md"></div>
    <div id="scanmsg" class="min-h-6" role="status"></div>
    <form method="POST" action="{{ route('audits.scan', $session) }}" class="flex gap-2">@csrf
      <input name="asset_tag" placeholder="…or type a tag" class="border rounded px-3 py-2 flex-1 max-w-md"><button class="px-3 py-2 border rounded">Check</button></form>
    <form method="POST" action="{{ route('audits.submit', $session) }}" onsubmit="return confirm('Submit this audit? Items not scanned will be recorded as missing.')" class="flex gap-2">@csrf
      <input name="notes" placeholder="Notes (optional)" class="border rounded px-3 py-2 flex-1 max-w-md"><button class="px-4 py-2 bg-green-800 text-white rounded">Submit audit</button></form>
  </div>
  <script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
  <script>
    const scanUrl = @json(route('audits.scan', $session)), csrf = @json(csrf_token()), msg = document.getElementById('scanmsg');
    let last = '', lastAt = 0;
    async function send(raw) {
      const now = Date.now(); if (raw === last && now - lastAt < 3000) return; last = raw; lastAt = now;
      const res = await fetch(scanUrl, {method: 'POST', headers: {'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'Content-Type': 'application/json'}, body: JSON.stringify({asset_tag: raw})});
      const j = await res.json().catch(() => ({message: 'Scan failed.'}));
      msg.textContent = j.message || (j.errors && Object.values(j.errors)[0][0]) || 'Scan failed.';
      msg.className = 'font-semibold ' + (j.result === 'found' ? 'text-green-700' : j.result === 'unexpected' ? 'text-amber-600' : 'text-red-600');
      if (j.result === 'found' || j.result === 'unexpected') setTimeout(() => location.reload(), 900);
    }
    new Html5QrcodeScanner('reader', {fps: 10, qrbox: 220}, false).render(send, () => {});
  </script>
  @endif

  @if($session->status === 'submitted' && $u->can('audits.signoff'))
  <form method="POST" action="{{ route('audits.signoff', $session) }}" class="bg-white shadow rounded p-4 flex items-center gap-3">@csrf
    <span class="flex-1">Review the result below, then sign off this branch audit.</span><button class="px-4 py-2 bg-green-800 text-white rounded">Sign off</button></form>
  @endif

  @foreach ([['Missing', $missing, 'text-red-600'], ['Unexpected (found here, belongs elsewhere)', $unexpected, 'text-amber-600'], ['Found', $found, 'text-green-700']] as [$title, $list, $cls])
  <div class="bg-white shadow rounded p-4 overflow-x-auto">
    <h3 class="font-semibold mb-2 {{ $cls }}">{{ $title }} ({{ $list->count() }})</h3>
    <table class="w-full"><tbody>
    @forelse($list as $i)
      <tr class="border-t align-top"><td class="py-1 font-mono">{{ $i->asset->asset_tag }}</td><td><a class="text-green-800 underline" href="{{ route('assets.show', $i->asset) }}">{{ $i->asset->name }}</a></td>
        <td>@if($i->flagged)<span class="text-red-600">Flagged: {{ $i->flag_note }}</span>
          @elseif(! $session->isOpen() && $u->can('audits.flag') && $title !== 'Found')
            <form method="POST" action="{{ route('audit-items.flag', $i) }}" class="flex gap-1">@csrf<input name="flag_note" placeholder="Discrepancy note" class="border rounded px-2 py-0.5" required><button class="px-2 border rounded">Flag</button></form>@endif</td></tr>
    @empty<tr><td class="text-gray-500">{{ $title === 'Missing' && $session->isOpen() ? 'Calculated when the audit is submitted.' : 'None.' }}</td></tr>@endforelse
    </tbody></table>
  </div>
  @endforeach
</div>
</x-app-layout>
