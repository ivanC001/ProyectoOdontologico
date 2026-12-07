<?php

namespace App\Policies\Concerns;

use App\Enums\Permission;
use App\Models\Branch;
use App\Models\User;
use App\Services\BranchAccess;

/**
 * Rooms, chairs and equipment (module 06) belong to a branch: the user needs
 * the permission for that branch (global or branch assignment) AND access
 * to it. "manage" includes "view".
 */
trait AuthorizesBranchResources
{
    protected function canViewResourcesIn(User $user, Branch $branch): bool
    {
        return $this->holdsIn($user, $branch, Permission::ResourcesView, Permission::ResourcesManage);
    }

    protected function canManageResourcesIn(User $user, Branch $branch): bool
    {
        return $this->holdsIn($user, $branch, Permission::ResourcesManage);
    }

    /**
     * Whether the user holds the permission in at least one accessible branch.
     */
    protected function holdsAnywhere(User $user, Permission ...$permissions): bool
    {
        return app(BranchAccess::class)->accessibleBranchesWith($user, ...$permissions)->isNotEmpty();
    }

    private function holdsIn(User $user, Branch $branch, Permission ...$permissions): bool
    {
        if (! app(BranchAccess::class)->canAccess($user, $branch)) {
            return false;
        }

        foreach ($permissions as $permission) {
            if ($user->hasPermission($permission, $branch)) {
                return true;
            }
        }

        return false;
    }
}
