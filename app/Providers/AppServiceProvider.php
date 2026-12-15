<?php

namespace App\Providers;

use App\Models\{ApprovalRequest, Asset, AssetAssignment, AssetDocument, AuditSession, ImportBatch, ResourceRequest, DataWipeCheck, Department, IctDetail, LicenseSeat, Location, MaintenancePlan, SoftwareLicense, WorkOrder, User, VehicleDetail, VehicleIncident};
use App\Models\Setting;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Validation\Rules\Password;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        // Stable, readable polymorphic type names (no class names in the DB)
        Relation::enforceMorphMap([
            'user' => User::class,
            'department' => Department::class,
            'location' => Location::class,
            'asset' => Asset::class,
            'assignment' => AssetAssignment::class,
            'approval' => ApprovalRequest::class,
            'vehicle_detail' => VehicleDetail::class,
            'vehicle_incident' => VehicleIncident::class,
            'document' => AssetDocument::class,
            'ict_detail' => IctDetail::class,
            'software_license' => SoftwareLicense::class,
            'license_seat' => LicenseSeat::class,
            'data_wipe' => DataWipeCheck::class,
            'audit_session' => AuditSession::class,
            'setting' => Setting::class,
            'import_batch' => ImportBatch::class,
            'resource_request' => ResourceRequest::class,
            'role' => \Spatie\Permission\Models\Role::class,
            'maintenance_plan' => MaintenancePlan::class,
            'work_order' => WorkOrder::class,
        ]);

        // Password rule follows Security settings (evaluated lazily, when a password is validated)
        Password::defaults(fn () => Password::min((int) \App\Support\Settings::get('password_min_length', 8))->letters()->numbers());

        Gate::before(fn (User $u) => $u->hasRole('super-admin') ? true : null);
    }
}
