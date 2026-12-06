<?php

namespace App\Enums;

/**
 * Events recorded in the audit log (audit_logs.event). Values are stored, so
 * they must never be renamed without a data migration.
 */
enum AuditEvent: string
{
    case ClinicUpdated = 'clinic.updated';
    case ClinicScheduleUpdated = 'clinic.schedule_updated';

    case BranchCreated = 'branch.created';
    case BranchUpdated = 'branch.updated';
    case BranchStatusChanged = 'branch.status_changed';
    case BranchScheduleCopied = 'branch.schedule_copied';

    case UserCreated = 'user.created';
    case UserInvited = 'user.invited';
    case UserUpdated = 'user.updated';
    case UserStatusChanged = 'user.status_changed';
    case UserInvitationResent = 'user.invitation_resent';

    case RoleCreated = 'role.created';
    case RoleUpdated = 'role.updated';
    case RoleDeleted = 'role.deleted';
    case RoleAssigned = 'role.assigned';
    case RoleRevoked = 'role.revoked';

    public function label(): string
    {
        return match ($this) {
            self::ClinicUpdated => 'Clínica actualizada',
            self::ClinicScheduleUpdated => 'Horario general actualizado',
            self::BranchCreated => 'Sucursal creada',
            self::BranchUpdated => 'Sucursal actualizada',
            self::BranchStatusChanged => 'Estado de sucursal cambiado',
            self::BranchScheduleCopied => 'Horario de sucursal copiado',
            self::UserCreated => 'Cuenta creada (consola)',
            self::UserInvited => 'Cuenta invitada',
            self::UserUpdated => 'Cuenta actualizada',
            self::UserStatusChanged => 'Estado de cuenta cambiado',
            self::UserInvitationResent => 'Invitación reenviada',
            self::RoleCreated => 'Rol creado',
            self::RoleUpdated => 'Rol actualizado',
            self::RoleDeleted => 'Rol eliminado',
            self::RoleAssigned => 'Rol asignado',
            self::RoleRevoked => 'Rol revocado',
        };
    }

    /**
     * The events as plain data for the audit viewer's filter.
     *
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $event): array => ['value' => $event->value, 'label' => $event->label()],
            self::cases(),
        );
    }
}
