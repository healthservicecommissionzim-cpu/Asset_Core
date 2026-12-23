<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>{{ config('app.name', 'Health Service Commission') }}</title>
  <link rel="preconnect" href="https://fonts.bunny.net">
  <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />
  @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased bg-gray-100" x-data="{ open: false }">
<div class="min-h-screen md:flex">

  {{-- mobile backdrop --}}
  <div x-show="open" x-cloak @click="open = false" class="fixed inset-0 bg-black/40 z-30 md:hidden"></div>

  {{-- SIDEBAR: all navigation lives here, for every role --}}
  <aside :class="open ? 'translate-x-0' : '-translate-x-full'"
         class="fixed md:sticky top-0 z-40 h-screen w-64 shrink-0 bg-white border-r flex flex-col p-3 overflow-y-auto transition-transform md:translate-x-0"
         aria-label="Main navigation">
    <a href="{{ route('dashboard') }}" class="flex items-center gap-3 px-2 pb-4 mb-2 border-b">
      <x-application-logo class="h-10 w-10 rounded-full bg-white object-contain" />
      <span class="font-bold leading-tight text-sm">Health Service Commission<small class="block font-normal text-gray-500 text-xs">Asset Management</small></span>
    </a>

    <nav class="flex-1 space-y-1">
      <x-side-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">Dashboard</x-side-link>
      <x-side-link :href="route('assets.index')" :active="request()->routeIs('assets.*') || request()->routeIs('scan.lookup')">
        {{ auth()->user()->hasAnyRole(['employee']) && ! auth()->user()->can('assets.create') ? 'My items' : 'Asset registry' }}</x-side-link>
      <x-side-link :href="route('requests.index')" :active="request()->routeIs('requests.*')">Resource requests</x-side-link>
      <x-side-link :href="route('scan.index')" :active="request()->routeIs('scan.index')">Scan</x-side-link>
      <x-side-link :href="route('approvals.index')" :active="request()->routeIs('approvals.*')">Approvals</x-side-link>
      <x-side-link :href="route('work-orders.index')" :active="request()->routeIs('work-orders.*')">Maintenance</x-side-link>
      @can('assets.checkout')<x-side-link :href="route('overdue.index')" :active="request()->routeIs('overdue.*')">Overdue returns</x-side-link>@endcan
      @can('audits.view')<x-side-link :href="route('audits.index')" :active="request()->routeIs('audits.*')">Room audits</x-side-link>@endcan
      @can('licenses.view')<x-side-link :href="route('licenses.index')" :active="request()->routeIs('licenses.*')">Software licences</x-side-link>@endcan
      @can('assets.import')<x-side-link :href="route('imports.index')" :active="request()->routeIs('imports.*')">Import assets</x-side-link>@endcan
      @can('reports.view')<x-side-link :href="route('reports.valuation')" :active="request()->routeIs('reports.*')">Reports</x-side-link>@endcan
      @can('audit.view')<x-side-link :href="route('audit.index')" :active="request()->routeIs('audit.*')">Audit trail</x-side-link>@endcan

      @role('super-admin')
        <div class="px-3 pt-4 pb-1 text-xs uppercase tracking-wide text-gray-500">Administration</div>
        {{-- Links appear automatically once the Super Admin screens are built --}}
        @foreach ([
          ['admin.users.index', 'Users and roles'], ['admin.permissions.index', 'Permissions'],
          ['admin.settings.index', 'System settings'], ['admin.security.index', 'Security'], ['admin.data.index', 'Data and backups'],
        ] as [$r, $label])
          @if (Route::has($r))<x-side-link :href="route($r)" :active="request()->routeIs($r)">{{ $label }}</x-side-link>@endif
        @endforeach
      @endrole
    </nav>

  </aside>

  <div class="flex-1 min-w-0">
    {{-- TOP BAR: page title on the left, profile menu on the right --}}
    <div class="sticky top-0 z-20 flex items-center gap-3 bg-white border-b px-4 sm:px-6 py-6">
      <button @click="open = true" aria-label="Open menu" class="md:hidden p-2 border rounded">☰</button>
      <div class="flex-1 min-w-0">
        @isset($header)
          {{ $header }}
        @else
          @php $hr = now()->hour; $greet = $hr < 12 ? 'Good morning' : ($hr < 18 ? 'Good afternoon' : 'Good evening'); @endphp
          <div>
            <h2 class="font-semibold text-xl">{{ $greet }}, {{ auth()->user()->name }}</h2>
            <p class="text-gray-500 text-sm">{{ auth()->user()->roleLabel() }} · {{ now()->toFormattedDateString() }}</p>
          </div>
        @endisset
      </div>
      @php $unread = auth()->user()->unreadNotifications; @endphp
      <x-dropdown align="right" width="w-80">
        <x-slot name="trigger">
          <button class="relative p-2 rounded-full hover:bg-gray-100" aria-label="Notifications ({{ $unread->count() }} unread)">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 8a6 6 0 1112 0c0 7 3 8 3 8H3s3-1 3-8zM10.3 20a2 2 0 003.4 0"/></svg>
            @if($unread->count())<span class="absolute -top-0.5 -right-0.5 min-w-5 h-5 px-1 rounded-full bg-red-600 text-white text-xs grid place-items-center">{{ $unread->count() > 9 ? '9+' : $unread->count() }}</span>@endif
          </button>
        </x-slot>
        <x-slot name="content">
          <div class="max-h-96 overflow-y-auto divide-y">
            @forelse($unread->take(6) as $n)
              <form method="POST" action="{{ route('notifications.read', $n->id) }}">@csrf
                <button class="w-full text-left px-4 py-2 text-sm hover:bg-gray-50"><span class="block font-medium">{{ $n->data['title'] }}</span><span class="block text-gray-500 text-xs">{{ $n->created_at->diffForHumans() }}</span></button></form>
            @empty<div class="px-4 py-3 text-sm text-gray-500">You are all caught up.</div>@endforelse
          </div>
          <div class="border-t px-4 py-2 text-sm flex justify-between"><a class="text-green-800 underline" href="{{ route('notifications.index') }}">View all</a><a class="text-green-800 underline" href="{{ route('notification-settings.edit') }}">Settings</a></div>
        </x-slot>
      </x-dropdown>
      <x-dropdown align="right" width="48">
        <x-slot name="trigger">
          <button class="flex items-center gap-2 border rounded-full pl-1 pr-3 py-1 text-sm hover:bg-gray-50">
            <span class="h-7 w-7 rounded-full bg-green-800 text-white grid place-items-center text-xs font-bold">{{ collect(explode(' ', auth()->user()->name))->map(fn ($w) => mb_substr($w, 0, 1))->take(2)->join('') }}</span>
            <span class="hidden sm:block">{{ auth()->user()->name }}</span>
            <svg class="h-4 w-4 fill-current" viewBox="0 0 20 20"><path d="M5.3 7.3a1 1 0 011.4 0L10 10.6l3.3-3.3a1 1 0 111.4 1.4l-4 4a1 1 0 01-1.4 0l-4-4a1 1 0 010-1.4z"/></svg>
          </button>
        </x-slot>
        <x-slot name="content">
          <div class="px-4 py-2 text-xs text-gray-500 border-b">{{ auth()->user()->email }}<br>{{ auth()->user()->roleLabel() }}</div>
          <x-dropdown-link :href="route('notification-settings.edit')">Notification settings</x-dropdown-link>
          <x-dropdown-link :href="route('profile.edit')">Profile</x-dropdown-link>
          <form method="POST" action="{{ route('logout') }}">@csrf
            <x-dropdown-link :href="route('logout')" onclick="event.preventDefault(); this.closest('form').submit();">Sign out</x-dropdown-link>
          </form>
        </x-slot>
      </x-dropdown>
    </div>
    <main>{{ $slot }}</main>
  </div>
