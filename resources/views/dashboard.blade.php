<x-app-layout>
@php $hr = now()->hour; $greet = $hr < 12 ? 'Good morning' : ($hr < 18 ? 'Good afternoon' : 'Good evening'); @endphp
<x-slot name="header">
  <div>
    <h2 class="font-semibold text-xl">{{ $greet }}, {{ auth()->user()->name }}</h2>
    <p class="text-gray-500 text-sm">{{ auth()->user()->roleLabel() }} · {{ now()->toFormattedDateString() }}</p>
  </div>
</x-slot>
<div class="py-6 w-full px-4 sm:px-6 lg:px-8 space-y-6">

  <div class="flex flex-wrap gap-2">
    <a href="{{ route('requests.create') }}" class="px-4 py-2 bg-green-800 text-white rounded">Request a resource</a>
    <a href="{{ route('scan.index') }}" class="px-4 py-2 border rounded">Scan a tag</a>
    <a href="{{ route('assets.index') }}" class="px-4 py-2 border rounded">{{ $employee ? 'My items' : 'Asset registry' }}</a>
    @can('assets.create')<a href="{{ route('assets.create') }}" class="px-4 py-2 border rounded">Register asset</a>@endcan
    @can('assets.approve')<a href="{{ route('approvals.index') }}" class="px-4 py-2 border rounded">Review approvals</a>@endcan
  </div>

  <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-6 gap-3">
    @php $tile = fn ($label, $n, $href = null) => compact('label', 'n', 'href'); @endphp
    @foreach ($employee
        ? [$tile('Items assigned to me', $total), $tile('Awaiting my sign-off', $unsigned->count())]
        : array_filter([
            $tile('Assets in scope', $total, route('assets.index')),
            ...collect([\App\Enums\AssetStatus::InStock, \App\Enums\AssetStatus::Deployed, \App\Enums\AssetStatus::InMaintenance, \App\Enums\AssetStatus::Missing])
                ->map(fn ($s) => $tile($s->label(), $byStatus[$s->value] ?? 0, route('assets.index', ['status' => $s->value])))->all(),
            auth()->user()->can('assets.approve') ? $tile('Waiting for my approval', $pending, route('approvals.index')) : null,
        ]) as $t)
      @if($t['href'])
        <a href="{{ $t['href'] }}" class="bg-white shadow rounded p-4 block"><div class="text-3xl font-bold">{{ $t['n'] }}</div><div class="text-sm text-gray-500">{{ $t['label'] }}</div></a>
      @else
        <div class="bg-white shadow rounded p-4"><div class="text-3xl font-bold">{{ $t['n'] }}</div><div class="text-sm text-gray-500">{{ $t['label'] }}</div></div>
      @endif
    @endforeach
  </div>

  @if(count($charts))
  <div class="grid md:grid-cols-2 xl:grid-cols-3 gap-4">
    @foreach($charts as $c)
      <x-chart.card :title="$c['title']" :sub="$c['sub'] ?? null" :wide="$c['wide'] ?? false">
        <x-dynamic-component :component="'chart.'.$c['component']" :data="$c['data']" :money="$c['money'] ?? false" :center="$c['center'] ?? null" />
      </x-chart.card>
    @endforeach
  </div>
  @endif

  <div class="grid md:grid-cols-2 2xl:grid-cols-3 gap-4">

    <div class="bg-white shadow rounded p-4">
      <h4 class="font-semibold mb-2">Needs attention</h4>
      <ul class="list-disc ml-5 text-sm space-y-1">
        @foreach($expiring as $a)<li><a class="text-green-800 underline" href="{{ route('assets.show',$a) }}">{{ $a->name }}</a>: warranty expires {{ $a->warranty_expiry->diffForHumans() }}</li>@endforeach
        @foreach($fleet as [$a, $msg])<li><a class="text-green-800 underline" href="{{ route('assets.show',$a) }}">{{ $a->name }}</a>: {{ $msg }}</li>@endforeach
        @foreach($licences as $l)<li><a class="text-green-800 underline" href="{{ route('licenses.show',$l) }}">{{ $l->name }}</a>: licence {{ $l->expires_on->isPast() ? 'expired' : 'expires' }} {{ $l->expires_on->diffForHumans() }}</li>@endforeach
        @foreach($wipes as $w)<li><a class="text-green-800 underline" href="{{ route('assets.show',$w->asset) }}">{{ $w->asset->name }}</a>: data-wipe checklist pending</li>@endforeach
        @if($requestsAction)<li><a class="text-green-800 underline" href="{{ route('requests.index', ['tab' => 'action']) }}">{{ $requestsAction }} resource request(s) need your action</a></li>@endif
        @if($myOpenRequests)<li><a class="text-green-800 underline" href="{{ route('requests.index', ['tab' => 'mine']) }}">You have {{ $myOpenRequests }} open request(s)</a></li>@endif
        @foreach($plansDue as $p)<li><a class="text-green-800 underline" href="{{ route('assets.show',$p->asset) }}">{{ $p->asset->name }}</a>: {{ strtolower($p->title) }} {{ $p->dueText() }}</li>@endforeach
        @if($ticketCount)<li><a class="text-green-800 underline" href="{{ route('work-orders.index') }}">{{ $ticketCount }} open repair/maintenance ticket(s)@if($urgent) · {{ $urgent }} urgent @endif</a></li>@endif
        @foreach($lowStock as $a)<li><a class="text-green-800 underline" href="{{ route('assets.show',$a) }}">{{ $a->name }}</a>: low stock ({{ $a->quantity }} left, reorder level {{ $a->min_quantity }})</li>@endforeach
        @foreach($overdue as $o)<li><a class="text-green-800 underline" href="{{ route('assets.show',$o->asset) }}">{{ $o->asset->name }}</a>: overdue by {{ $o->due_at->diffForHumans(null, true) }} (held by {{ $o->assignee?->name ?? 'unknown' }})</li>@endforeach
        @if($signoffs)<li><a class="text-green-800 underline" href="{{ route('audits.index') }}">{{ $signoffs }} room audit(s) waiting for your sign-off</a></li>@endif
        @foreach($missing as $a)<li><a class="text-green-800 underline" href="{{ route('assets.show',$a) }}">{{ $a->name }}</a> is marked missing</li>@endforeach
        @foreach($unsigned as $as)<li>{{ $employee ? 'Please confirm receipt of' : 'Handover not yet signed:' }} <a class="text-green-800 underline" href="{{ route('assets.show',$as->asset) }}">{{ $as->asset->name }}</a></li>@endforeach
        @if($pending)<li><a class="text-green-800 underline" href="{{ route('approvals.index') }}">{{ $pending }} request(s) waiting for your approval</a></li>@endif
        @if($expiring->isEmpty() && ! $requestsAction && ! $myOpenRequests && $fleet->isEmpty() && $licences->isEmpty() && $wipes->isEmpty() && $lowStock->isEmpty() && $plansDue->isEmpty() && ! $ticketCount && $overdue->isEmpty() && ! $signoffs && $missing->isEmpty() && $unsigned->isEmpty() && ! $pending)<li class="list-none -ml-5 text-gray-500">Nothing needs attention right now.</li>@endif
      </ul>
    </div>

    @if($employee)
    <div class="bg-white shadow rounded p-4"><h4 class="font-semibold mb-2">My items</h4>
      <ul class="list-disc ml-5 text-sm">@forelse($mine as $a)<li><a class="text-green-800 underline" href="{{ route('assets.show',$a) }}">{{ $a->name }}</a> <span class="font-mono">{{ $a->asset_tag }}</span></li>@empty<li class="list-none -ml-5 text-gray-500">Nothing is assigned to you yet.</li>@endforelse</ul></div>
    @endif
  </div>
</div>
</x-app-layout>
