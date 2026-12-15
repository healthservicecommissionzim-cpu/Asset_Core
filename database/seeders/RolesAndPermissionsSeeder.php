<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\{Permission, Role};
use Spatie\Permission\PermissionRegistrar;

/**
 * The Commission's departments as roles:
 *  IT .................. System Administrators (super-admin: everything, runs the system)
 *  Administration ...... owners and managers of resources (scoped to their categories)
 *  Procurement ......... buy resources and register what arrives (read access to the whole register)
 *  Transport Officer ... manages vehicles and fuel (scoped to Vehicles)
 *  Accounts ............ financial control: approvals, valuation, audit flags (read access to the whole register)
 *  Everyone ............ request resources, report faults, see what is assigned to them
 */
class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $perms = [
            'assets.view', 'assets.create', 'assets.update', 'assets.delete', 'assets.checkout', 'assets.status', 'assets.approve', 'assets.import',
            'labels.print', 'audit.view', 'reports.view', 'users.manage', 'settings.manage',
            'fleet.manage', 'trips.log', 'documents.manage',
            'ict.manage', 'ict.wipe', 'licenses.view', 'licenses.manage',
            'stock.manage', 'audits.view', 'audits.run', 'audits.signoff', 'audits.flag',
            'tickets.create', 'workorders.manage', 'maintenance.schedule',
            'requests.create', 'requests.approve', 'requests.procure',
        ];
        foreach ($perms as $p) {
            Permission::findOrCreate($p);
        }

        // IT System Administrator gets everything through Gate::before
        Role::findOrCreate('super-admin');

        $everyone = ['assets.view', 'tickets.create', 'requests.create'];

        $matrix = [
            'administration' => array_merge($everyone, [
                'assets.create', 'assets.update', 'assets.checkout', 'assets.status', 'assets.import', 'labels.print', 'trips.log', 'documents.manage',
                'stock.manage', 'audits.view', 'audits.run', 'audits.signoff', 'workorders.manage', 'maintenance.schedule',
                'ict.manage', 'ict.wipe', 'licenses.view', 'licenses.manage', 'reports.view', 'requests.approve',
            ]),
            'procurement' => array_merge($everyone, ['assets.create', 'assets.import', 'labels.print', 'documents.manage', 'licenses.view', 'requests.procure']),
            'transport-officer' => array_merge($everyone, [
                'assets.checkout', 'assets.status', 'labels.print', 'fleet.manage', 'trips.log', 'documents.manage',
                'workorders.manage', 'maintenance.schedule', 'reports.view', 'requests.approve',
            ]),
            'accounts' => array_merge($everyone, ['assets.approve', 'reports.view', 'audit.view', 'audits.view', 'audits.signoff', 'audits.flag', 'licenses.view']),
            'employee' => array_merge($everyone, ['trips.log']),
        ];
        foreach ($matrix as $role => $perm) {
            Role::findOrCreate($role)->syncPermissions($perm);
        }
    }
}
