<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\Request;
use Spatie\Permission\Models\{Permission, Role};
use Spatie\Permission\PermissionRegistrar;

/** Role-based access control: which permissions each role holds. */
class AdminPermissionController extends Controller
{
    /** Never offered in the matrix: these belong to the Super Admin only. */
    private const LOCKED = ['users.manage', 'settings.manage'];

    public function index()
    {
        return view('admin.permissions', [
            'roles' => Role::where('name', '!=', 'super-admin')->orderBy('name')->with('permissions')->get(),
            'permissions' => Permission::whereNotIn('name', self::LOCKED)->orderBy('name')->get()->groupBy(fn ($p) => explode('.', $p->name)[0]),
        ]);
    }

    public function update(Request $r)
    {
        $v = $r->validate(['role_ids' => ['required', 'array'], 'role_ids.*' => ['exists:roles,id'], 'perms' => ['nullable', 'array']]);
        $allowed = Permission::whereNotIn('name', self::LOCKED)->pluck('name')->all();

        foreach (Role::whereIn('id', $v['role_ids'])->where('name', '!=', 'super-admin')->get() as $role) {
            $new = collect($r->input("perms.{$role->id}", []))->intersect($allowed)->values()->all();
            $old = $role->permissions->pluck('name')->sort()->values()->all();

            // keep the locked permissions a role may already hold
            $kept = $role->permissions->pluck('name')->intersect(self::LOCKED)->all();
            $role->syncPermissions(array_merge($new, $kept));

            if ($old !== collect($new)->sort()->values()->all()) {
                AuditLog::record('permissions_changed', $role, ['permissions' => $old], ['permissions' => collect($new)->sort()->values()->all()]);
            }
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return back()->with('status', 'Permissions saved. They apply the next time each person loads a page.');
    }
}
