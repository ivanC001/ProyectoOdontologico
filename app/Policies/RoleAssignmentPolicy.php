<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Role;
use App\Models\RoleAssignment;
use App\Models\User;

/**
 * Authorization for assigning and revoking roles (ADR 0009).
 *
 * - Nobody changes their own roles.
 * - Anti-escalation: an actor only assigns, and only revokes, roles whose
 *   permissions they hold globally. An administrator who cannot grant the
 *   owner role cannot revoke it either.
 */
class RoleAssignmentPolicy
{
    /**
     * Whether the actor may assign roles to the target at all (shows the
     * assignment form); each role is checked with create().
     */
    public function viewAny(User $user, User $target): bool
    {
        return $user->hasPermission(Permission::RolesAssign) && $user->id !== $target->id;
    }

    public function create(User $user, User $target, Role $role): bool
    {
        return $this->viewAny($user, $target) && $user->hasGlobalPermissions($role->permissionList());
    }

    public function delete(User $user, RoleAssignment $assignment): bool
    {
        return $user->hasPermission(Permission::RolesAssign)
            && $user->id !== $assignment->user_id
            && $user->hasGlobalPermissions($assignment->role->permissionList());
    }
}
