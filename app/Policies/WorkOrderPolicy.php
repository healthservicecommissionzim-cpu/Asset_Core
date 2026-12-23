<?php

namespace App\Policies;

use App\Models\Asset;
use App\Models\User;
use App\Models\WorkOrder;

class WorkOrderPolicy
{
    public function view(User $u, WorkOrder $w): bool
    {
        return $w->reported_by === $u->id || Asset::visibleTo($u)->whereKey($w->asset_id)->exists();
    }

    /** Assign, start, log costs, complete, cancel. */
    public function manage(User $u, WorkOrder $w): bool
    {
        return $u->can('workorders.manage') && Asset::visibleTo($u)->whereKey($w->asset_id)->exists();
    }
}
