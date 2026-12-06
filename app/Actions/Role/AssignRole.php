<?php

namespace App\Actions\Role;

use App\Actions\Audit\RecordAuditEvent;
use App\Enums\AuditEvent;
use App\Models\Branch;
use App\Models\Role;
use App\Models\RoleAssignment;
use App\Models\User;
use App\Services\BranchAccess;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Assigns a role to a user, globally ($branch null) or for one branch.
 *
 * - Nobody assigns roles to themselves, and only roles whose permissions the
 *   actor holds globally (anti-escalation; RoleAssignmentPolicy checks it
 *   first).
 * - A branch assignment requires the branch to be active and accessible to
 *   the user now. Roles without branch-scopable permissions may be
 *   assigned per branch (their permissions will arrive with later modules).
 */
class AssignRole
{
    public function __construct(private RecordAuditEvent $recordAuditEvent) {}

    public function handle(User $actor, User $user, Role $role, ?Branch $branch = null): RoleAssignment
    {
        if ($actor->id === $user->id) {
            throw new InvalidArgumentException('Nobody can assign roles to themselves.');
        }

        if (! $actor->hasGlobalPermissions($role->permissionList())) {
            throw new InvalidArgumentException('Only roles whose permissions the actor holds globally can be assigned.');
        }

        if ($branch !== null && (! $branch->is_active || ! app(BranchAccess::class)->canAccess($user, $branch))) {
            throw new InvalidArgumentException('Branch roles require an active branch accessible to the user.');
        }

        return DB::transaction(function () use ($actor, $user, $role, $branch): RoleAssignment {
            $assignment = new RoleAssignment;
            $assignment->forceFill([
                'user_id' => $user->id,
                'role_id' => $role->id,
                'branch_id' => $branch?->id,
                'assigned_by' => $actor->id,
            ])->save();

            $this->recordAuditEvent->handle($actor, AuditEvent::RoleAssigned, $user, [], [
                'role_id' => $role->id,
                'role' => $role->name,
                'scope' => $branch === null ? 'global' : 'branch',
            ], $branch);

            $user->forgetPermissions();

            return $assignment;
        });
    }
}
