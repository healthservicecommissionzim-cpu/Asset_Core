<x-app-layout>
<x-slot name="header"><h2 class="font-semibold text-xl">{{ $user->exists ? 'Edit '.$user->name : 'Add user' }}</h2></x-slot>
@php $inp = 'w-full border rounded px-3 py-2'; $cur = old('categories', $user->exists ? $user->categories->pluck('id')->all() : []); @endphp
<div class="py-6 w-full px-4 sm:px-6 lg:px-8 text-sm">
  @if($errors->any())<div class="p-3 mb-4 bg-red-100 rounded">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif
  <form method="POST" action="{{ $user->exists ? route('admin.users.update', $user) : route('admin.users.store') }}" class="bg-white shadow rounded p-6 grid grid-cols-2 lg:grid-cols-4 gap-4">
    @csrf @if($user->exists) @method('PUT') @endif
    <label class="col-span-2">Full name <input name="name" value="{{ old('name', $user->name) }}" class="{{ $inp }}" required></label>
    <label class="col-span-2">Email <input type="email" name="email" value="{{ old('email', $user->email) }}" class="{{ $inp }}" required></label>
    <label>Mobile <input name="phone" value="{{ old('phone', $user->phone) }}" class="{{ $inp }}"></label>
    <label>Role <select name="role" class="{{ $inp }}">@foreach($roles as $r)<option value="{{ $r }}" @selected(old('role', $user->getRoleNames()->first()) === $r)>{{ config('hsc.role_labels.'.$r, $r) }}</option>@endforeach</select></label>
    <label>Branch <select name="branch_id" class="{{ $inp }}"><option value="">—</option>@foreach($branches as $b)<option value="{{ $b->id }}" @selected(old('branch_id', $user->branch_id) == $b->id)>{{ $b->name }}</option>@endforeach</select></label>
    <label>Department <select name="department_id" class="{{ $inp }}"><option value="">—</option>@foreach($departments as $d)<option value="{{ $d->id }}" @selected(old('department_id', $user->department_id) == $d->id)>{{ $d->name }}</option>@endforeach</select></label>
    <fieldset class="col-span-2 lg:col-span-4"><legend class="font-medium">Categories this person can see (Administration and Transport staff)</legend>
      <div class="flex flex-wrap gap-4 mt-1">@foreach($categories as $c)<label class="flex items-center gap-1"><input type="checkbox" name="categories[]" value="{{ $c->id }}" @checked(in_array($c->id, $cur))> {{ $c->name }}</label>@endforeach</div></fieldset>
    @unless($user->exists)<p class="col-span-2 lg:col-span-4 text-gray-500">The new user receives an email with a link to set their own password. Nobody, including you, ever sees it.</p>@endunless
    <div class="col-span-2 lg:col-span-4 flex gap-2"><button class="px-4 py-2 bg-green-800 text-white rounded">Save</button><a href="{{ route('admin.users.index') }}" class="px-4 py-2 border rounded">Cancel</a></div>
  </form>
</div>
</x-app-layout>
