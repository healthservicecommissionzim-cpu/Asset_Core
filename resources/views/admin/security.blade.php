<x-app-layout>
<x-slot name="header"><h2 class="font-semibold text-xl">Security</h2></x-slot>
<div class="py-6 w-full px-4 sm:px-6 lg:px-8 max-w-2xl text-sm">
  @if(session('status'))<div class="p-3 mb-4 bg-green-100 rounded">{{ session('status') }}</div>@endif
  @if($errors->any())<div class="p-3 mb-4 bg-red-100 rounded">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif
  <form method="POST" action="{{ route('admin.security.update') }}" class="bg-white shadow rounded p-6 space-y-4">@csrf @method('PUT')
    <label class="flex items-start gap-2"><input type="checkbox" name="require_2fa" value="1" class="mt-1" @checked(old('require_2fa', $require2fa))>
      <span><b>Require two-factor sign-in for everyone</b><br><span class="text-gray-500">After the password, each person enters a 6-digit code sent to their email (and phone, if they have one). Make sure email is working before switching this on.</span></span></label>
    <label class="block">Minimum password length <input type="number" min="8" max="64" name="password_min_length" value="{{ old('password_min_length', $minLength) }}" class="border rounded px-3 py-2 w-28"></label>
    <label class="block">Sign people out after <input type="number" min="0" max="1440" name="idle_timeout_minutes" value="{{ old('idle_timeout_minutes', $idle) }}" class="border rounded px-3 py-2 w-28"> minutes without activity <span class="text-gray-500">(0 = never)</span></label>
    <p class="text-gray-500">Sign-in attempts are already limited, and deactivating a user signs them out on their next click. Single sign-on with the Commission’s directory is not built yet.</p>
    <button class="px-4 py-2 bg-green-800 text-white rounded">Save</button>
  </form>
</div>
</x-app-layout>
