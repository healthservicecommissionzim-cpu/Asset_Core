<?php

namespace App\Services;

use App\Enums\AssetStatus;
use App\Models\Asset;
use App\Models\User;
use App\Models\WorkOrder;
use DomainException;
use Illuminate\Support\Facades\DB;

class MaintenanceService
{
    /** Starting work puts an In Stock asset In Maintenance (deployed assets stay with their holder). */
    public function start(WorkOrder $wo, User $by): void
    {
        DB::transaction(function () use ($wo, $by) {
            $wo = WorkOrder::whereKey($wo->id)->lockForUpdate()->firstOrFail();
            if ($wo->status !== 'open') {
                throw new DomainException('Only an open work order can be started.');
            }
            $asset = Asset::whereKey($wo->asset_id)->lockForUpdate()->firstOrFail();
            $moved = false;
            if ($asset->status === AssetStatus::InStock) {
                $asset->forceFill(['status' => AssetStatus::InMaintenance])->save();
                $moved = true;
            }
            $wo->update(['status' => 'in_progress', 'started_at' => now(), 'assigned_to' => $wo->assigned_to ?? $by->id, 'moved_asset' => $moved]);
        });
    }

    public function complete(WorkOrder $wo, ?int $usage, ?string $resolution): void
    {
        DB::transaction(function () use ($wo, $usage, $resolution) {
            $wo = WorkOrder::whereKey($wo->id)->lockForUpdate()->firstOrFail();
            if (! $wo->isOpen()) {
                throw new DomainException('This work order is already closed.');
            }
            $plan = $wo->plan;
            if ($plan && $plan->trigger_type === 'usage' && $usage === null && $plan->currentUsage() === null) {
                throw new DomainException('Enter the '.$plan->usage_unit.' reading at completion.');
            }

            $wo->update(['status' => 'completed', 'completed_at' => now(), 'usage_at_completion' => $usage, 'resolution' => $resolution]);
            $this->restoreAsset($wo);

            if ($plan) {
                $reading = $usage ?? $plan->currentUsage();
                $plan->update(['last_done_at' => today(), 'last_done_usage' => $reading]);

                // keep the Phase 2 fleet service counter in step
                $vehicle = $wo->asset->vehicle;
                if ($vehicle && $plan->usage_unit === 'km' && $reading !== null) {
                    $vehicle->update(['last_service_km' => $reading, 'last_service_date' => today(),
                        'odometer_km' => max($vehicle->odometer_km, $reading), 'odometer_updated_at' => now()]);
                }
            }
        });
    }

    public function cancel(WorkOrder $wo): void
    {
        DB::transaction(function () use ($wo) {
            $wo = WorkOrder::whereKey($wo->id)->lockForUpdate()->firstOrFail();
            if (! $wo->isOpen()) {
                throw new DomainException('This work order is already closed.');
            }
            $wo->update(['status' => 'cancelled', 'completed_at' => now()]);
            $this->restoreAsset($wo);
        });
    }

    /** Put the asset back In Stock if we took it out – unless something else (a data-wipe) still holds it. */
    private function restoreAsset(WorkOrder $wo): void
    {
        if (! $wo->moved_asset) {
            return;
        }
        $asset = $wo->asset;
        $otherJobs = WorkOrder::where('asset_id', $asset->id)->where('moved_asset', true)->where('status', 'in_progress')->whereKeyNot($wo->id)->exists();
        if ($asset->status === AssetStatus::InMaintenance && ! $otherJobs && ! $asset->dataWipes()->whereNull('completed_at')->exists()) {
            $asset->forceFill(['status' => AssetStatus::InStock])->save();
        }
    }
}
