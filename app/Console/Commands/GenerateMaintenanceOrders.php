<?php

namespace App\Console\Commands;

use App\Models\MaintenancePlan;
use App\Models\WorkOrder;
use Illuminate\Console\Command;

/** Nightly scheduler: raises a preventive work order for every plan that is due soon or overdue and has none open. */
class GenerateMaintenanceOrders extends Command
{
    protected $signature = 'maintenance:generate';
    protected $description = 'Create preventive-maintenance work orders for plans that are due';

    public function handle(): int
    {
        $made = 0;
        MaintenancePlan::with('asset.vehicle')->where('active', true)->each(function (MaintenancePlan $plan) use (&$made) {
            if (! in_array($plan->status(), ['due_soon', 'overdue'], true)) {
                return;
            }
            if ($plan->workOrders()->whereIn('status', ['open', 'in_progress'])->exists()) {
                return;
            }
            WorkOrder::create([
                'asset_id' => $plan->asset_id, 'plan_id' => $plan->id, 'kind' => 'preventive',
                'title' => 'Preventive: '.$plan->title, 'description' => 'Auto-generated: '.$plan->dueText().'.',
                'priority' => $plan->status() === 'overdue' ? 'high' : 'normal', 'reported_by' => $plan->created_by,
            ]);
            $made++;
        });

        $this->info("Created {$made} work order(s).");
        return self::SUCCESS;
    }
}
