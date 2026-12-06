<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\User;

/**
 * Authorization for staff accounts (personal data).
 *
 * Dominance rule: changing an account (data, e-mail, status, invitation)
 * requires holding globally every permission assigned to that account. It
 * prevents taking over an account with more power, for example changing
 * the owner's e-mail and then recovering its password.
 */
class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission(Permission::UsersView);
    }

    public function view(User $user, User $model): bool
    {
        return $user->hasPermission(Permission::UsersView);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission(Permission::UsersManage);
    }

    public function update(User $user, User $model): bool
    {
        return $user->hasPermission(Permission::UsersManage) && $this->dominates($user, $model);
    }

    /**
     * Nobody deactivates (or reactivates) their own account.
     */
    public function changeStatus(User $user, User $model): bool
    {
        return $user->hasPermission(Permission::UsersChangeStatus)
            && $user->id !== $model->id
            && $this->dominates($user, $model);
    }

    /**
     * Invitations can only be re-sent while the account has not been
     * activated by its owner (e-mail not verified yet).
     */
    public function resendInvitation(User $user, User $model): bool
    {
        return $user->hasPermission(Permission::UsersManage)
            && ! $model->hasVerifiedEmail()
            && $this->dominates($user, $model);
    }

    private function dominates(User $user, User $model): bool
    {
        return $user->hasGlobalPermissions($model->assignedPermissions());
    }
}
