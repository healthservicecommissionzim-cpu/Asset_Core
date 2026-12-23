<x-app-layout>
<x-slot name="header"><h2 class="font-semibold text-xl">Notification settings</h2></x-slot>
<div class="py-6 w-full px-4 sm:px-6 lg:px-8 max-w-2xl text-sm">
  @if(session('status'))<div class="p-3 mb-4 bg-green-100 rounded">{{ session('status') }}</div>@endif
  @if($errors->any())<div class="p-3 mb-4 bg-red-100 rounded">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif
  <form method="POST" action="{{ route('notification-settings.update') }}" class="bg-white shadow rounded p-6 space-y-4">@csrf @method('PUT')
    <p class="text-gray-600">Alerts always appear in the app (the bell in the top bar). Choose where else you would like them.</p>
    <label class="flex items-center gap-2"><input type="checkbox" name="notify_email" value="1" @checked(old('notify_email', $user->notify_email))> Email me at <b>{{ $user->email }}</b></label>
    <label class="flex items-center gap-2"><input type="checkbox" name="notify_sms" value="1" @checked(old('notify_sms', $user->notify_sms))> Send me SMS for serious alerts</label>
    <label class="block">Mobile number <input name="phone" value="{{ old('phone', $user->phone) }}" placeholder="0771 234 567" class="mt-1 border rounded px-3 py-2 w-full"></label>
    <p class="text-gray-500">SMS is only used for {{ $min === 'info' ? 'all alerts' : ($min === 'warning' ? 'warnings and urgent alerts' : 'urgent alerts') }}: items expired or due within a week, overdue returns, overdue services. Everything else goes to the app and email.</p>
    <button class="px-4 py-2 bg-green-800 text-white rounded">Save</button>
  </form>
</div>
</x-app-layout>
