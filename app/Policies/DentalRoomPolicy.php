<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\DentalRoom;
use App\Models\User;
use App\Policies\Concerns\AuthorizesBranchResources;

/**
 * Consulting rooms and their chairs, blocks and chair maintenance (module 06).
 */
class DentalRoomPolicy
{
    use AuthorizesBranchResources;

    public function viewAny(User $user): bool
    {
        return $this->holdsAnywhere($user, Permission::ResourcesView, Permission::ResourcesManage);
    }

    public function view(User $user, DentalRoom $room): bool
    {
        return $this->canViewResourcesIn($user, $room->branch);
    }

    /**
     * Creating needs the permission in at least one branch; the request
     * checks it for the chosen branch.
     */
    public function create(User $user): bool
    {
        return $this->holdsAnywhere($user, Permission::ResourcesManage);
    }

    /**
     * Edit the room, its status, its chairs, blocks and chair maintenance.
     */
    public function update(User $user, DentalRoom $room): bool
    {
        return $this->canManageResourcesIn($user, $room->branch);
    }
}
