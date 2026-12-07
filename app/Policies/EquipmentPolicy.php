<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Equipment;
use App\Models\User;
use App\Policies\Concerns\AuthorizesBranchResources;

/**
 * Equipment, its blocks and its maintenance (module 06).
 */
class EquipmentPolicy
{
    use AuthorizesBranchResources;

    public function viewAny(User $user): bool
    {
        return $this->holdsAnywhere($user, Permission::ResourcesView, Permission::ResourcesManage);
    }

    public function view(User $user, Equipment $equipment): bool
    {
        return $this->canViewResourcesIn($user, $equipment->branch);
    }

    public function create(User $user): bool
    {
        return $this->holdsAnywhere($user, Permission::ResourcesManage);
    }

    public function update(User $user, Equipment $equipment): bool
    {
        return $this->canManageResourcesIn($user, $equipment->branch);
    }
}
