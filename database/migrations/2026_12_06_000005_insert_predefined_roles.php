<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Predefined roles of the specification (PROJECT.md §3) and the
     * permissions they get in module 04.
     *
     * - Literal values on purpose (no enum, no models): a published migration
     *   must never change. Later modules grant their permissions to these
     *   roles with their own data migration, looking roles up by key.
     * - The patient role belongs to the patient portal (module 21).
     * - Clinical and operational roles start without permissions; their
     *   modules will add them. Administration never implies clinical access.
     */
    public function up(): void
    {
        $now = now();

        $roles = [
            ['owner', 'Propietario', 'Dirección de la clínica. Tiene todos los permisos administrativos; no se puede editar ni eliminar.'],
            ['general_admin', 'Administrador general', 'Administra la clínica, las sucursales, el personal y la asignación de roles.'],
            ['technical_admin', 'Superadministrador técnico', 'Mantenimiento de las cuentas del personal. Sin acceso clínico ni asignación de roles.'],
            ['branch_admin', 'Administrador de sede', 'Gestiona la sucursal en la que se le asigna.'],
            ['clinical_director', 'Director clínico', 'Dirección clínica de la atención.'],
            ['dentist', 'Odontólogo', 'Atención odontológica de los pacientes.'],
            ['specialist', 'Especialista', 'Atención odontológica especializada.'],
            ['dental_assistant', 'Asistente dental', 'Apoyo clínico delegado y agenda.'],
            ['receptionist', 'Recepcionista', 'Recepción, datos administrativos de pacientes y citas.'],
            ['cashier', 'Cajero', 'Pagos y caja.'],
            ['accountant', 'Contador', 'Información financiera.'],
            ['storekeeper', 'Almacenero', 'Inventario y almacenes.'],
            ['marketing', 'Marketing', 'Comunicaciones y campañas.'],
            ['auditor', 'Auditor', 'Consulta la auditoría, los roles y el personal, sin modificar nada.'],
        ];

        $permissions = [
            'owner' => [
                'clinic.update',
                'branches.create', 'branches.update', 'branches.change_status',
                'users.view', 'users.manage', 'users.change_status',
                'roles.view', 'roles.manage', 'roles.assign',
                'audit.view',
            ],
            'general_admin' => [
                'clinic.update',
                'branches.create', 'branches.update', 'branches.change_status',
                'users.view', 'users.manage', 'users.change_status',
                'roles.view', 'roles.assign',
                'audit.view',
            ],
            'technical_admin' => [
                'users.view', 'users.manage', 'users.change_status',
                'roles.view',
                'audit.view',
            ],
            'branch_admin' => ['branches.update'],
            'auditor' => ['audit.view', 'roles.view', 'users.view'],
        ];

        DB::transaction(function () use ($roles, $permissions, $now): void {
            foreach ($roles as [$key, $name, $description]) {
                $roleId = DB::table('roles')->insertGetId([
                    'key' => $key,
                    'name' => $name,
                    'description' => $description,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                foreach ($permissions[$key] ?? [] as $permission) {
                    DB::table('role_permissions')->insert(['role_id' => $roleId, 'permission' => $permission]);
                }
            }
        });
    }

    public function down(): void
    {
        DB::table('roles')->whereNotNull('key')->delete();
    }
};
