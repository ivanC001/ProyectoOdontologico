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

    // Module 05 — staff. "manage" includes "view" in StaffAccess; every staff
    // permission can be granted for a single branch.
    case StaffView = 'staff.view';
    case StaffManage = 'staff.manage';
    case StaffDocumentsView = 'staff.documents_view';
    case StaffDocumentsManage = 'staff.documents_manage';
    case StaffCommissionsView = 'staff.commissions_view';
    case StaffCommissionsManage = 'staff.commissions_manage';

    // Module 06 — rooms, chairs and equipment. "manage" includes "view"; both
    // can be granted for a single branch.
    case ResourcesView = 'resources.view';
    case ResourcesManage = 'resources.manage';

    // Module 07 — patients (identification and contact data, never clinical
    // data). Patients are shared by every branch: holding "view" or "manage"
    // in any accessible branch reaches the whole registry, and changes are
    // made from a branch where the user holds "manage". Merging is global.
    case PatientsView = 'patients.view';
    case PatientsManage = 'patients.manage';
    case PatientsMerge = 'patients.merge';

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
            self::StaffView => 'Ver el personal',
            self::StaffManage => 'Gestionar fichas del personal',
            self::StaffDocumentsView => 'Ver documentos del personal',
            self::StaffDocumentsManage => 'Gestionar documentos del personal',
            self::StaffCommissionsView => 'Ver comisiones',
            self::StaffCommissionsManage => 'Gestionar comisiones',
            self::ResourcesView => 'Ver consultorios y equipos',
            self::ResourcesManage => 'Gestionar consultorios y equipos',
            self::PatientsView => 'Ver pacientes',
            self::PatientsManage => 'Registrar y editar pacientes',
            self::PatientsMerge => 'Fusionar pacientes duplicados',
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
            self::StaffView => 'Directorio y fichas laborales de las sucursales accesibles.',
            self::StaffManage => 'Altas, edición y estado de fichas, horarios, ausencias y especialidades. Incluye ver.',
            self::StaffDocumentsView => 'Consultar y descargar documentos privados del personal.',
            self::StaffDocumentsManage => 'Cargar y archivar documentos del personal. Incluye ver.',
            self::StaffCommissionsView => 'Consultar los porcentajes de comisión vigentes.',
            self::StaffCommissionsManage => 'Registrar y cerrar comisiones. Incluye ver.',
            self::ResourcesView => 'Consultorios, sillones, equipos, bloqueos y mantenimientos de las sucursales accesibles.',
            self::ResourcesManage => 'Crear y editar consultorios, sillones y equipos; registrar bloqueos y mantenimientos. Incluye ver.',
            self::PatientsView => 'Fichas de los pacientes de toda la clínica: identificación, contacto, representantes y preferencias. No incluye datos clínicos.',
            self::PatientsManage => 'Registrar pacientes y editar sus datos, documentos, contactos, representantes, foto y preferencias. Incluye ver.',
            self::PatientsMerge => 'Fusionar un registro duplicado en otro. Solo con asignación global.',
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
            self::StaffView, self::StaffManage,
            self::StaffDocumentsView, self::StaffDocumentsManage,
            self::StaffCommissionsView, self::StaffCommissionsManage => 'Personal',
            self::ResourcesView, self::ResourcesManage => 'Consultorios y equipos',
            self::PatientsView, self::PatientsManage, self::PatientsMerge => 'Pacientes',
        };
    }

    /**
     * Whether a role assigned for a single branch grants this permission in
     * that branch. Global-only permissions are ignored in branch assignments.
     */
    public function isBranchScopable(): bool
    {
        return match ($this) {
            self::BranchesUpdate,
            self::StaffView, self::StaffManage,
            self::StaffDocumentsView, self::StaffDocumentsManage,
            self::StaffCommissionsView, self::StaffCommissionsManage,
            self::ResourcesView, self::ResourcesManage,
            self::PatientsView, self::PatientsManage => true,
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