</div>

{{-- Welcome Modal - Shows on first page load after login --}}
@if(session('just_logged_in'))
  @php 
    $hr = now()->hour; 
    $greet = $hr < 12 ? 'Good morning' : ($hr < 18 ? 'Good afternoon' : 'Good evening');
    $emoji = $hr < 12 ? '☀️' : ($hr < 18 ? '🌤️' : '🌙');
  @endphp
  <div id="welcomeModal" class="fixed inset-0 bg-gradient-to-br from-green-900/95 to-green-800/95 backdrop-blur-sm z-50 flex items-center justify-center p-4" 
       x-data="{ show: true, progress: 100 }" 
       x-show="show" 
       style="display: none;" 
       x-init="
         setTimeout(() => show = true, 100);
         let start = Date.now();
         let duration = 3000;
         let interval = setInterval(() => {
           let elapsed = Date.now() - start;
           progress = Math.max(0, 100 - (elapsed / duration * 100));
           if (elapsed >= duration) {
             clearInterval(interval);
             show = false;
           }
         }, 50);
       ">
    <div @click.away="show = false" 
         x-show="show" 
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="opacity-0 scale-90"
         x-transition:enter-end="opacity-100 scale-100"
         x-transition:leave="transition ease-in duration-200"
         x-transition:leave-start="opacity-100 scale-100"
         x-transition:leave-end="opacity-0 scale-90"
         class="bg-white rounded-2xl shadow-2xl max-w-lg w-full overflow-hidden">
      
      {{-- Header with gradient --}}
      <div class="bg-gradient-to-r from-green-800 to-green-600 px-8 py-10 text-center relative overflow-hidden">
        <div class="absolute inset-0 opacity-10">
          <div class="absolute top-0 left-0 w-32 h-32 bg-white rounded-full -translate-x-16 -translate-y-16"></div>
          <div class="absolute bottom-0 right-0 w-40 h-40 bg-white rounded-full translate-x-20 translate-y-20"></div>
        </div>
        <div class="relative">
          <div class="text-7xl mb-4 animate-bounce" style="animation-duration: 2s;">{{ $emoji }}</div>
          <h2 class="text-4xl font-bold text-white mb-2">{{ $greet }}!</h2>
          <div class="h-1 w-20 bg-white/50 mx-auto rounded-full"></div>
        </div>
      </div>

      {{-- Body --}}
      <div class="px-8 py-8 text-center">
        <p class="text-2xl font-semibold text-gray-900 mb-1">{{ auth()->user()->name }}</p>
        <p class="text-sm text-green-700 font-medium mb-6">{{ auth()->user()->roleLabel() }}</p>
        
        <div class="bg-gradient-to-r from-green-50 to-emerald-50 rounded-xl px-6 py-5 mb-6">
          <p class="text-gray-700 text-base font-medium mb-2">Welcome to HSC AssetCore</p>
          <p class="text-gray-500 text-sm">{{ now()->format('l, F j, Y') }}</p>
          <p class="text-gray-400 text-xs mt-1">{{ now()->format('g:i A') }}</p>
        </div>

        {{-- Progress bar --}}
        <div class="bg-gray-200 h-1 rounded-full overflow-hidden mb-4">
          <div class="bg-gradient-to-r from-green-600 to-green-400 h-full transition-all duration-50 ease-linear" 
               :style="'width: ' + progress + '%'"></div>
        </div>

        <button @click="show = false" 
                class="px-8 py-3 bg-gradient-to-r from-green-700 to-green-600 text-white rounded-lg hover:from-green-800 hover:to-green-700 transition-all duration-200 shadow-lg hover:shadow-xl transform hover:-translate-y-0.5 font-medium">
          Continue to Dashboard
        </button>
        <p class="text-xs text-gray-400 mt-3">Closing automatically in 3 seconds...</p>
      </div>
    </div>
  </div>
@endif
</body>
</html>
