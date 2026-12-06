<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Branch;
use App\Models\User;

/**
 * Authorization for branches.
 *
 * Editing a branch is the only branch-scopable permission so far: a branch
 * administrator assigned for one branch may edit that branch's data and
 * schedule, but not create branches, change their status or choose the
 * main branch (that affects every branch).
 */
class BranchPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasVerifiedEmail();
    }

    public function view(User $user, Branch $branch): bool
    {
        return $user->hasVerifiedEmail();
    }

    public function create(User $user): bool
    {
        return $user->hasPermission(Permission::BranchesCreate);
    }

    public function update(User $user, Branch $branch): bool
    {
        return $user->hasPermission(Permission::BranchesUpdate, $branch);
    }

    public function changeStatus(User $user, Branch $branch): bool
    {
        return $user->hasPermission(Permission::BranchesChangeStatus);
    }

    /**
     * Choosing the main branch demotes the current one, so it requires the
     * edit permission globally.
     */
    public function designateMain(User $user): bool
    {
        return $user->hasPermission(Permission::BranchesUpdate);
    }
}
