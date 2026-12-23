<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>Forgot Password · HSC AssetCore</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<script src="https://cdn.tailwindcss.com/3.4.17"></script>
<script>tailwind.config={theme:{extend:{fontFamily:{sans:['Inter','ui-sans-serif','system-ui','sans-serif']}}}}</script>
<script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.1/dist/cdn.min.js"></script>
<style>[x-cloak]{display:none!important}</style>
</head>
<body class="font-sans text-slate-900 antialiased bg-slate-50">
<div class="min-h-screen flex flex-col items-center justify-center px-6 py-12">
  <div class="w-full max-w-md">
    <div x-data="{ loading: false }">
      <!-- Card -->
      <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-8 relative">
        <!-- Logo in top right corner -->
        <div class="absolute top-6 right-6">
          @if(file_exists(public_path('images/hsc-logo.png')))
            <img src="{{ asset('images/hsc-logo.png') }}" class="h-12 w-12 object-contain opacity-80" alt="HSC Logo">
          @else
            <svg viewBox="0 0 64 64" class="h-12 w-12 opacity-80" fill="none">
              <circle cx="32" cy="32" r="29" stroke="#0A5C3E" stroke-width="2.5"/>
              <path d="M26 12h12v14h14v12H38v14H26V38H12V26h14z" fill="#10A368"/>
            </svg>
          @endif
        </div>
        
        <h1 class="text-xl font-bold text-slate-900 mb-2 pt-8">Reset Password</h1>
        <p class="text-sm text-slate-600 mb-6">Enter your email address and we'll send you a password reset link</p>

        @if (session('status'))
      <div x-show="true" x-transition role="alert" class="mb-5 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">
        {{ session('status') }}
      </div>
    @endif

    @if ($errors->any())
      <div x-show="true" x-transition role="alert" class="mb-5 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
        <strong class="font-semibold">Error.</strong> Please check the email address.
      </div>
    @endif

    <form method="POST" action="{{ route('password.email') }}" class="space-y-4" @submit="loading = true">
      @csrf

      <div>
        <input id="email" 
               name="email" 
               type="email" 
               value="{{ old('email') }}"
               required
               autofocus
               autocomplete="username" 
               placeholder="Email Address"
               class="w-full h-11 rounded-lg border border-slate-300 @error('email') border-red-400 @enderror bg-white px-4 text-sm placeholder:text-slate-400 outline-none transition-all focus:border-[#0E7C54] focus:ring-2 focus:ring-[#0E7C54]/20">
        @error('email')
          <p class="mt-2 text-sm text-red-700">{{ $message }}</p>
        @enderror
      </div>

      <button type="submit" 
              :disabled="loading"
              class="w-full h-12 flex items-center justify-center gap-2 rounded-lg bg-[#0E7C54] px-6 text-sm font-semibold text-white shadow-sm transition-all hover:bg-[#0A5C3E] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0E7C54] focus-visible:ring-offset-2 disabled:opacity-70 disabled:cursor-not-allowed">
        <svg x-cloak 
             x-show="loading" 
             class="h-5 w-5 animate-spin" 
             viewBox="0 0 24 24" 
             fill="none">
          <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-opacity=".3" stroke-width="3"/>
          <path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round"/>
        </svg>
        <span x-text="loading ? 'Sending Link…' : 'Email Password Reset Link'">Email Password Reset Link</span>
      </button>
      </div>

      <!-- Footer -->
      <div class="mt-6 text-center">
        <a href="{{ route('login') }}" class="text-sm font-semibold text-[#0A5C3E] hover:text-[#0E7C54] transition-colors">Back to Sign In</a>
      </div>
    </div>
  </div>

  <footer class="mt-8 text-center text-xs text-slate-500">
    © {{ date('Y') }} Health Service Commission
  </footer>
</div>
</body>
</html>
