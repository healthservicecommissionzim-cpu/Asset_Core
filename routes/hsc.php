<?php

use App\Http\Controllers\{DashboardController, ApprovalController, AssetController, AuditLogController, CustodyController, HandoverController, LabelController, ScanController, StatusController, TransferController};
use Illuminate\Support\Facades\Route;

// two-factor challenge (signed in, but not yet through the code step)
Route::middleware('auth')->group(function () {
    Route::get('two-factor', [\App\Http\Controllers\TwoFactorController::class, 'show'])->name('two-factor.show');
    Route::post('two-factor', [\App\Http\Controllers\TwoFactorController::class, 'verify'])->middleware('throttle:10,1')->name('two-factor.verify');
    Route::post('two-factor/resend', [\App\Http\Controllers\TwoFactorController::class, 'resend'])->middleware('throttle:3,1')->name('two-factor.resend');
});

Route::middleware(['auth', \App\Http\Middleware\EnsureUserIsActive::class, \App\Http\Middleware\EnforceIdleTimeout::class, \App\Http\Middleware\EnsureTwoFactor::class])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard'); // landing page after sign-in
    Route::resource('assets', AssetController::class);

    // Custody engine
    Route::post('assets/{asset}/check-out', [CustodyController::class, 'checkOut'])->name('assets.checkout');
    Route::post('assets/{asset}/check-in', [CustodyController::class, 'checkIn'])->name('assets.checkin');
    Route::post('assets/{asset}/status', [StatusController::class, 'update'])->name('assets.status');
    Route::post('assets/{asset}/transfer', [TransferController::class, 'store'])->name('assets.transfer');

    // QR / barcode
    Route::get('labels', [LabelController::class, 'sheet'])->name('labels.sheet');
    Route::get('assets/{asset}/label', [LabelController::class, 'show'])->name('assets.label');
    Route::get('scan', [ScanController::class, 'index'])->name('scan.index');
    Route::get('a/{asset:asset_tag}', [ScanController::class, 'lookup'])->name('scan.lookup');

    // Maker-checker
    Route::get('approvals', [ApprovalController::class, 'index'])->name('approvals.index');
    Route::post('approvals/{approval}/approve', [ApprovalController::class, 'approve'])->name('approvals.approve');
    Route::post('approvals/{approval}/reject', [ApprovalController::class, 'reject'])->name('approvals.reject');

    // Digital handover sign-off (email link is signed + must be logged in as the assignee)
    Route::get('handover/{assignment}', [HandoverController::class, 'show'])->middleware('signed')->name('handover.show');
    Route::post('handover/{assignment}', [HandoverController::class, 'confirm'])->name('handover.confirm');

    // Phase 2 – Fleet & compliance vault
    Route::put('assets/{asset}/vehicle', [\App\Http\Controllers\VehicleController::class, 'update'])->name('vehicle.update');
    Route::post('assets/{asset}/vehicle/service', [\App\Http\Controllers\VehicleController::class, 'serviced'])->name('vehicle.serviced');
    Route::post('assets/{asset}/trips', [\App\Http\Controllers\TripController::class, 'store'])->name('trips.store');
    Route::post('assets/{asset}/fuel', [\App\Http\Controllers\FuelLogController::class, 'store'])->name('fuel.store');
    Route::post('assets/{asset}/incidents', [\App\Http\Controllers\IncidentController::class, 'store'])->name('incidents.store');
    Route::post('incidents/{incident}/close', [\App\Http\Controllers\IncidentController::class, 'close'])->name('incidents.close');
    Route::post('assets/{asset}/documents', [\App\Http\Controllers\DocumentController::class, 'store'])->name('documents.store');
    Route::get('documents/{document}', [\App\Http\Controllers\DocumentController::class, 'download'])->name('documents.download');
    Route::delete('documents/{document}', [\App\Http\Controllers\DocumentController::class, 'destroy'])->name('documents.destroy');

    // Phase 2 – ICT
    Route::put('assets/{asset}/ict', [\App\Http\Controllers\IctController::class, 'update'])->name('ict.update');
    Route::post('assets/{asset}/accessories', [\App\Http\Controllers\AccessoryController::class, 'attach'])->name('accessories.attach');
    Route::delete('assets/{asset}/accessories/{child}', [\App\Http\Controllers\AccessoryController::class, 'detach'])->name('accessories.detach');
    Route::post('wipes/{wipe}/complete', [\App\Http\Controllers\DataWipeController::class, 'complete'])->name('wipes.complete');
    Route::resource('licenses', \App\Http\Controllers\LicenseController::class)->except('destroy');
    Route::post('licenses/{license}/seats', [\App\Http\Controllers\LicenseSeatController::class, 'assign'])->name('licenses.seats.assign');
    Route::post('assets/{asset}/licences', [\App\Http\Controllers\LicenseSeatController::class, 'assignToAsset'])->name('assets.licences');
    Route::delete('seats/{seat}', [\App\Http\Controllers\LicenseSeatController::class, 'release'])->name('seats.release');

    // Phase 2 – Movables & room audits
    Route::post('assets/{asset}/stock', [\App\Http\Controllers\StockController::class, 'store'])->name('stock.store');
    Route::put('assets/{asset}/movable', [\App\Http\Controllers\MovableController::class, 'update'])->name('movable.update');
    Route::get('overdue', [\App\Http\Controllers\OverdueController::class, 'index'])->name('overdue.index');
    Route::get('audits', [\App\Http\Controllers\AuditSessionController::class, 'index'])->name('audits.index');
    Route::get('audits/start/{location}', [\App\Http\Controllers\AuditSessionController::class, 'start'])->name('audits.start');
    Route::get('audits/{session}', [\App\Http\Controllers\AuditSessionController::class, 'show'])->name('audits.show');
    Route::post('audits/{session}/scan', [\App\Http\Controllers\AuditSessionController::class, 'scan'])->name('audits.scan');
    Route::post('audits/{session}/submit', [\App\Http\Controllers\AuditSessionController::class, 'submit'])->name('audits.submit');
    Route::post('audits/{session}/signoff', [\App\Http\Controllers\AuditSessionController::class, 'signoff'])->name('audits.signoff');
    Route::post('audit-items/{item}/flag', [\App\Http\Controllers\AuditItemController::class, 'flag'])->name('audit-items.flag');
    Route::get('locations/{location}/label', [\App\Http\Controllers\LabelController::class, 'room'])->name('locations.label');

    // Phase 3 – Maintenance & repairs
    Route::get('work-orders', [\App\Http\Controllers\WorkOrderController::class, 'index'])->name('work-orders.index');
    Route::get('work-orders/{workOrder}', [\App\Http\Controllers\WorkOrderController::class, 'show'])->name('work-orders.show');
    Route::post('assets/{asset}/work-orders', [\App\Http\Controllers\WorkOrderController::class, 'store'])->name('work-orders.store');
    foreach (['assign', 'start', 'complete', 'cancel', 'cost'] as $act) {
        Route::post("work-orders/{workOrder}/{$act}", [\App\Http\Controllers\WorkOrderController::class, $act])->name("work-orders.{$act}");
    }
    Route::post('assets/{asset}/plans', [\App\Http\Controllers\MaintenancePlanController::class, 'store'])->name('plans.store');
    Route::post('plans/{plan}/toggle', [\App\Http\Controllers\MaintenancePlanController::class, 'toggle'])->name('plans.toggle');

    // Phase 3 – Depreciation, valuation & cost reports
    Route::get('reports/valuation', [\App\Http\Controllers\ReportController::class, 'valuation'])->name('reports.valuation');
    Route::get('reports/total-cost', [\App\Http\Controllers\ReportController::class, 'tco'])->name('reports.tco');

    // Administration (Super Admin only)
    Route::middleware('can:settings.manage')->prefix('admin')->name('admin.')->group(function () {
        Route::resource('users', \App\Http\Controllers\AdminUserController::class)->except(['show', 'destroy']);
        Route::post('users/{user}/toggle', [\App\Http\Controllers\AdminUserController::class, 'toggle'])->name('users.toggle');
        Route::get('permissions', [\App\Http\Controllers\AdminPermissionController::class, 'index'])->name('permissions.index');
        Route::put('permissions', [\App\Http\Controllers\AdminPermissionController::class, 'update'])->name('permissions.update');
        Route::get('security', [\App\Http\Controllers\SecurityController::class, 'index'])->name('security.index');
        Route::put('security', [\App\Http\Controllers\SecurityController::class, 'update'])->name('security.update');
        Route::get('settings', [\App\Http\Controllers\DepreciationRulesController::class, 'index'])->name('settings.index');
        Route::put('settings/general', [\App\Http\Controllers\SettingsController::class, 'update'])->name('settings.general');
        Route::post('settings/categories', [\App\Http\Controllers\DepreciationRulesController::class, 'store'])->name('settings.categories.store');
        Route::put('settings/categories/{category}', [\App\Http\Controllers\DepreciationRulesController::class, 'update'])->name('settings.categories.update');
        Route::get('data', [\App\Http\Controllers\DataController::class, 'index'])->name('data.index');
        Route::post('data/backup', [\App\Http\Controllers\DataController::class, 'backup'])->name('data.backup');
        Route::get('data/backups/{file}', [\App\Http\Controllers\DataController::class, 'download'])->name('data.backup.download');
        Route::get('data/export/{what}', [\App\Http\Controllers\DataController::class, 'export'])->name('data.export');
        Route::post('data/assets/{id}/restore', [\App\Http\Controllers\DataController::class, 'restore'])->name('data.restore');
        Route::delete('data/assets/{id}', [\App\Http\Controllers\DataController::class, 'purge'])->name('data.purge');
    });

    // Phase 3 – Alerts & notifications
    Route::get('notifications', [\App\Http\Controllers\NotificationController::class, 'index'])->name('notifications.index');
    Route::post('notifications/read-all', [\App\Http\Controllers\NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::post('notifications/{id}/read', [\App\Http\Controllers\NotificationController::class, 'read'])->name('notifications.read');
    Route::get('notification-settings', [\App\Http\Controllers\NotificationSettingsController::class, 'edit'])->name('notification-settings.edit');
    Route::put('notification-settings', [\App\Http\Controllers\NotificationSettingsController::class, 'update'])->name('notification-settings.update');

    // Phase 4 – Bulk import of an existing register
    Route::get('imports', [\App\Http\Controllers\ImportController::class, 'index'])->name('imports.index');
    Route::get('imports/template', [\App\Http\Controllers\ImportController::class, 'template'])->name('imports.template');
    Route::post('imports', [\App\Http\Controllers\ImportController::class, 'store'])->name('imports.store');
    Route::get('imports/{batch}', [\App\Http\Controllers\ImportController::class, 'show'])->name('imports.show');
    Route::get('imports/{batch}/mapping', [\App\Http\Controllers\ImportController::class, 'mapping'])->name('imports.mapping');
    Route::post('imports/{batch}/preview', [\App\Http\Controllers\ImportController::class, 'preview'])->name('imports.preview');
    Route::post('imports/{batch}/commit', [\App\Http\Controllers\ImportController::class, 'commit'])->name('imports.commit');
    Route::post('imports/{batch}/undo', [\App\Http\Controllers\ImportController::class, 'undo'])->name('imports.undo');
    Route::get('imports/{batch}/errors', [\App\Http\Controllers\ImportController::class, 'errors'])->name('imports.errors');

    // Resource requests: everyone requests -> Administration/Transport approve -> Procurement buys -> issued
    Route::get('requests', [\App\Http\Controllers\ResourceRequestController::class, 'index'])->name('requests.index');
    Route::get('requests/create', [\App\Http\Controllers\ResourceRequestController::class, 'create'])->name('requests.create');
    Route::post('requests', [\App\Http\Controllers\ResourceRequestController::class, 'store'])->name('requests.store');
    Route::get('requests/{resourceRequest}', [\App\Http\Controllers\ResourceRequestController::class, 'show'])->name('requests.show');
    foreach (['approve', 'reject', 'order', 'receive', 'issue', 'cancel'] as $act) {
        Route::post("requests/{resourceRequest}/{$act}", [\App\Http\Controllers\ResourceRequestController::class, $act])->name("requests.{$act}");
    }

    // Audit trail
    Route::get('audit', [AuditLogController::class, 'index'])->middleware('can:audit.view')->name('audit.index');
});
