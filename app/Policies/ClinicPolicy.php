<?php

namespace App\Policies;

use App\Models\User;
use App\Policies\Concerns\IdentifiesSystemAdministrators;

/**
 * Authorization for the clinic's general settings (including the general
 * business hours inherited by the branches).
 *
 * TRANSITIONAL: editing is limited to system administrators
 * (SYSTEM_ADMIN_EMAILS) until the roles and permissions module exists.
 */
class ClinicPolicy
{
    use IdentifiesSystemAdministrators;

    /**
     * Any authenticated, verified staff member may view the clinic data
     * (internal information).
     */
    public function view(User $user): bool
    {
        return $user->hasVerifiedEmail();
    }

    /**
     * Only system administrators may create or change the clinic data.
     */
    public function update(User $user): bool
    {
        return $this->isSystemAdministrator($user);
    }
}
