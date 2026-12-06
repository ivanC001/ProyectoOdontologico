<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\User;

/**
 * Authorization for the clinic's general settings (including the general
 * business hours inherited by the branches).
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
     * Create or change the clinic data, logo and general schedule.
     */
    public function update(User $user): bool
    {
        return $user->hasPermission(Permission::ClinicUpdate);
    }
}
