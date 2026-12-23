<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>Register · HSC AssetCore</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<script src="https://cdn.tailwindcss.com/3.4.17"></script>
<script>tailwind.config={theme:{extend:{fontFamily:{sans:['Inter','ui-sans-serif','system-ui','sans-serif']}}}}</script>
<script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.1/dist/cdn.min.js"></script>
<style>[x-cloak]{display:none!important}</style>
</head>
<body class="font-sans text-slate-900 antialiased bg-slate-50">
<div class="min-h-screen flex flex-col items-center justify-center px-6 py-12">
  <div class="w-full max-w-3xl">
    <div x-data="{ showPassword: false, showConfirm: false, loading: false }">
      <!-- Card -->
      <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-8 relative">
        <!-- Back to Login Link -->
        <a href="{{ route('login') }}" class="absolute top-6 left-6 inline-flex items-center gap-2 text-sm font-semibold text-[#0A5C3E] hover:text-[#0E7C54] transition-colors">
          <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
          </svg>
          Back to Login
        </a>
        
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
        
        <h1 class="text-2xl font-bold text-slate-900 mb-6 pt-8">Create Account</h1>

        @if (session('status'))
          <div x-show="true" x-transition role="alert" class="mb-6 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">
            {{ session('status') }}
          </div>
        @endif

        <form method="POST" action="{{ route('register') }}" class="space-y-5" @submit="loading = true">
          @csrf

          <!-- Employment Number -->
          <div>
            <input id="employee_id" 
                   name="employee_id" 
                   type="text" 
                   value="{{ old('employee_id') }}"
                   required
                   autofocus
                   maxlength="8"
                   placeholder="Employment Number"
                   class="w-full h-11 rounded-lg border border-slate-300 @error('employee_id') border-red-400 @enderror bg-white px-4 text-sm placeholder:text-slate-400 outline-none transition-all focus:border-[#0E7C54] focus:ring-2 focus:ring-[#0E7C54]/20">
            @error('employee_id')
              <p class="mt-2 text-sm text-red-700">{{ $message }}</p>
            @enderror
          </div>

          <!-- First Name & Last Name -->
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
              <input id="first_name" 
                     name="first_name" 
                     type="text" 
                     value="{{ old('first_name') }}"
                     required
                     autocomplete="given-name"
                     placeholder="First Name"
                     class="w-full h-11 rounded-lg border border-slate-300 @error('first_name') border-red-400 @enderror bg-white px-4 text-sm placeholder:text-slate-400 outline-none transition-all focus:border-[#0E7C54] focus:ring-2 focus:ring-[#0E7C54]/20">
              @error('first_name')
                <p class="mt-2 text-sm text-red-700">{{ $message }}</p>
              @enderror
            </div>

            <div>
              <input id="last_name" 
                     name="last_name" 
                     type="text" 
                     value="{{ old('last_name') }}"
                     required
                     autocomplete="family-name"
                     placeholder="Last Name"
                     class="w-full h-11 rounded-lg border border-slate-300 @error('last_name') border-red-400 @enderror bg-white px-4 text-sm placeholder:text-slate-400 outline-none transition-all focus:border-[#0E7C54] focus:ring-2 focus:ring-[#0E7C54]/20">
              @error('last_name')
                <p class="mt-2 text-sm text-red-700">{{ $message }}</p>
              @enderror
            </div>
          </div>

          <!-- Work Email Address -->
          <div>
            <input id="email" 
                   name="email" 
                   type="email" 
                   value="{{ old('email') }}"
                   required
                   autocomplete="email" 
                   placeholder="Work Email Address"
                   class="w-full h-11 rounded-lg border border-slate-300 @error('email') border-red-400 @enderror bg-white px-4 text-sm placeholder:text-slate-400 outline-none transition-all focus:border-[#0E7C54] focus:ring-2 focus:ring-[#0E7C54]/20">
            @error('email')
              <p class="mt-2 text-sm text-red-700">{{ $message }}</p>
            @enderror
          </div>

          <!-- Phone Number / Extension -->
          <div>
            <input id="phone" 
                   name="phone" 
                   type="text" 
                   value="{{ old('phone') }}"
                   required
                   autocomplete="tel"
                   placeholder="Phone Number / Extension"
                   class="w-full h-11 rounded-lg border border-slate-300 @error('phone') border-red-400 @enderror bg-white px-4 text-sm placeholder:text-slate-400 outline-none transition-all focus:border-[#0E7C54] focus:ring-2 focus:ring-[#0E7C54]/20">
            @error('phone')
              <p class="mt-2 text-sm text-red-700">{{ $message }}</p>
            @enderror
          </div>

          <!-- Department Name & Designation -->
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
              <select id="department_id" 
                      name="department_id" 
                      required
                      class="w-full h-11 rounded-lg border border-slate-300 @error('department_id') border-red-400 @enderror bg-white px-4 text-sm text-slate-700 outline-none transition-all focus:border-[#0E7C54] focus:ring-2 focus:ring-[#0E7C54]/20">
                <option value="">Select Department</option>
                @foreach(\App\Models\Department::orderBy('name')->get() as $dept)
                  <option value="{{ $dept->id }}" {{ old('department_id') == $dept->id ? 'selected' : '' }}>{{ $dept->name }}</option>
                @endforeach
              </select>
              @error('department_id')
                <p class="mt-2 text-sm text-red-700">{{ $message }}</p>
              @enderror
            </div>

            <div>
              <input id="designation" 
                     name="designation" 
                     type="text" 
                     value="{{ old('designation') }}"
                     required
                     placeholder="Designation / Job Title"
                     class="w-full h-11 rounded-lg border border-slate-300 @error('designation') border-red-400 @enderror bg-white px-4 text-sm placeholder:text-slate-400 outline-none transition-all focus:border-[#0E7C54] focus:ring-2 focus:ring-[#0E7C54]/20">
              @error('designation')
                <p class="mt-2 text-sm text-red-700">{{ $message }}</p>
              @enderror
            </div>
          </div>

          <!-- Province / Region -->
          <div>
            <select id="location_id" 
                    name="location_id" 
                    required
                    class="w-full h-11 rounded-lg border border-slate-300 @error('location_id') border-red-400 @enderror bg-white px-4 text-sm text-slate-700 outline-none transition-all focus:border-[#0E7C54] focus:ring-2 focus:ring-[#0E7C54]/20">
              <option value="">Select Province / Region</option>
              @foreach(\App\Models\Location::whereNull('parent_id')->orderBy('name')->get() as $location)
                <option value="{{ $location->id }}" {{ old('location_id') == $location->id ? 'selected' : '' }}>
                  {{ $location->name }}
                </option>
              @endforeach
            </select>
            @error('location_id')
              <p class="mt-2 text-sm text-red-700">{{ $message }}</p>
            @enderror
          </div>

          <!-- Password & Confirm Password -->
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="relative">
              <input id="password" 
                     name="password"
                     x-bind:type="showPassword ? 'text' : 'password'"
                     required
                     autocomplete="new-password" 
                     placeholder="Password"
                     class="w-full h-11 rounded-lg border border-slate-300 @error('password') border-red-400 @enderror bg-white px-4 pr-10 text-sm placeholder:text-slate-400 outline-none transition-all focus:border-[#0E7C54] focus:ring-2 focus:ring-[#0E7C54]/20">
              <button type="button" 
                      @click="showPassword = !showPassword"
                      class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 transition-colors">
                <svg x-show="!showPassword" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                </svg>
                <svg x-show="showPassword" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/>
                </svg>
              </button>
              @error('password')
                <p class="mt-2 text-sm text-red-700">{{ $message }}</p>
              @enderror
            </div>

            <div class="relative">
              <input id="password_confirmation" 
                     name="password_confirmation"
                     x-bind:type="showPassword ? 'text' : 'password'"
                     required
                     autocomplete="new-password" 
                     placeholder="Confirm Password"
                     class="w-full h-11 rounded-lg border border-slate-300 @error('password_confirmation') border-red-400 @enderror bg-white px-4 pr-10 text-sm placeholder:text-slate-400 outline-none transition-all focus:border-[#0E7C54] focus:ring-2 focus:ring-[#0E7C54]/20">
              <button type="button" 
                      @click="showPassword = !showPassword"
                      class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 transition-colors">
                <svg x-show="!showPassword" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                </svg>
                <svg x-show="showPassword" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/>
                </svg>
              </button>
              @error('password_confirmation')
                <p class="mt-2 text-sm text-red-700">{{ $message }}</p>
              @enderror
            </div>
          </div>

          <!-- Acceptable Use Policy Checkbox -->
          <div class="pt-2">
            <label class="flex items-start gap-2.5 text-sm text-slate-700 cursor-pointer select-none">
              <input type="checkbox" 
                     name="acceptable_use_policy"
                     value="1"
                     required
                     class="mt-0.5 h-4 w-4 rounded border-slate-300 text-[#0E7C54] focus:ring-2 focus:ring-[#0E7C54]/30 cursor-pointer">
              <span>I agree to the <a href="{{ route('acceptable-use-policy') }}" target="_blank" class="font-semibold text-[#0A5C3E] hover:text-[#0E7C54] underline">Acceptable Use Policy</a></span>
            </label>
            @error('acceptable_use_policy')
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
            <span x-text="loading ? 'Creating Account…' : 'Create Account'">Create Account</span>
          </button>
        </form>
      </div>

      <!-- Footer -->
      <div class="mt-6 text-center">
        <a href="{{ route('login') }}" class="text-sm font-semibold text-[#0A5C3E] hover:text-[#0E7C54] transition-colors">Already registered? Sign in</a>
      </div>
    </div>
  </div>

  <footer class="mt-8 text-center text-xs text-slate-500">
    © {{ date('Y') }} Health Service Commission
  </footer>
</div>
</body>
</html>
