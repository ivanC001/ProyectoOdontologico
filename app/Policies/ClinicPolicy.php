<?php

namespace App\Policies;

use App\Models\User;

/**
 * Authorization for the clinic's general settings.
 *
 * TRANSITIONAL: until the roles and permissions module exists, editing is
 * limited to the e-mails listed in config('system.admin_emails')
 * (SYSTEM_ADMIN_EMAILS). Do not replicate this pattern in other modules.
 */
class ClinicPolicy
{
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
        /** @var list<string> $admins */
        $admins = config('system.admin_emails', []);

        return $user->hasVerifiedEmail() && in_array(strtolower($user->email), $admins, true);
    }
}
