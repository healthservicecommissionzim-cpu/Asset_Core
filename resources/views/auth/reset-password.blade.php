<x-guest-layout>
  <div class="text-center mb-4">
    <a href="/"><x-application-logo class="h-20 w-20 mx-auto p-1" /></a>
    <h1 class="mt-2 text-xl font-bold text-gray-900">Choose a new password</h1>
  </div>

  <form method="POST" action="{{ route('password.store') }}">
    @csrf
    <input type="hidden" name="token" value="{{ $request->route('token') }}">

    <div>
      <x-input-label for="email" :value="__('Email')" />
      <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email', $request->email)" required autofocus autocomplete="username" />
      <x-input-error :messages="$errors->get('email')" class="mt-2" />
    </div>

    @foreach ([['password', 'New password'], ['password_confirmation', 'Confirm new password']] as [$field, $label])
      <div class="mt-4" x-data="{ show: false }">
        <x-input-label :for="$field" :value="$label" />
        <div class="relative">
          <x-text-input :id="$field" class="block mt-1 w-full pe-16" type="password" x-bind:type="show ? 'text' : 'password'" :name="$field" required autocomplete="new-password" />
          <button type="button" @click="show = ! show" x-text="show ? 'Hide' : 'Show'" x-bind:aria-pressed="show.toString()" x-bind:aria-label="show ? 'Hide password' : 'Show password'"
                  class="absolute inset-y-0 end-0 px-3 mt-1 text-sm text-green-800 hover:underline">Show</button>
        </div>
        <x-input-error :messages="$errors->get($field)" class="mt-2" />
      </div>
    @endforeach

    <p class="mt-3 text-sm text-gray-500">At least {{ \App\Support\Settings::get('password_min_length', 8) }} characters, with letters and numbers.</p>
    <x-primary-button class="mt-4 w-full justify-center !bg-green-800 hover:!bg-green-700">Reset password</x-primary-button>
  </form>
</x-guest-layout>
