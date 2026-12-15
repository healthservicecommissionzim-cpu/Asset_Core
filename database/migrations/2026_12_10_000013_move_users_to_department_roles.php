<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Existing installations: people holding the old roles are moved to the Commission's department roles.
 * (Fresh installs have no roles yet, so this does nothing.) Re-run the permissions seeder afterwards.
 */
return new class extends Migration {
    private const MAP = [
        'category-manager' => 'administration',
        'custodian' => 'administration',
        'department-head' => 'administration',
        'finance-auditor' => 'accounts',
    ];

    public function up(): void
    {
        foreach (self::MAP as $old => $new) {
            $oldRole = DB::table('roles')->where('name', $old)->first();
            if (! $oldRole) {
                continue;
            }
            $newId = DB::table('roles')->where('name', $new)->value('id')
                ?? DB::table('roles')->insertGetId(['name' => $new, 'guard_name' => 'web', 'created_at' => now(), 'updated_at' => now()]);

            foreach (DB::table('model_has_roles')->where('role_id', $oldRole->id)->get() as $r) {
                $exists = DB::table('model_has_roles')->where(['role_id' => $newId, 'model_id' => $r->model_id, 'model_type' => $r->model_type])->exists();
                if (! $exists) {
                    DB::table('model_has_roles')->insert(['role_id' => $newId, 'model_id' => $r->model_id, 'model_type' => $r->model_type]);
                }
            }
            DB::table('model_has_roles')->where('role_id', $oldRole->id)->delete();
            DB::table('role_has_permissions')->where('role_id', $oldRole->id)->delete();
            DB::table('roles')->where('id', $oldRole->id)->delete();
        }
    }

    public function down(): void {}
};
