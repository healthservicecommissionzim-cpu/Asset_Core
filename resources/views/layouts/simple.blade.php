<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>{{ isset($title) ? $title . ' · ' : '' }}HSC · Health Service Commission AssetCore</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<script src="https://cdn.tailwindcss.com/3.4.17"></script>
<script>tailwind.config={theme:{extend:{fontFamily:{sans:['Inter','ui-sans-serif','system-ui','sans-serif']}}}}</script>
<script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.1/dist/cdn.min.js"></script>
<style>
:root{color-scheme:light}
[x-cloak]{display:none!important}
@keyframes rise{from{opacity:0;transform:translateY(14px)}to{opacity:1;transform:none}}
.rise{animation:rise .6s ease-out both}
@media(prefers-reduced-motion:reduce){.rise,.animate-spin{animation:none}}
</style>
</head>
<body class="font-sans text-slate-900 antialiased bg-slate-50">
<div class="min-h-screen flex flex-col">
  <!-- Main Content -->
  <main class="flex-1 flex items-center justify-center px-6 py-12">
    <div class="rise w-full max-w-md bg-white rounded-2xl shadow-xl p-6">
      {{ $slot }}
    </div>
  </main>

  <!-- Footer -->
  <footer class="bg-white border-t border-slate-200 py-6">
    <div class="max-w-4xl mx-auto px-6 text-center text-xs text-slate-500">
      © {{ date('Y') }} Health Service Commission · 
      <a href="{{ route('login') }}" class="underline-offset-2 hover:underline">Sign In</a>
    </div>
  </footer>
</div>
</body>
</html>
