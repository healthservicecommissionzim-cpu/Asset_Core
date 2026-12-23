<x-guest-layout>
  <div x-data="{ show: false, loading: false }">
    <!-- Logo with shadow -->
    <div class="flex justify-center mb-6">
      <div class="relative">
        <div class="absolute inset-0 bg-slate-200 rounded-full blur-xl opacity-40"></div>
        <div class="relative grid h-24 w-24 place-items-center rounded-full bg-white shadow-lg">
          @if(file_exists(public_path('images/hsc-logo.png')))
            <img src="{{ asset('images/hsc-logo.png') }}" class="h-20 w-20 object-contain" alt="HSC Logo">
          @else
            <svg viewBox="0 0 64 64" class="h-16 w-16" fill="none">
              <circle cx="32" cy="32" r="29" stroke="#0A5C3E" stroke-width="2.5"/>
              <path d="M26 12h12v14h14v12H38v14H26V38H12V26h14z" fill="#10A368"/>
              <path d="M14 33h9l3-6 5 12 4-9 2 3h13" stroke="#f0fff4" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
          @endif
        </div>
      </div>
    </div>

    <h2 class="text-lg font-semibold text-slate-900 text-center mb-6">Sign In</h2>
    
    @if ($errors->any())
      <div x-show="true" x-transition role="alert" class="mb-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
        <strong class="font-semibold">Invalid credentials.</strong> Check your username and password.
      </div>
    @endif

    @if (session('status'))
      <div x-show="true" x-transition role="alert" class="mb-6 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">
        {{ session('status') }}
      </div>
    @endif

    <form method="POST" action="{{ route('login') }}" class="space-y-5" @submit="loading = true">
      @csrf

      <div>
        <input id="email" 
               name="email" 
               type="email" 
               value="{{ old('email') }}"
               required
               autofocus
               autocomplete="username" 
               placeholder="Username or email"
               class="w-full h-12 rounded-xl border-2 @error('email') border-red-400 @else border-slate-200 focus:border-[#0E7C54] @enderror bg-white px-4 text-sm placeholder:text-slate-400 outline-none transition-all focus:ring-4 focus:ring-[#0E7C54]/10">
        @error('email')
          <p class="mt-2 text-sm text-red-700">{{ $message }}</p>
        @enderror
      </div>

      <div class="relative">
        <input id="password" 
               name="password"
               x-bind:type="show ? 'text' : 'password'" 
               type="password" 
               required
               autocomplete="current-password" 
               placeholder="Password"
               class="w-full h-12 rounded-xl border-2 @error('password') border-red-400 @else border-slate-200 focus:border-[#0E7C54] @enderror bg-white px-4 pr-12 text-sm placeholder:text-slate-400 outline-none transition-all focus:ring-4 focus:ring-[#0E7C54]/10">
        <button type="button" 
                @click="show = !show"
                class="absolute right-4 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 transition-colors">
          <svg x-show="!show" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
          </svg>
          <svg x-show="show" x-cloak class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/>
          </svg>
        </button>
        @error('password')
          <p class="mt-2 text-sm text-red-700">{{ $message }}</p>
        @enderror
      </div>

      <button type="submit" 
              :disabled="loading"
              class="w-full h-14 flex items-center justify-center gap-2 rounded-xl bg-[#0E7C54] px-6 text-sm font-bold uppercase tracking-wide text-white shadow-lg shadow-[#0E7C54]/25 transition-all hover:bg-[#0A5C3E] hover:shadow-xl hover:shadow-[#0E7C54]/30 hover:-translate-y-0.5 focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-[#10A368]/40 disabled:opacity-70 disabled:cursor-not-allowed disabled:hover:translate-y-0">
        <svg x-cloak 
             x-show="loading" 
             class="h-5 w-5 animate-spin" 
             viewBox="0 0 24 24" 
             fill="none">
          <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-opacity=".3" stroke-width="3"/>
          <path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round"/>
        </svg>
        <span x-text="loading ? 'Signing in…' : 'Sign In'">Sign In</span>
      </button>
    </form>

    <div class="mt-8 space-y-4">
      <!-- Forgot Password and Sign Up on the same row -->
      <div class="flex items-center justify-center gap-6 text-center">
        @if (Route::has('password.request'))
          <a href="{{ route('password.request') }}" class="text-sm font-semibold text-[#0A5C3E] hover:text-[#0E7C54] transition-colors">Forgot Password</a>
        @endif
        @if (Route::has('register'))
          <span class="text-slate-300">|</span>
          <a href="{{ route('register') }}" class="text-sm font-semibold text-[#0A5C3E] hover:text-[#0E7C54] transition-colors">Sign Up</a>
        @endif
      </div>
      
      <!-- Request a Resource link -->
      <div class="text-center">
        <a href="{{ route('public.resource-request') }}" class="text-sm font-semibold text-[#0A5C3E] hover:text-[#0E7C54] transition-colors">Request a Resource</a>
      </div>
    </div>
  </div>
</x-guest-layout>
