<?php

namespace App\Policies;

use App\Models\Branch;
use App\Models\User;
use App\Policies\Concerns\IdentifiesSystemAdministrators;

/**
 * Authorization for branches.
 *
 * TRANSITIONAL: management is limited to system administrators
 * (SYSTEM_ADMIN_EMAILS) until the roles and permissions module exists.
 * Per-user branch access (branch_user) arrives with the users module.
 */
class BranchPolicy
{
    use IdentifiesSystemAdministrators;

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
        return $this->isSystemAdministrator($user);
    }

    public function update(User $user, Branch $branch): bool
    {
        return $this->isSystemAdministrator($user);
    }

    public function changeStatus(User $user, Branch $branch): bool
    {
        return $this->isSystemAdministrator($user);
    }
}
