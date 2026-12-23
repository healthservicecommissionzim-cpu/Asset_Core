<x-app-layout>
<x-slot name="header"><h2 class="font-semibold text-xl text-slate-800">Dashboard</h2></x-slot>

<div class="py-6 w-full px-4 sm:px-6 lg:px-8 space-y-6">
  
  {{-- Welcome Section --}}
  @php 
    $user = auth()->user();
    $canApprove = $user->can('assets.approve');
    $canAudit = $user->can('audit.view');
    
    $hr = now()->hour; 
    $greet = $hr < 12 ? 'Good morning' : ($hr < 18 ? 'Good afternoon' : 'Good evening');
    $greetIcon = $hr < 12 ? '☀️' : ($hr < 18 ? '🌤️' : '🌙');
    
    // Count total alert items
    $alertCount = ($expiring ?? collect())->count() + ($fleet ?? collect())->count() 
      + ($licences ?? collect())->count() + ($wipes ?? collect())->count() 
      + ($plansDue ?? collect())->count() + ($lowStock ?? collect())->count() 
      + ($overdue ?? collect())->count() + ($missing ?? collect())->count() 
      + ($unsigned ?? collect())->count() + ($requestsAction ?? 0) + ($myOpenRequests ?? 0) 
      + ($signoffs ?? 0) + ($pending ?? 0) + (($ticketCount ?? 0) ? 1 : 0);
  @endphp
  
  <div class="bg-gradient-to-r from-[#0A5C3E] to-[#0E7C54] rounded-lg p-6 text-white shadow-lg">
    <h3 class="text-2xl font-bold mb-2">{{ $greet }}, {{ $user->name }} {{ $greetIcon }}</h3>
    <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-green-50">
      <span class="font-medium">{{ $user->roleLabel() }}</span>
      <span class="hidden sm:inline">•</span>
      <span>{{ now()->format('l, j F Y') }}</span>
      @if($alertCount > 0)
        <span class="hidden sm:inline">•</span>
        <a href="#attention" class="underline hover:text-white focus:outline-none focus:ring-2 focus:ring-white focus:ring-offset-2 focus:ring-offset-[#0A5C3E] rounded">
          {{ $alertCount }} {{ str('item')->plural($alertCount) }} need attention
        </a>
      @endif
    </div>
  </div>

  {{-- Urgent Banner --}}
  @if(($urgent ?? 0) > 0 || ($missing ?? collect())->isNotEmpty() || ($overdue ?? collect())->isNotEmpty())
    <div role="alert" class="bg-red-50 border-l-4 border-red-500 rounded-r-lg p-4 flex items-start gap-3">
      <svg class="w-6 h-6 text-red-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
      </svg>
      <div class="flex-1">
        <h4 class="font-bold text-red-900 mb-1">Urgent Action Required</h4>
        <p class="text-sm text-red-800">
          @if(($urgent ?? 0) > 0){{ $urgent }} urgent work {{ str('order')->plural($urgent) }}@endif
          @if(($missing ?? collect())->isNotEmpty()){{ ($urgent ?? 0) > 0 ? ', ' : '' }}{{ ($missing ?? collect())->count() }} missing {{ str('asset')->plural(($missing ?? collect())->count()) }}@endif
          @if(($overdue ?? collect())->isNotEmpty()){{ (($urgent ?? 0) > 0 || ($missing ?? collect())->isNotEmpty()) ? ', ' : '' }}{{ ($overdue ?? collect())->count() }} overdue {{ str('assignment')->plural(($overdue ?? collect())->count()) }}@endif
        </p>
      </div>
    </div>
  @endif

  {{-- Key Metrics --}}
  {{-- Key Metrics --}}
  <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 xl:grid-cols-6 gap-4">
    @php 
      $metrics = $employee
        ? [
            ['label' => 'Items Assigned', 'value' => $total, 'icon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2', 'color' => 'blue', 'href' => null],
            ['label' => 'Pending Sign-offs', 'value' => $unsigned->count(), 'icon' => 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z', 'color' => 'amber', 'href' => null, 'alert' => $unsigned->count() > 0],
          ]
        : array_filter([
            ['label' => 'Total Assets', 'value' => $total, 'icon' => 'M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10', 'color' => 'green', 'href' => route('assets.index')],
            ['label' => 'In Stock', 'value' => $byStatus[\App\Enums\AssetStatus::InStock->value] ?? 0, 'icon' => 'M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4', 'color' => 'blue', 'href' => route('assets.index', ['status' => \App\Enums\AssetStatus::InStock->value])],
            ['label' => 'Deployed', 'value' => $byStatus[\App\Enums\AssetStatus::Deployed->value] ?? 0, 'icon' => 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z', 'color' => 'emerald', 'href' => route('assets.index', ['status' => \App\Enums\AssetStatus::Deployed->value])],
            ['label' => 'In Maintenance', 'value' => $byStatus[\App\Enums\AssetStatus::InMaintenance->value] ?? 0, 'icon' => 'M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z M15 12a3 3 0 11-6 0 3 3 0 016 0z', 'color' => 'orange', 'href' => route('assets.index', ['status' => \App\Enums\AssetStatus::InMaintenance->value])],
            ($byStatus[\App\Enums\AssetStatus::Missing->value] ?? 0) > 0 ? ['label' => 'Missing', 'value' => $byStatus[\App\Enums\AssetStatus::Missing->value], 'icon' => 'M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z', 'color' => 'red', 'href' => route('assets.index', ['status' => \App\Enums\AssetStatus::Missing->value]), 'alert' => true] : null,
            $canApprove && $pending > 0 ? ['label' => 'Pending Approvals', 'value' => $pending, 'icon' => 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z', 'color' => 'purple', 'href' => route('approvals.index'), 'alert' => true] : null,
          ]);
    @endphp

    @foreach($metrics as $metric)
      @php
        $colors = [
          'green' => ['bg' => 'bg-green-50', 'text' => 'text-green-700', 'icon' => 'text-green-600'],
          'blue' => ['bg' => 'bg-blue-50', 'text' => 'text-blue-700', 'icon' => 'text-blue-600'],
          'amber' => ['bg' => 'bg-amber-50', 'text' => 'text-amber-700', 'icon' => 'text-amber-600'],
          'emerald' => ['bg' => 'bg-emerald-50', 'text' => 'text-emerald-700', 'icon' => 'text-emerald-600'],
          'orange' => ['bg' => 'bg-orange-50', 'text' => 'text-orange-700', 'icon' => 'text-orange-600'],
          'red' => ['bg' => 'bg-red-50', 'text' => 'text-red-700', 'icon' => 'text-red-600'],
          'purple' => ['bg' => 'bg-purple-50', 'text' => 'text-purple-700', 'icon' => 'text-purple-600'],
        ];
        $scheme = $colors[$metric['color']] ?? $colors['green'];
        $isAlert = $metric['alert'] ?? false;
        if ($isAlert && in_array($metric['color'], ['red', 'amber'])) {
          $scheme['text'] = $metric['color'] === 'red' ? 'text-red-700' : 'text-amber-700';
          $scheme['icon'] = $metric['color'] === 'red' ? 'text-red-600' : 'text-amber-600';
        }
      @endphp
      
      @if($metric['href'])
        <a href="{{ $metric['href'] }}" class="bg-white border border-slate-200 rounded-lg p-4 shadow-sm hover:shadow-md transition-all duration-200 group focus:outline-none focus:ring-2 focus:ring-[#1D4533] focus:ring-offset-2">
      @else
        <div class="bg-white border border-slate-200 rounded-lg p-4 shadow-sm">
      @endif
          <div class="flex items-start justify-between mb-3">
            <p class="text-sm font-medium text-slate-600">{{ $metric['label'] }}</p>
            <div class="{{ $scheme['bg'] }} {{ $scheme['icon'] }} p-2 rounded-full">
              <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $metric['icon'] }}"/></svg>
            </div>
          </div>
          <p class="text-2xl font-bold {{ $isAlert ? $scheme['text'] : 'text-slate-900' }} tabular-nums">
            {{ is_numeric($metric['value']) ? number_format($metric['value']) : $metric['value'] }}
          </p>
      @if($metric['href'])</a>@else</div>@endif
    @endforeach
  </div>

  {{-- Asset Status Bar (for non-employees) --}}
  @if(!$employee && $total > 0)
    <section class="bg-white border border-slate-200 rounded-lg p-6 shadow-sm" aria-labelledby="asset-distribution-heading">
      <h3 id="asset-distribution-heading" class="text-base font-bold text-slate-900 mb-4">Where your assets are</h3>
      
      @php
        $inStock = $byStatus[\App\Enums\AssetStatus::InStock->value] ?? 0;
        $deployed = $byStatus[\App\Enums\AssetStatus::Deployed->value] ?? 0;
        $inMaint = $byStatus[\App\Enums\AssetStatus::InMaintenance->value] ?? 0;
        $missing = $byStatus[\App\Enums\AssetStatus::Missing->value] ?? 0;
        
        $pctStock = $total > 0 ? round(($inStock / $total) * 100, 1) : 0;
        $pctDeployed = $total > 0 ? round(($deployed / $total) * 100, 1) : 0;
        $pctMaint = $total > 0 ? round(($inMaint / $total) * 100, 1) : 0;
        $pctMissing = $total > 0 ? round(($missing / $total) * 100, 1) : 0;
      @endphp
      
      <div 
        role="img" 
        aria-label="Asset distribution: {{ $inStock }} in stock ({{ $pctStock }}%), {{ $deployed }} deployed ({{ $pctDeployed }}%), {{ $inMaint }} in maintenance ({{ $pctMaint }}%), {{ $missing }} missing ({{ $pctMissing }}%)"
        class="flex h-3 rounded-full overflow-hidden mb-4 bg-slate-100"
      >
        @if($inStock > 0)<div class="bg-blue-500" style="width: {{ $pctStock }}%"></div>@endif
        @if($deployed > 0)<div class="bg-green-500" style="width: {{ $pctDeployed }}%"></div>@endif
        @if($inMaint > 0)<div class="bg-orange-500" style="width: {{ $pctMaint }}%"></div>@endif
        @if($missing > 0)<div class="bg-red-500" style="width: {{ $pctMissing }}%"></div>@endif
      </div>
      
      <div class="grid grid-cols-2 md:grid-cols-4 gap-3 text-sm">
        <div class="flex items-center gap-2">
          <span class="w-3 h-3 bg-blue-500 rounded-full flex-shrink-0"></span>
          <span class="text-slate-600">In stock:</span>
          <span class="font-semibold text-slate-900 tabular-nums">{{ number_format($inStock) }}</span>
        </div>
        <div class="flex items-center gap-2">
          <span class="w-3 h-3 bg-green-500 rounded-full flex-shrink-0"></span>
          <span class="text-slate-600">Deployed:</span>
          <span class="font-semibold text-slate-900 tabular-nums">{{ number_format($deployed) }}</span>
        </div>
        <div class="flex items-center gap-2">
          <span class="w-3 h-3 bg-orange-500 rounded-full flex-shrink-0"></span>
          <span class="text-slate-600">In maintenance:</span>
          <span class="font-semibold text-slate-900 tabular-nums">{{ number_format($inMaint) }}</span>
        </div>
        <div class="flex items-center gap-2">
          <span class="w-3 h-3 bg-red-500 rounded-full flex-shrink-0"></span>
          <span class="text-slate-600">Missing:</span>
          <span class="font-semibold text-slate-900 tabular-nums">{{ number_format($missing) }}</span>
        </div>
      </div>
    </section>
  @endif

  {{-- Financial Overview (if applicable) --}}
  @if(!$employee && ($value !== null || $nbv !== null))
  <div class="grid md:grid-cols-2 gap-4">
    @if($value !== null)
      <div class="bg-white border border-slate-200 rounded-xl p-6 shadow-sm">
        <div class="flex items-center gap-3 mb-4">
          <div class="bg-green-50 text-green-600 p-3 rounded-lg">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
          </div>
          <div>
            <p class="text-sm font-medium text-slate-600">Total Asset Value</p>
            <p class="text-2xl font-bold text-slate-900">USD {{ number_format($value, 2) }}</p>
          </div>
        </div>
      </div>
    @endif
    @if($nbv !== null)
      <a href="{{ route('reports.valuation') }}" class="bg-white border border-slate-200 rounded-xl p-6 shadow-sm hover:shadow-md transition-shadow group">
        <div class="flex items-center gap-3 mb-4">
          <div class="bg-blue-50 text-blue-600 p-3 rounded-lg">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
          </div>
          <div class="flex-1">
            <p class="text-sm font-medium text-slate-600">Net Book Value</p>
            <p class="text-2xl font-bold text-slate-900">USD {{ number_format($nbv, 2) }}</p>
          </div>
          <svg class="w-5 h-5 text-blue-600 group-hover:translate-x-1 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
        </div>
      </a>
    @endif
  </div>
  @endif

  {{-- Charts Section --}}
  @if(isset($charts) && is_array($charts) && count($charts) > 0)
  <div>
    <h3 class="text-lg font-bold text-slate-900 mb-4">Analytics Overview</h3>
    <div class="grid md:grid-cols-2 xl:grid-cols-3 gap-4">
      @foreach($charts as $c)
        <x-chart.card :title="$c['title']" :sub="$c['sub'] ?? null" :wide="$c['wide'] ?? false">
          <x-dynamic-component :component="'chart.'.$c['component']" :data="$c['data']" :money="$c['money'] ?? false" :center="$c['center'] ?? null" />
        </x-chart.card>
      @endforeach
    </div>
  </div>
  @endif

  <div class="grid lg:grid-cols-3 gap-4">
    
    {{-- Needs Attention --}}
    <section class="lg:col-span-2 bg-white border border-slate-200 rounded-lg shadow-sm overflow-hidden" aria-labelledby="attention-heading">
      <div class="bg-gradient-to-r from-slate-50 to-slate-100 px-6 py-4 border-b border-slate-200">
        <h4 id="attention-heading" class="font-bold text-slate-900">Needs Attention</h4>
      </div>
      <div class="p-6" id="attention">
        @php
          // Build alerts and categorize them
          $urgentAlerts = collect();
          $actionAlerts = collect();
          $upcomingAlerts = collect();
          
          // Urgent items (red)
          foreach(($missing ?? collect()) as $a) {
            $urgentAlerts->push([
              'title' => $a->name.' is marked missing',
              'detail' => 'Asset tag: '.$a->asset_tag,
              'href' => route('assets.show', $a),
            ]);
          }
          foreach(($overdue ?? collect()) as $o) {
            $urgentAlerts->push([
              'title' => $o->asset->name.' is overdue',
              'detail' => 'By '.$o->due_at->diffForHumans(null, true).' · Held by '.($o->assignee?->name ?? 'unknown'),
              'href' => route('assets.show', $o->asset),
            ]);
          }
          foreach(($lowStock ?? collect()) as $a) {
            $urgentAlerts->push([
              'title' => $a->name.' low stock alert',
              'detail' => $a->quantity.' left (reorder at '.$a->min_quantity.')',
              'href' => route('assets.show', $a),
            ]);
          }
          if($urgent) {
            $urgentAlerts->push([
              'title' => $urgent.' urgent work '.str('order')->plural($urgent),
              'detail' => 'Requires immediate attention',
              'href' => route('work-orders.index'),
            ]);
          }
          
          // Needs your action (amber)
          if($requestsAction) {
            $actionAlerts->push([
              'title' => $requestsAction.' resource '.str('request')->plural($requestsAction).' need action',
              'detail' => 'Awaiting your review or approval',
              'href' => route('requests.index', ['tab' => 'action']),
            ]);
          }
          if($pending) {
            $actionAlerts->push([
              'title' => $pending.' '.str('request')->plural($pending).' waiting approval',
              'detail' => 'Pending your decision',
              'href' => route('approvals.index'),
            ]);
          }
          foreach(($unsigned ?? collect()) as $as) {
            $actionAlerts->push([
              'title' => ($employee ? 'Confirm receipt: ' : 'Handover not signed: ').$as->asset->name,
              'detail' => 'Signature required',
              'href' => route('assets.show', $as->asset),
            ]);
          }
          foreach(($wipes ?? collect()) as $w) {
            $actionAlerts->push([
              'title' => $w->asset->name.' data-wipe checklist pending',
              'detail' => 'Security procedure incomplete',
              'href' => route('assets.show', $w->asset),
            ]);
          }
          if($signoffs ?? 0) {
            $actionAlerts->push([
              'title' => $signoffs.' room '.str('audit')->plural($signoffs).' need sign-off',
              'detail' => 'Awaiting your approval',
              'href' => route('audits.index'),
            ]);
          }
          if(($ticketCount ?? 0) && !($urgent ?? 0)) {
            $actionAlerts->push([
              'title' => $ticketCount.' open work '.str('order')->plural($ticketCount),
              'detail' => 'Maintenance or repairs in progress',
              'href' => route('work-orders.index'),
            ]);
          }
          if($myOpenRequests ?? 0) {
            $actionAlerts->push([
              'title' => 'You have '.$myOpenRequests.' open '.str('request')->plural($myOpenRequests),
              'detail' => 'Check status of your requests',
              'href' => route('requests.index', ['tab' => 'mine']),
            ]);
          }
          
          // Coming up (blue)
          foreach(($expiring ?? collect()) as $a) {
            $upcomingAlerts->push([
              'title' => $a->name.' warranty expiring',
              'detail' => 'Expires '.$a->warranty_expiry->diffForHumans(),
              'href' => route('assets.show', $a),
            ]);
          }
          foreach(($fleet ?? collect()) as [$a, $msg]) {
            $upcomingAlerts->push([
              'title' => $a->name.' vehicle alert',
              'detail' => $msg,
              'href' => route('assets.show', $a),
            ]);
          }
          foreach(($licences ?? collect()) as $l) {
            $upcomingAlerts->push([
              'title' => $l->name.' licence '.($l->expires_on->isPast() ? 'expired' : 'expiring'),
              'detail' => ($l->expires_on->isPast() ? 'Expired ' : 'Expires ').$l->expires_on->diffForHumans(),
              'href' => route('licenses.show', $l),
            ]);
          }
          foreach(($plansDue ?? collect()) as $p) {
            $upcomingAlerts->push([
              'title' => $p->asset->name.' '.ucfirst(strtolower($p->title)),
              'detail' => $p->dueText(),
              'href' => route('assets.show', $p->asset),
            ]);
          }
          
          $allAlerts = collect([
            ['group' => 'Urgent', 'color' => 'red', 'items' => $urgentAlerts],
            ['group' => 'Needs your action', 'color' => 'amber', 'items' => $actionAlerts],
            ['group' => 'Coming up', 'color' => 'blue', 'items' => $upcomingAlerts],
          ])->filter(fn($g) => $g['items']->isNotEmpty());
          
          $totalAlerts = $urgentAlerts->count() + $actionAlerts->count() + $upcomingAlerts->count();
        @endphp
        
        @if($totalAlerts === 0)
          <div class="text-center py-8">
            <div class="inline-flex items-center justify-center w-16 h-16 bg-green-50 rounded-full mb-3">
              <svg class="w-8 h-8 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <p class="text-slate-600 font-medium">All good! Nothing needs attention right now.</p>
          </div>
        @else
          <div class="space-y-5">
            @foreach($allAlerts as $group)
              @php
                $colorSchemes = [
                  'red' => ['bg' => 'bg-red-100', 'text' => 'text-red-800', 'dot' => 'bg-red-500', 'border' => 'border-red-200'],
                  'amber' => ['bg' => 'bg-amber-100', 'text' => 'text-amber-800', 'dot' => 'bg-amber-500', 'border' => 'border-amber-200'],
                  'blue' => ['bg' => 'bg-blue-100', 'text' => 'text-blue-800', 'dot' => 'bg-blue-500', 'border' => 'border-blue-200'],
                ];
                $scheme = $colorSchemes[$group['color']];
                $visibleCount = 5;
                $visible = $group['items']->take($visibleCount);
                $hidden = $group['items']->slice($visibleCount);
              @endphp
              
              <div>
                <div class="flex items-center gap-2 mb-3">
                  <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold {{ $scheme['bg'] }} {{ $scheme['text'] }}">
                    {{ $group['group'] }}
                    <span class="tabular-nums">{{ $group['items']->count() }}</span>
                  </span>
                </div>
                
                <div class="space-y-1">
                  @foreach($visible as $alert)
                    <a 
                      href="{{ $alert['href'] }}" 
                      class="flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-slate-50 transition-colors group focus:outline-none focus:ring-2 focus:ring-[#1D4533] focus:ring-offset-2"
                    >
                      <span class="w-2 h-2 {{ $scheme['dot'] }} rounded-full flex-shrink-0"></span>
                      <div class="flex-1 min-w-0">
                        <p class="text-sm font-semibold text-slate-900 truncate">{{ $alert['title'] }}</p>
                        <p class="text-xs text-slate-600 truncate">{{ $alert['detail'] }}</p>
                      </div>
                      <svg class="w-4 h-4 text-slate-400 group-hover:text-slate-600 group-hover:translate-x-0.5 transition-all flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                      </svg>
                    </a>
                  @endforeach
                  
                  @if($hidden->isNotEmpty())
                    <details class="group/details">
                      <summary class="flex items-center gap-2 px-3 py-2 text-sm font-medium text-slate-600 hover:text-slate-900 cursor-pointer list-none focus:outline-none focus:ring-2 focus:ring-[#1D4533] focus:ring-offset-2 rounded-lg">
                        <svg class="w-4 h-4 transition-transform group-open/details:rotate-90" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                        </svg>
                        Show {{ $hidden->count() }} more
                      </summary>
                      <div class="mt-1 space-y-1">
                        @foreach($hidden as $alert)
                          <a 
                            href="{{ $alert['href'] }}" 
                            class="flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-slate-50 transition-colors group focus:outline-none focus:ring-2 focus:ring-[#1D4533] focus:ring-offset-2"
                          >
                            <span class="w-2 h-2 {{ $scheme['dot'] }} rounded-full flex-shrink-0"></span>
                            <div class="flex-1 min-w-0">
                              <p class="text-sm font-semibold text-slate-900 truncate">{{ $alert['title'] }}</p>
                              <p class="text-xs text-slate-600 truncate">{{ $alert['detail'] }}</p>
                            </div>
                            <svg class="w-4 h-4 text-slate-400 group-hover:text-slate-600 group-hover:translate-x-0.5 transition-all flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                            </svg>
                          </a>
                        @endforeach
                      </div>
                    </details>
                  @endif
                </div>
              </div>
            @endforeach
          </div>
        @endif
      </div>
    </section>

    {{-- Right Column --}}
    <div class="space-y-4">
      
      @if($employee)
        {{-- My Items --}}
        <section class="bg-white border border-slate-200 rounded-lg shadow-sm overflow-hidden" aria-labelledby="my-items-heading">
          <div class="bg-gradient-to-r from-slate-50 to-slate-100 px-6 py-4 border-b border-slate-200">
            <h4 id="my-items-heading" class="font-bold text-slate-900">My Items</h4>
          </div>
          <div class="p-6">
            @forelse($mine as $a)
              <div class="flex items-center gap-3 py-2 border-b last:border-0">
                <div class="w-10 h-10 bg-slate-100 rounded-lg flex items-center justify-center flex-shrink-0">
                  <svg class="w-5 h-5 text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                </div>
                <div class="flex-1 min-w-0">
                  <a href="{{ route('assets.show',$a) }}" class="font-medium text-[#1D4533] hover:text-[#163626] hover:underline block truncate focus:outline-none focus:ring-2 focus:ring-[#1D4533] focus:ring-offset-2 rounded">{{ $a->name }}</a>
                  <span class="text-xs text-slate-500 font-mono">{{ $a->asset_tag }}</span>
                </div>
              </div>
            @empty
              <div class="text-center py-8">
                <div class="inline-flex items-center justify-center w-12 h-12 bg-slate-100 rounded-full mb-3">
                  <svg class="w-6 h-6 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"/>
                  </svg>
                </div>
                <p class="text-sm text-slate-600 mb-3">Nothing is assigned to you yet</p>
                <a 
                  href="{{ route('requests.create') }}" 
                  class="inline-flex items-center gap-2 text-sm font-medium text-[#1D4533] hover:text-[#163626] focus:outline-none focus:ring-2 focus:ring-[#1D4533] focus:ring-offset-2 rounded"
                >
                  <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                  </svg>
                  Request a resource
                </a>
              </div>
            @endforelse
          </div>
        </section>
      @endif

      @if($canAudit)
        {{-- Recent Activity --}}
        <section class="bg-white border border-slate-200 rounded-lg shadow-sm overflow-hidden" aria-labelledby="recent-activity-heading">
          <div class="bg-gradient-to-r from-slate-50 to-slate-100 px-6 py-4 border-b border-slate-200">
            <h4 id="recent-activity-heading" class="font-bold text-slate-900">Recent Activity</h4>
          </div>
          <div class="p-6">
            @forelse($recent as $l)
              <div class="flex gap-3 py-2 text-sm border-b last:border-0">
                <div class="text-slate-500 text-xs whitespace-nowrap pt-0.5 tabular-nums">{{ $l->created_at->format('d M H:i') }}</div>
                <div class="flex-1 min-w-0">
                  <span class="text-slate-700 font-medium">{{ $l->user?->name ?? 'system' }}</span> · 
                  <span class="text-slate-600">{{ $l->event }}</span> · 
                  <span class="font-mono text-xs text-slate-500">{{ class_basename($l->auditable_type) }} #{{ $l->auditable_id }}</span>
                </div>
              </div>
            @empty
              <p class="text-sm text-slate-500 text-center py-4">No activity yet</p>
            @endforelse
          </div>
        </section>
      @endif
      
    </div>
  </div>

</div>
</x-app-layout>
