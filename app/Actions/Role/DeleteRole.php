<?php

namespace App\Actions\Role;

use App\Actions\Audit\RecordAuditEvent;
use App\Enums\AuditEvent;
use App\Enums\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Deletes a custom role without assignments (predefined roles are never
 * deleted; a role in use must be revoked first, so access is never removed
 * by accident).
 */
class DeleteRole
{
    public function __construct(private RecordAuditEvent $recordAuditEvent) {}

    public function handle(User $actor, Role $role): void
    {
        if ($role->isSystem()) {
            throw new InvalidArgumentException('Predefined roles cannot be deleted.');
        }

        DB::transaction(function () use ($actor, $role): void {
            $role = Role::query()->lockForUpdate()->findOrFail($role->id);

            if ($role->assignments()->exists()) {
                throw new InvalidArgumentException('A role with assignments cannot be deleted.');
            }

            $this->recordAuditEvent->handle($actor, AuditEvent::RoleDeleted, $role, [
                'name' => $role->name,
                'description' => $role->description,
                'permissions' => array_map(fn (Permission $permission): string => $permission->value, $role->permissionList()),
            ]);

            $role->delete();
        });
    }
}
