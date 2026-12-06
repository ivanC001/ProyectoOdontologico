<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\User;

/**
 * The audit log is read-only for everyone: there is no ability to change or
 * delete entries (the database rejects it too).
 */
class AuditLogPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission(Permission::AuditView);
    }
}
