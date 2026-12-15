<?php

namespace App\Policies;

use App\Models\Asset;
use App\Models\User;

class AssetPolicy
{
    // super-admin is handled by Gate::before in AppServiceProvider

    private function sees(User $u, Asset $a): bool
    {
        return Asset::visibleTo($u)->whereKey($a->id)->exists();
    }

    public function viewAny(User $u): bool { return $u->can('assets.view'); }
    public function view(User $u, Asset $a): bool { return $u->can('assets.view') && $this->sees($u, $a); }
    public function create(User $u): bool { return $u->can('assets.create'); }
    public function update(User $u, Asset $a): bool { return $u->can('assets.update') && $this->sees($u, $a); }
    public function delete(User $u, Asset $a): bool { return $u->can('assets.delete'); }
    public function checkout(User $u, Asset $a): bool { return $u->can('assets.checkout') && $this->sees($u, $a); }
    public function status(User $u, Asset $a): bool { return $u->can('assets.status') && $this->sees($u, $a); }
    public function label(User $u, Asset $a): bool { return $u->can('labels.print') && $this->sees($u, $a); }

    // ---- Phase 2: fleet & compliance vault ----
    public function fleet(User $u, Asset $a): bool { return $u->can('fleet.manage') && $this->sees($u, $a) && $a->category->kind === 'vehicle'; }
    public function logTrip(User $u, Asset $a): bool { return $u->can('trips.log') && $this->sees($u, $a) && $a->category->kind === 'vehicle'; }
    public function documents(User $u, Asset $a): bool { return $u->can('documents.manage') && $this->sees($u, $a); }

    // ---- Phase 2: ICT ----
    public function ict(User $u, Asset $a): bool { return $u->can('ict.manage') && $this->sees($u, $a) && $a->category->kind === 'ict'; }
    public function wipe(User $u, Asset $a): bool { return $u->can('ict.wipe') && $this->sees($u, $a) && $a->category->kind === 'ict'; }

    // ---- Phase 2: movables ----
    public function stock(User $u, Asset $a): bool { return $u->can('stock.manage') && $this->sees($u, $a) && $a->category->kind === 'movable'; }

    // ---- Phase 3: maintenance ----
    public function ticket(User $u, Asset $a): bool { return $u->can('tickets.create') && $this->sees($u, $a); }
    public function schedule(User $u, Asset $a): bool { return $u->can('maintenance.schedule') && $this->sees($u, $a); }
}
