<x-app-layout>
<x-slot name="header"><h2 class="font-semibold text-xl">Users and roles</h2></x-slot>
<div class="py-6 w-full px-4 sm:px-6 lg:px-8 space-y-4 text-sm">
  @if(session('status'))<div class="p-3 bg-green-100 rounded">{{ session('status') }}</div>@endif
  @if($errors->any())<div class="p-3 bg-red-100 rounded">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif
  <div class="flex flex-wrap gap-2 items-end">
    <form class="flex flex-wrap gap-2">
      <input name="q" value="{{ request('q') }}" placeholder="Name or email" class="border rounded px-2 py-1">
      <select name="role" class="border rounded px-2 py-1"><option value="">All roles</option>@foreach($roles as $r)<option value="{{ $r }}" @selected(request('role') === $r)>{{ config('hsc.role_labels.'.$r, $r) }}</option>@endforeach</select>
      <select name="status" class="border rounded px-2 py-1"><option value="">Any status</option><option value="active" @selected(request('status') === 'active')>Active</option><option value="inactive" @selected(request('status') === 'inactive')>Deactivated</option></select>
      <button class="px-3 py-1 border rounded">Filter</button>
    </form>
    <a href="{{ route('admin.users.create') }}" class="px-4 py-1.5 bg-green-800 text-white rounded">+ Add user</a>
  </div>
  <div class="bg-white shadow rounded overflow-x-auto"><table class="min-w-full">
    <thead class="bg-gray-50 text-left"><tr><th class="p-3">Name</th><th class="p-3">Email</th><th class="p-3">Role</th><th class="p-3">Branch / department</th><th class="p-3">Status</th><th class="p-3"></th></tr></thead><tbody>
    @foreach($users as $u)
      <tr class="border-t"><td class="p-3">{{ $u->name }}</td><td class="p-3">{{ $u->email }}</td><td class="p-3">{{ $u->roleLabel() }}</td>
        <td class="p-3">{{ $u->branch?->name ?? '—' }} / {{ $u->department?->name ?? '—' }}</td>
        <td class="p-3 {{ $u->is_active ? '' : 'text-red-600' }}">{{ $u->is_active ? 'Active' : 'Deactivated' }}</td>
        <td class="p-3 flex gap-2"><a class="px-2 py-0.5 border rounded" href="{{ route('admin.users.edit', $u) }}">Edit</a>
          @unless($u->is(auth()->user()))<form method="POST" action="{{ route('admin.users.toggle', $u) }}">@csrf<button class="px-2 py-0.5 border rounded {{ $u->is_active ? 'text-red-600' : '' }}">{{ $u->is_active ? 'Deactivate' : 'Reactivate' }}</button></form>@endunless</td></tr>
    @endforeach
  </tbody></table></div>
  {{ $users->links() }}
</div>
</x-app-layout>
