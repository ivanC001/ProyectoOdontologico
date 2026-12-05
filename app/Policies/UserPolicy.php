<?php

namespace App\Policies;

use App\Models\User;
use App\Policies\Concerns\IdentifiesSystemAdministrators;

/**
 * Authorization for staff accounts (personal data: administrators only).
 *
 * TRANSITIONAL: limited to system administrators (SYSTEM_ADMIN_EMAILS)
 * until the roles and permissions module exists (ADR 0007).
 */
class UserPolicy
{
    use IdentifiesSystemAdministrators;

    public function viewAny(User $user): bool
    {
        return $this->isSystemAdministrator($user);
    }

    public function view(User $user, User $model): bool
    {
        return $this->isSystemAdministrator($user);
    }

    public function create(User $user): bool
    {
        return $this->isSystemAdministrator($user);
    }

    public function update(User $user, User $model): bool
    {
        return $this->isSystemAdministrator($user);
    }

    /**
     * Administrators cannot deactivate (or reactivate) their own account.
     */
    public function changeStatus(User $user, User $model): bool
    {
        return $this->isSystemAdministrator($user) && $user->id !== $model->id;
    }

    /**
     * Invitations can only be re-sent while the account has not been
     * activated by its owner (e-mail not verified yet).
     */
    public function resendInvitation(User $user, User $model): bool
    {
        return $this->isSystemAdministrator($user) && ! $model->hasVerifiedEmail();
    }
}
