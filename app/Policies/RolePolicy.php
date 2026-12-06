<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Role;
use App\Models\User;

/**
 * Authorization for roles (ADR 0009).
 *
 * Anti-escalation: managing a role requires holding globally every
 * permission it grants (before and after the change; the new permissions
 * are checked by SaveRoleRequest). The owner role is immutable and
 * predefined roles cannot be deleted.
 */
class RolePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission(Permission::RolesView);
    }

    public function view(User $user, Role $role): bool
    {
        return $user->hasPermission(Permission::RolesView);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission(Permission::RolesManage);
    }

    public function update(User $user, Role $role): bool
    {
        return $user->hasPermission(Permission::RolesManage)
            && ! $role->isOwner()
            && $user->hasGlobalPermissions($role->permissionList());
    }

    /**
     * Only custom roles are deleted (and only without assignments, checked
     * when deleting so the user gets an explanation).
     */
    public function delete(User $user, Role $role): bool
    {
        return $user->hasPermission(Permission::RolesManage)
            && ! $role->isSystem()
            && $user->hasGlobalPermissions($role->permissionList());
    }
}
