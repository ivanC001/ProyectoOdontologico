<?php

namespace App\Enums;

/**
 * Catalog of permissions (the single source of truth: there is no
 * `permissions` table, ADR 0009).
 *
 * - Values are stored in role_permissions.permission, so a value must never
 *   be renamed without a data migration.
 * - Every permission is GLOBAL unless isBranchScopable() says otherwise: a
 *   role assigned for one branch only grants its branch-scopable
 *   permissions, and only in that branch.
 * - New modules add their cases here and grant them to the predefined roles
 *   with their own data migration. Administration never implies clinical
 *   access: clinical permissions are always explicit.
 */
enum Permission: string
{
    case ClinicUpdate = 'clinic.update';

    case BranchesCreate = 'branches.create';
    case BranchesUpdate = 'branches.update';
    case BranchesChangeStatus = 'branches.change_status';

    case UsersView = 'users.view';
    case UsersManage = 'users.manage';
    case UsersChangeStatus = 'users.change_status';

    case RolesView = 'roles.view';
    case RolesManage = 'roles.manage';
    case RolesAssign = 'roles.assign';

    case AuditView = 'audit.view';

    /**
     * Short Spanish name shown in the role editor.
     */
    public function label(): string
    {
        return match ($this) {
            self::ClinicUpdate => 'Editar la clínica',
            self::BranchesCreate => 'Crear sucursales',
            self::BranchesUpdate => 'Editar sucursales',
            self::BranchesChangeStatus => 'Activar o desactivar sucursales',
            self::UsersView => 'Ver el personal',
            self::UsersManage => 'Gestionar cuentas del personal',
            self::UsersChangeStatus => 'Activar o desactivar cuentas',
            self::RolesView => 'Ver los roles',
            self::RolesManage => 'Crear y editar roles',
            self::RolesAssign => 'Asignar y revocar roles',
            self::AuditView => 'Ver la auditoría',
        };
    }

    /**
     * Spanish explanation of what the permission allows.
     */
    public function description(): string
    {
        return match ($this) {
            self::ClinicUpdate => 'Datos generales, logo y horario general de la clínica.',
            self::BranchesCreate => 'Registrar nuevas sucursales.',
            self::BranchesUpdate => 'Datos y horario de atención. Asignado por sucursal, solo vale en esa sucursal.',
            self::BranchesChangeStatus => 'Activar o desactivar sucursales (no se eliminan).',
            self::UsersView => 'Listado y ficha de las cuentas del personal.',
            self::UsersManage => 'Invitar, editar y reenviar invitaciones.',
            self::UsersChangeStatus => 'Activar o desactivar cuentas (no se eliminan).',
            self::RolesView => 'Listado y detalle de los roles y sus permisos.',
            self::RolesManage => 'Crear, editar y eliminar roles personalizados.',
            self::RolesAssign => 'Asignar y revocar roles a las cuentas del personal.',
            self::AuditView => 'Consultar el registro de auditoría (solo lectura).',
        };
    }

    /**
     * Spanish name of the module the permission belongs to (groups the
     * checkboxes in the role editor).
     */
    public function module(): string
    {
        return match ($this) {
            self::ClinicUpdate => 'Clínica',
            self::BranchesCreate, self::BranchesUpdate, self::BranchesChangeStatus => 'Sucursales',
            self::UsersView, self::UsersManage, self::UsersChangeStatus => 'Usuarios',
            self::RolesView, self::RolesManage, self::RolesAssign => 'Roles y permisos',
            self::AuditView => 'Auditoría',
        };
    }

    /**
     * Whether a role assigned for a single branch grants this permission in
     * that branch. Global-only permissions are ignored in branch assignments.
     */
    public function isBranchScopable(): bool
    {
        return match ($this) {
            self::BranchesUpdate => true,
            default => false,
        };
    }

    /**
     * Converts stored values to permissions, ignoring unknown ones (for
     * example, a permission removed from the catalog).
     *
     * @param  iterable<string>  $values
     * @return list<self>
     */
    public static function fromValues(iterable $values): array
    {
        $permissions = [];

        foreach ($values as $value) {
            $permission = self::tryFrom($value);

            if ($permission !== null && ! in_array($permission, $permissions, true)) {
                $permissions[] = $permission;
            }
        }

        return $permissions;
    }

    /**
     * The catalog as plain data for the frontend.
     *
     * @return list<array{value: string, label: string, description: string, module: string, branchScopable: bool}>
     */
    public static function catalog(): array
    {
        return array_map(fn (self $permission): array => [
            'value' => $permission->value,
            'label' => $permission->label(),
            'description' => $permission->description(),
            'module' => $permission->module(),
            'branchScopable' => $permission->isBranchScopable(),
        ], self::cases());
    }
}
