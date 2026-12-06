<?php

namespace App\Models;

use App\Enums\Permission;
use Carbon\CarbonImmutable;
use Database\Factories\RoleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A named set of permissions (ADR 0009).
 *
 * Predefined roles have a `key`; custom roles do not. The owner role can be
 * neither edited nor deleted.
 *
 * @property int $id
 * @property string|null $key
 * @property string $name
 * @property string|null $description
 * @property int|null $created_by
 * @property int|null $updated_by
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['name', 'description'])]
class Role extends Model
{
    /** @use HasFactory<RoleFactory> */
    use HasFactory;

    public const OWNER = 'owner';

    /**
     * @return HasMany<RolePermission, $this>
     */
    public function permissions(): HasMany
    {
        return $this->hasMany(RolePermission::class);
    }

    /**
     * @return HasMany<RoleAssignment, $this>
     */
    public function assignments(): HasMany
    {
        return $this->hasMany(RoleAssignment::class);
    }

    public function isSystem(): bool
    {
        return $this->key !== null;
    }

    public function isOwner(): bool
    {
        return $this->key === self::OWNER;
    }

    /**
     * Permissions granted by the role (unknown stored values are ignored).
     *
     * @return list<Permission>
     */
    public function permissionList(): array
    {
        return Permission::fromValues($this->permissions->pluck('permission'));
    }

    /**
     * Locks the owner role row until the end of the transaction, so two
     * owners cannot revoke or deactivate each other at the same time.
     */
    public static function lockOwner(): void
    {
        static::query()->where('key', self::OWNER)->lockForUpdate()->first();
    }

    /**
     * Whether removing the user's global owner assignment (the given one, or
     * the whole account when deactivating it) would leave no active,
     * verified user holding the owner role globally. Call it after
     * lockOwner() inside the transaction.
     */
    public static function wouldLeaveNoActiveOwner(User $user, ?RoleAssignment $assignment = null): bool
    {
        // An account that cannot exercise permissions is not an effective
        // owner: removing it does not change the situation.
        if (! $user->canExercisePermissions()) {
            return false;
        }

        $globalOwnerAssignments = fn () => RoleAssignment::query()
            ->whereNull('branch_id')
            ->whereHas('role', fn ($query) => $query->where('key', self::OWNER));

        $isOwner = $globalOwnerAssignments()
            ->where('user_id', $user->id)
            ->when($assignment !== null, fn ($query) => $query->whereKey($assignment?->id))
            ->exists();

        if (! $isOwner) {
            return false;
        }

        return ! $globalOwnerAssignments()
            ->where('user_id', '!=', $user->id)
            ->whereHas('user', fn ($query) => $query->where('is_active', true)->whereNotNull('email_verified_at'))
            ->exists();
    }

    /**
     * Replaces the role's permissions (role_permissions has a composite key,
     * so rows are written with the query builder).
     *
     * @param  list<Permission>  $permissions
     */
    public function syncPermissions(array $permissions): void
    {
        RolePermission::query()->where('role_id', $this->id)->delete();

        RolePermission::query()->insert(array_map(
            fn (Permission $permission): array => ['role_id' => $this->id, 'permission' => $permission->value],
            $permissions,
        ));

        $this->unsetRelation('permissions');
    }
}
