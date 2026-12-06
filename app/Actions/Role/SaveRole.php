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
 * Creates a custom role or updates a role (ADR 0009).
 *
 * - The owner role is immutable.
 * - Predefined roles keep their name and description (the specification
 *   names them); only their permissions change.
 * - Anti-escalation backstop: the actor must hold globally every permission
 *   the role had and every permission it will have (SaveRoleRequest and
 *   RolePolicy check it first, with explanations).
 */
class SaveRole
{
    public function __construct(private RecordAuditEvent $recordAuditEvent) {}

    /**
     * @param  array{name: string, description: string|null}  $data
     * @param  list<Permission>  $permissions
     */
    public function handle(User $actor, ?Role $role, array $data, array $permissions): Role
    {
        return DB::transaction(function () use ($actor, $role, $data, $permissions): Role {
            $role ??= new Role;
            $isNew = ! $role->exists;

            if ($role->isOwner()) {
                throw new InvalidArgumentException('The owner role cannot be modified.');
            }

            $permissionsBefore = $isNew ? [] : $role->permissionList();

            if (! $actor->hasGlobalPermissions([...$permissionsBefore, ...$permissions])) {
                throw new InvalidArgumentException('Roles can only include permissions the actor holds globally.');
            }

            if (! $role->isSystem()) {
                $role->fill($data);
            }

            $role->updated_by = $actor->id;

            if ($isNew) {
                $role->created_by = $actor->id;
            }

            $role->save();
            $role->syncPermissions($permissions);

            $this->audit($actor, $role, $isNew, $permissionsBefore, $permissions);

            return $role;
        });
    }

    /**
     * @param  list<Permission>  $before
     * @param  list<Permission>  $after
     */
    private function audit(User $actor, Role $role, bool $isNew, array $before, array $after): void
    {
        $values = fn (array $permissions): array => array_map(fn (Permission $permission): string => $permission->value, $permissions);

        [$old, $new] = $isNew
            ? [[], $role->only(['name', 'description'])]
            : RecordAuditEvent::changes($role, ['name', 'description']);

        $added = array_values(array_diff($values($after), $values($before)));
        $removed = array_values(array_diff($values($before), $values($after)));

        if ($isNew) {
            $new['permissions'] = $values($after);
        } elseif ($added !== [] || $removed !== []) {
            $old['permissions'] = $values($before);
            $new['permissions'] = $values($after);
        }

        if ($isNew || $new !== []) {
            $this->recordAuditEvent->handle($actor, $isNew ? AuditEvent::RoleCreated : AuditEvent::RoleUpdated, $role, $old, $new);
        }
    }
}
