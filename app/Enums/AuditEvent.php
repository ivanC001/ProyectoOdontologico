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

    // Module 05 — staff. Values hold identifiers and dates only: never
    // document numbers, absence reasons, document titles or percentages.
    case StaffEmployeeCreated = 'staff.employee_created';
    case StaffEmployeeUpdated = 'staff.employee_updated';
    case StaffEmployeeStatusChanged = 'staff.employee_status_changed';
    case StaffSpecialtySaved = 'staff.specialty_saved';
    case StaffScheduleUpdated = 'staff.schedule_updated';
    case StaffAbsenceRecorded = 'staff.absence_recorded';
    case StaffAbsenceCancelled = 'staff.absence_cancelled';
    case StaffDocumentUploaded = 'staff.document_uploaded';
    case StaffDocumentDownloaded = 'staff.document_downloaded';
    case StaffDocumentArchived = 'staff.document_archived';
    case StaffCommissionSet = 'staff.commission_set';
    case StaffCommissionEnded = 'staff.commission_ended';

    // Module 06 — rooms, chairs and equipment.
    case ResourceRoomCreated = 'resources.room_created';
    case ResourceRoomUpdated = 'resources.room_updated';
    case ResourceRoomStatusChanged = 'resources.room_status_changed';
    case ResourceChairCreated = 'resources.chair_created';
    case ResourceChairUpdated = 'resources.chair_updated';
    case ResourceChairStatusChanged = 'resources.chair_status_changed';
    case ResourceEquipmentCreated = 'resources.equipment_created';
    case ResourceEquipmentUpdated = 'resources.equipment_updated';
    case ResourceEquipmentStatusChanged = 'resources.equipment_status_changed';
    case ResourceBlockCreated = 'resources.block_created';
    case ResourceBlockCancelled = 'resources.block_cancelled';
    case ResourceMaintenanceRecorded = 'resources.maintenance_recorded';

    // Module 07 — patients. The audit viewer is open to roles without patient
    // permissions, so values hold codes, ids, document TYPES and the names of
    // the changed fields only: never names, document numbers or contact data.
    case PatientCreated = 'patients.created';
    case PatientUpdated = 'patients.updated';
    case PatientIdentifierSaved = 'patients.identifier_saved';
    case PatientIdentifierRemoved = 'patients.identifier_removed';
    case PatientContactSaved = 'patients.contact_saved';
    case PatientContactRemoved = 'patients.contact_removed';
    case PatientGuardianSaved = 'patients.guardian_saved';
    case PatientGuardianRemoved = 'patients.guardian_removed';
    case PatientPreferencesUpdated = 'patients.preferences_updated';
    case PatientPhotoChanged = 'patients.photo_changed';
    case PatientMerged = 'patients.merged';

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
            self::StaffEmployeeCreated => 'Ficha de personal creada',
            self::StaffEmployeeUpdated => 'Ficha de personal actualizada',
            self::StaffEmployeeStatusChanged => 'Estado de ficha de personal cambiado',
            self::StaffSpecialtySaved => 'Especialidad guardada',
            self::StaffScheduleUpdated => 'Horario profesional actualizado',
            self::StaffAbsenceRecorded => 'Ausencia registrada',
            self::StaffAbsenceCancelled => 'Ausencia cancelada',
            self::StaffDocumentUploaded => 'Documento del personal cargado',
            self::StaffDocumentDownloaded => 'Documento del personal descargado',
            self::StaffDocumentArchived => 'Documento del personal archivado',
            self::StaffCommissionSet => 'Comisión registrada',
            self::StaffCommissionEnded => 'Comisión cerrada',
            self::ResourceRoomCreated => 'Consultorio creado',
            self::ResourceRoomUpdated => 'Consultorio actualizado',
            self::ResourceRoomStatusChanged => 'Estado de consultorio cambiado',
            self::ResourceChairCreated => 'Sillón creado',
            self::ResourceChairUpdated => 'Sillón actualizado',
            self::ResourceChairStatusChanged => 'Estado de sillón cambiado',
            self::ResourceEquipmentCreated => 'Equipo creado',
            self::ResourceEquipmentUpdated => 'Equipo actualizado',
            self::ResourceEquipmentStatusChanged => 'Estado de equipo cambiado',
            self::ResourceBlockCreated => 'Bloqueo registrado',
            self::ResourceBlockCancelled => 'Bloqueo cancelado',
            self::ResourceMaintenanceRecorded => 'Mantenimiento registrado',
            self::PatientCreated => 'Paciente registrado',
            self::PatientUpdated => 'Paciente actualizado',
            self::PatientIdentifierSaved => 'Documento de paciente guardado',
            self::PatientIdentifierRemoved => 'Documento de paciente eliminado',
            self::PatientContactSaved => 'Contacto de paciente guardado',
            self::PatientContactRemoved => 'Contacto de paciente eliminado',
            self::PatientGuardianSaved => 'Representante de paciente guardado',
            self::PatientGuardianRemoved => 'Representante de paciente eliminado',
            self::PatientPreferencesUpdated => 'Preferencias de paciente actualizadas',
            self::PatientPhotoChanged => 'Foto de paciente cambiada',
            self::PatientMerged => 'Pacientes fusionados',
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
