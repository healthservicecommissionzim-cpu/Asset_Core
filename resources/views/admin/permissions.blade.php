<x-app-layout>
<x-slot name="header"><h2 class="font-semibold text-xl">Roles and permissions</h2></x-slot>
<div class="py-6 w-full px-4 sm:px-6 lg:px-8 space-y-4 text-sm">
  @if(session('status'))<div class="p-3 bg-green-100 rounded">{{ session('status') }}</div>@endif
  <p class="text-gray-600">Tick what each role may do. The Super Admin always has everything. Managing users and system settings is reserved for the Super Admin and cannot be given to another role. Which categories, branch or department a person sees is set on the user.</p>
  <form method="POST" action="{{ route('admin.permissions.update') }}">@csrf @method('PUT')
    <div class="bg-white shadow rounded overflow-x-auto"><table class="min-w-full">
      <thead class="bg-gray-50 text-left"><tr><th class="p-3">Permission</th>@foreach($roles as $r)<th class="p-3">{{ config('hsc.role_labels.'.$r->name, $r->name) }}<input type="hidden" name="role_ids[]" value="{{ $r->id }}"></th>@endforeach</tr></thead><tbody>
      @foreach($permissions as $group => $list)
        <tr class="bg-gray-50"><td colspan="{{ $roles->count() + 1 }}" class="px-3 py-1 text-xs uppercase tracking-wide text-gray-500">{{ $group }}</td></tr>
        @foreach($list as $p)
          <tr class="border-t"><td class="p-3 font-mono text-xs">{{ $p->name }}</td>
            @foreach($roles as $r)<td class="p-3"><input type="checkbox" name="perms[{{ $r->id }}][]" value="{{ $p->name }}" aria-label="{{ $r->name }}: {{ $p->name }}" @checked($r->permissions->contains('name', $p->name))></td>@endforeach</tr>
        @endforeach
      @endforeach
    </tbody></table></div>
    <button class="mt-4 px-4 py-2 bg-green-800 text-white rounded">Save permissions</button>
  </form>
</div>
</x-app-layout>
