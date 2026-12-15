<x-guest-layout>
  <div class="text-center mb-4"><x-application-logo class="h-20 w-20 mx-auto" /><h1 class="mt-2 font-bold">Enter your sign-in code</h1>
    <p class="text-sm text-gray-600">We sent a 6-digit code to your email{{ auth()->user()->phone ? ' and phone' : '' }}.</p></div>
  @if(session('status'))<div class="mb-3 text-sm text-green-700">{{ session('status') }}</div>@endif
  <form method="POST" action="{{ route('two-factor.verify') }}">@csrf
    <x-text-input name="code" class="block w-full text-center tracking-widest text-xl" inputmode="numeric" autocomplete="one-time-code" maxlength="6" autofocus required />
    <x-input-error :messages="$errors->get('code')" class="mt-2" />
    <x-primary-button class="mt-4 w-full justify-center !bg-green-800">Verify</x-primary-button>
  </form>
  <div class="flex justify-between mt-4 text-sm">
    <form method="POST" action="{{ route('two-factor.resend') }}">@csrf<button class="underline text-green-800">Send a new code</button></form>
    <form method="POST" action="{{ route('logout') }}">@csrf<button class="underline text-gray-600">Sign out</button></form>
  </div>
</x-guest-layout>
