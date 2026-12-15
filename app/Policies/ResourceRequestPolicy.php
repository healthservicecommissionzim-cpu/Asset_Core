<?php

namespace App\Policies;

use App\Models\ResourceRequest;
use App\Models\User;

class ResourceRequestPolicy
{
    public function view(User $u, ResourceRequest $r): bool
    {
        return ResourceRequest::visibleTo($u)->whereKey($r->id)->exists();
    }

    /** Administration / Transport approve in their own categories; nobody approves their own request. */
    public function approve(User $u, ResourceRequest $r): bool
    {
        return $u->can('requests.approve') && $r->requested_by !== $u->id && $this->view($u, $r);
    }

    public function procure(User $u, ResourceRequest $r): bool
    {
        return $u->can('requests.procure');
    }

    /** Handing the item over is done by the owners of the resource. */
    public function issue(User $u, ResourceRequest $r): bool
    {
        return $u->can('assets.checkout') && $u->can('requests.approve') && $this->view($u, $r);
    }

    public function cancel(User $u, ResourceRequest $r): bool
    {
        return $r->requested_by === $u->id || ($u->can('requests.approve') && $this->view($u, $r));
    }
}
