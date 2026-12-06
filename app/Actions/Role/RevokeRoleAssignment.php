<?php

namespace App\Actions\Role;

use App\Actions\Audit\RecordAuditEvent;
use App\Enums\AuditEvent;
use App\Models\Role;
use App\Models\RoleAssignment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Revokes a role assignment.
 *
 * - Nobody revokes their own roles, and only roles whose permissions the
 *   actor holds globally (you cannot revoke what you could not grant).
 * - The last active owner keeps the role: the owner role row is locked so
 *   two owners cannot revoke each other at the same time.
 */
class RevokeRoleAssignment
{
    public function __construct(private RecordAuditEvent $recordAuditEvent) {}

    public function handle(User $actor, RoleAssignment $assignment): void
    {
        $user = $assignment->user;
        $role = $assignment->role;

        if ($actor->id === $user->id) {
            throw new InvalidArgumentException('Nobody can revoke their own roles.');
        }

        if (! $actor->hasGlobalPermissions($role->permissionList())) {
            throw new InvalidArgumentException('Only roles whose permissions the actor holds globally can be revoked.');
        }

        DB::transaction(function () use ($actor, $assignment, $user, $role): void {
            Role::lockOwner();

            if (Role::wouldLeaveNoActiveOwner($user, $assignment)) {
                throw new InvalidArgumentException('The last active owner cannot lose the owner role.');
            }

            $this->recordAuditEvent->handle($actor, AuditEvent::RoleRevoked, $user, [
                'role_id' => $role->id,
                'role' => $role->name,
                'scope' => $assignment->isGlobal() ? 'global' : 'branch',
            ], [], $assignment->branch);

            $assignment->delete();
            $user->forgetPermissions();
        });
    }
}
