<?php

namespace App\Http\Controllers;

use App\Models\{AuditLog, Branch, Category, Department, User};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;

/** Super Admin: create, edit, deactivate users and assign roles + scope. Users are never deleted, so the audit trail stays intact. */
class AdminUserController extends Controller
{
    public function index(Request $r)
    {
        $users = User::with(['roles', 'branch', 'department'])
            ->when($r->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('name', 'like', "%$s%")->orWhere('email', 'like', "%$s%")))
            ->when($r->role, fn ($q, $role) => $q->role($role))
            ->when($r->status === 'inactive', fn ($q) => $q->where('is_active', false))
            ->when($r->status === 'active', fn ($q) => $q->where('is_active', true))
            ->orderBy('name')->paginate(20)->withQueryString();

        return view('admin.users.index', ['users' => $users, 'roles' => Role::orderBy('name')->pluck('name')]);
    }

    public function create()
    {
        return view('admin.users.form', ['user' => new User(['is_active' => true]), ...$this->lookups()]);
    }

    public function store(Request $r)
    {
        $v = $this->validated($r);
        $user = User::create([
            'name' => $v['name'], 'email' => $v['email'], 'phone' => \App\Services\SmsSender::normalize($v['phone'] ?? null),
            'branch_id' => $v['branch_id'] ?? null, 'department_id' => $v['department_id'] ?? null,
            'password' => Str::random(40),        // nobody knows this: the person sets their own through the emailed link
            'email_verified_at' => now(),
        ]);
        $user->assignRole($v['role']);
        $user->categories()->sync($v['categories'] ?? []);
        AuditLog::record('user_created', $user, [], ['role' => $v['role']]);

        Password::sendResetLink(['email' => $user->email]);
        return redirect()->route('admin.users.index')->with('status', "{$user->name} created. An email was sent so they can set their own password.");
    }

    public function edit(User $user)
    {
        return view('admin.users.form', ['user' => $user->load('roles', 'categories'), ...$this->lookups()]);
    }

    public function update(Request $r, User $user)
    {
        $v = $this->validated($r, $user);
        $oldRole = $user->getRoleNames()->first();

        if ($v['role'] !== $oldRole) {
            if ($user->is($r->user())) {
                return back()->withErrors(['role' => 'You cannot change your own role.'])->withInput();
            }
            if ($oldRole === 'super-admin' && $this->lastSuperAdmin($user)) {
                return back()->withErrors(['role' => 'There must always be at least one active Super Admin.'])->withInput();
            }
        }

        $user->update([
            'name' => $v['name'], 'email' => $v['email'], 'phone' => \App\Services\SmsSender::normalize($v['phone'] ?? null),
            'branch_id' => $v['branch_id'] ?? null, 'department_id' => $v['department_id'] ?? null,
        ]);
        $user->categories()->sync($v['categories'] ?? []);

        if ($v['role'] !== $oldRole) {
            $user->syncRoles([$v['role']]);
            AuditLog::record('role_changed', $user, ['role' => $oldRole], ['role' => $v['role']]);
        }
        return redirect()->route('admin.users.index')->with('status', 'User updated.');
    }

    public function toggle(Request $r, User $user)
    {
        if ($user->is($r->user())) {
            return back()->withErrors(['user' => 'You cannot deactivate your own account.']);
        }
        if ($user->is_active && $user->hasRole('super-admin') && $this->lastSuperAdmin($user)) {
            return back()->withErrors(['user' => 'There must always be at least one active Super Admin.']);
        }

        $user->update(['is_active' => ! $user->is_active]);
        return back()->with('status', $user->is_active ? "{$user->name} reactivated." : "{$user->name} deactivated. They are signed out on their next click.");
    }

    private function lastSuperAdmin(User $user): bool
    {
        return User::role('super-admin')->where('is_active', true)->whereKeyNot($user->id)->doesntExist();
    }

    private function lookups(): array
    {
        return ['roles' => Role::orderBy('name')->pluck('name'), 'branches' => Branch::orderBy('name')->get(), 'departments' => Department::orderBy('name')->get(), 'categories' => Category::orderBy('name')->get()];
    }

    private function validated(Request $r, ?User $user = null): array
    {
        return $r->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')->ignore($user?->id)],
            'phone' => ['nullable', 'regex:/^\+?[0-9 ()-]{7,20}$/'],
            'role' => ['required', Rule::exists('roles', 'name')],
            'branch_id' => ['nullable', 'exists:branches,id'],
            'department_id' => ['nullable', 'exists:departments,id'],
            'categories' => ['nullable', 'array'],
            'categories.*' => ['exists:categories,id'],
        ]);
    }
}
