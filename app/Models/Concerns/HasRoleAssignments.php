<?php

namespace App\Models\Concerns;

use App\Enums\Permission;
use App\Models\Branch;
use App\Models\RoleAssignment;
use App\Services\BranchAccess;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Permission resolution for users (ADR 0009). Deny by default:
 *
 * - Only active users with a verified e-mail exercise permissions.
 * - A GLOBAL assignment grants every permission of its role, in every
 *   branch (also inactive ones, as the administration needs).
 * - A BRANCH assignment grants only the branch-scopable permissions of its
 *   role, only for that branch, and only while the branch is active and
 *   accessible to the user (BranchAccess). Global-only permissions in a
 *   branch assignment are ignored.
 * - There is no super-user bypass and no implied permission.
 *
 * Results are computed from the relations loaded on this model instance, so
 * they live for one request. Code that changes assignments must call
 * forgetPermissions() on the instances it keeps using.
 */
trait HasRoleAssignments
{
    /**
     * @return HasMany<RoleAssignment, $this>
     */
    public function roleAssignments(): HasMany
    {
        return $this->hasMany(RoleAssignment::class);
    }

    /**
     * Whether the user holds the permission globally or, for a
     * branch-scopable permission, in the given branch.
     */
    public function hasPermission(Permission $permission, ?Branch $branch = null): bool
    {
        if (! $this->canExercisePermissions()) {
            return false;
        }

        $assignments = $this->loadedRoleAssignments();

        if ($assignments->contains(fn (RoleAssignment $assignment): bool => $assignment->isGlobal()
            && self::assignmentGrants($assignment, $permission))) {
            return true;
        }

        if ($branch === null || ! $permission->isBranchScopable()) {
            return false;
        }

        $grantedInBranch = $assignments->contains(fn (RoleAssignment $assignment): bool => $assignment->branch_id === $branch->id
            && self::assignmentGrants($assignment, $permission));

        // canAccess() reads the branch from the database: it must be active
        // and assigned to the user (or the user has access to all branches).
        return $grantedInBranch && app(BranchAccess::class)->canAccess($this, $branch);
    }

    /**
     * Whether the user effectively holds ALL the given permissions globally.
     * This is the single place of the anti-escalation rule: nobody grants,
     * edits, revokes or manages what they could not grant themselves.
     *
     * @param  iterable<Permission>  $permissions
     */
    public function hasGlobalPermissions(iterable $permissions): bool
    {
        $held = $this->globalPermissions();

        foreach ($permissions as $permission) {
            if (! in_array($permission, $held, true)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Permissions the user effectively holds globally (empty while the
     * account is inactive or unverified).
     *
     * @return list<Permission>
     */
    public function globalPermissions(): array
    {
        if (! $this->canExercisePermissions()) {
            return [];
        }

        return Permission::fromValues($this->loadedRoleAssignments()
            ->filter(fn (RoleAssignment $assignment): bool => $assignment->isGlobal())
            ->flatMap(fn (RoleAssignment $assignment) => $assignment->permissions->pluck('permission')));
    }

    /**
     * Every permission assigned to the user, in any scope and regardless of
     * the account state. Used to protect accounts that hold more than the
     * actor (for example, a pending or inactive owner).
     *
     * @return list<Permission>
     */
    public function assignedPermissions(): array
    {
        return Permission::fromValues($this->loadedRoleAssignments()
            ->flatMap(fn (RoleAssignment $assignment) => $assignment->permissions->pluck('permission')));
    }

    /**
     * Branches where a BRANCH assignment grants the (branch-scopable)
     * permission. It does not check access to those branches: callers
     * intersect it with BranchAccess::accessibleBranches().
     *
     * @return list<int>
     */
    public function branchIdsWithPermission(Permission $permission): array
    {
        if (! $this->canExercisePermissions() || ! $permission->isBranchScopable()) {
            return [];
        }

        return array_values(array_unique($this->loadedRoleAssignments()
            ->filter(fn (RoleAssignment $assignment): bool => ! $assignment->isGlobal()
                && self::assignmentGrants($assignment, $permission))
            ->map(fn (RoleAssignment $assignment): int => (int) $assignment->branch_id)
            ->all()));
    }

    public function canExercisePermissions(): bool
    {
        return $this->is_active && $this->hasVerifiedEmail();
    }

    /**
     * Drops the cached assignments so the next check reads them again.
     */
    public function forgetPermissions(): void
    {
        $this->unsetRelation('roleAssignments');
    }

    /**
     * @return Collection<int, RoleAssignment>
     */
    protected function loadedRoleAssignments(): Collection
    {
        $this->loadMissing('roleAssignments.permissions');

        return $this->roleAssignments;
    }

    private static function assignmentGrants(RoleAssignment $assignment, Permission $permission): bool
    {
        return $assignment->permissions->contains('permission', $permission->value);
    }
}
