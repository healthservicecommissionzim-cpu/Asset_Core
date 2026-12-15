<?php

namespace Database\Seeders;

use App\Models\{Asset, Branch, Category, Department, Location, User, Vendor};
use Illuminate\Database\Seeder;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $hq = Branch::create(['name' => 'Head Office', 'code' => 'HQ']);
        $bw = Branch::create(['name' => 'Bulawayo Branch', 'code' => 'BYO']);

        $it = Department::create(['branch_id' => $hq->id, 'name' => 'Information Technology', 'code' => 'IT']);
        $ops = Department::create(['branch_id' => $hq->id, 'name' => 'Operations', 'code' => 'OPS']);

        $site = Location::create(['branch_id' => $hq->id, 'type' => 'site', 'name' => 'HQ Campus']);
        $blk = Location::create(['branch_id' => $hq->id, 'parent_id' => $site->id, 'type' => 'building', 'name' => 'Block A']);
        $room = Location::create(['branch_id' => $hq->id, 'parent_id' => $blk->id, 'type' => 'room', 'name' => 'Room 12']);

        $veh = Category::create(['name' => 'Vehicles (Fleet)', 'code' => 'VEH', 'kind' => 'vehicle', 'depreciation_method' => 'declining_balance', 'useful_life_years' => 6, 'salvage_percent' => 15]);
        $ict = Category::create(['name' => 'ICT Assets', 'code' => 'ICT', 'kind' => 'ict', 'useful_life_years' => 4, 'salvage_percent' => 10]);
        $mov = Category::create(['name' => 'General Movables', 'code' => 'MOV', 'kind' => 'movable', 'useful_life_years' => 8, 'salvage_percent' => 5]);

        $vendor = Vendor::create(['name' => 'Dell Zimbabwe', 'email' => 'sales@example.com']);

        $mk = function (string $name, string $role, array $extra = []) {
            $u = User::create(['name' => $name, 'email' => str($name)->slug('.').'@hsc.test', 'password' => 'password'] + $extra);
            $u->assignRole($role);
            return $u;
        };

        $mk('IT System Admin', 'super-admin');
        $mgr = $mk('Administration Manager', 'administration', ['branch_id' => $hq->id, 'department_id' => $ops->id, 'phone' => '+263770000001', 'notify_sms' => true]);
        $mgr->categories()->attach([$ict->id, $mov->id]);
        $mgr2 = $mk('Administration Officer', 'administration', ['branch_id' => $hq->id, 'department_id' => $ops->id]);
        $mgr2->categories()->attach([$ict->id, $mov->id]);
        $mk('Procurement Officer', 'procurement', ['branch_id' => $hq->id]);
        $transport = $mk('Transport Officer', 'transport-officer', ['branch_id' => $hq->id, 'phone' => '+263770000002', 'notify_sms' => true]);
        $transport->categories()->attach($veh);
        $mk('Accounts Officer', 'accounts', ['branch_id' => $hq->id]);
        $mk('Staff Member', 'employee', ['branch_id' => $hq->id, 'department_id' => $ops->id]);

        $laptop = Asset::create(['category_id' => $ict->id, 'name' => 'Dell Latitude 5440', 'serial_number' => 'DL5440-0001', 'vendor_id' => $vendor->id,
            'purchase_date' => now()->subMonths(14), 'purchase_cost' => 1250, 'warranty_expiry' => now()->addMonths(18),
            'branch_id' => $hq->id, 'department_id' => $it->id, 'location_id' => $room->id, 'condition' => 'new']);
        $laptop->ict()->create(['hostname' => 'HSC-LT-0001', 'mac_address' => 'A4:BB:6D:12:34:56', 'ip_address' => '10.20.1.15',
            'os' => 'Windows 11 Pro', 'cpu' => 'Intel Core i7-1355U', 'ram_gb' => 16, 'storage_gb' => 512]);
        $dock = Asset::create(['category_id' => $ict->id, 'name' => 'Dell Dock WD19', 'purchase_cost' => 220, 'purchase_date' => now()->subMonths(14), 'branch_id' => $hq->id, 'parent_id' => $laptop->id]);
        $dock->ict()->create(['requires_wipe' => false]);
        Asset::create(['category_id' => $ict->id, 'name' => 'Dell 24in Monitor', 'purchase_cost' => 180, 'purchase_date' => now()->subMonths(14), 'warranty_expiry' => now()->addDays(10), 'branch_id' => $hq->id])->ict()->create(['requires_wipe' => false]);

        $office = \App\Models\SoftwareLicense::create(['name' => 'Microsoft Office 2021', 'vendor_id' => $vendor->id, 'license_key' => 'XXXXX-XXXXX-XXXXX-XXXXX-A1B2',
            'seats_total' => 25, 'expires_on' => now()->addDays(20), 'cost' => 3500]);
        \App\Models\SoftwareLicense::create(['name' => 'Endpoint Antivirus', 'license_key' => 'AV-0000-1111-2222', 'seats_total' => 50, 'expires_on' => now()->addDays(200), 'cost' => 900]);
        \App\Models\LicenseSeat::create(['software_license_id' => $office->id, 'asset_id' => $laptop->id, 'assigned_by' => $mgr->id]);

        $hilux = Asset::create(['category_id' => $veh->id, 'name' => 'Toyota Hilux 2.8 GD-6', 'serial_number' => 'AHTFB3CD600123456',
            'purchase_cost' => 42000, 'purchase_date' => now()->subMonths(36), 'branch_id' => $hq->id, 'condition' => 'good']);
        $hilux->vehicle()->create(['registration_plate' => 'AEB 1234', 'fuel_type' => 'diesel', 'odometer_km' => 38500,
            'last_service_km' => 28900, 'last_service_date' => now()->subMonths(5), 'insurance_provider' => 'Zimnat', 'insurance_policy_no' => 'POL-77821',
            'insurance_expiry' => now()->addDays(25), 'road_licence_expiry' => now()->addDays(12)]);
        \App\Models\MaintenancePlan::create(['asset_id' => $hilux->id, 'title' => 'Service every 10,000 km', 'trigger_type' => 'usage', 'interval_usage' => 10000,
            'usage_unit' => 'km', 'last_done_usage' => 28900, 'last_done_at' => now()->subMonths(5), 'created_by' => $mgr->id]);
        \App\Models\MaintenancePlan::create(['asset_id' => $laptop->id, 'title' => 'Clean and inspect', 'trigger_type' => 'time', 'interval_days' => 180,
            'last_done_at' => now()->subDays(200), 'created_by' => $mgr->id]);
        \App\Models\WorkOrder::create(['asset_id' => $laptop->id, 'kind' => 'repair', 'title' => 'Screen flickers', 'description' => 'Intermittent flicker on battery power.',
            'priority' => 'high', 'reported_by' => $mgr->id]);
        Asset::create(['category_id' => $mov->id, 'name' => 'Office Chair (ergonomic)', 'purchase_cost' => 180, 'purchase_date' => now()->subMonths(24),
            'branch_id' => $hq->id, 'location_id' => $room->id, 'quantity' => 20, 'min_quantity' => 5, 'condition' => 'good']);
        Asset::create(['category_id' => $mov->id, 'name' => 'Printer paper (reams)', 'purchase_cost' => 6, 'branch_id' => $hq->id, 'location_id' => $room->id, 'quantity' => 8, 'min_quantity' => 10]);
        Asset::create(['category_id' => $mov->id, 'name' => 'Cordless drill', 'purchase_cost' => 95, 'branch_id' => $hq->id, 'location_id' => $room->id, 'is_shared_tool' => true, 'condition' => 'good']);
    }
}
