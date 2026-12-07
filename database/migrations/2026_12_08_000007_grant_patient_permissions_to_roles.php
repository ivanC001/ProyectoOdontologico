<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Module 07 permissions (patients.*) for the predefined roles of module 04,
     * as approved by the user on 06/12/2026: reception and administrators
     * register and edit; clinical roles and the cashier only consult; only
     * the owner and the general administrator merge duplicates.
     *
     * These permissions cover identification and contact data only; clinical
     * records (module 09 onwards) get their own permissions.
     * Literal values on purpose: a published migration must never change.
     */
    private const GRANTS = [
        'owner' => ['patients.view', 'patients.manage', 'patients.merge'],
        'general_admin' => ['patients.view', 'patients.manage', 'patients.merge'],
        'branch_admin' => ['patients.view', 'patients.manage'],
        'receptionist' => ['patients.view', 'patients.manage'],
        'clinical_director' => ['patients.view'],
        'dentist' => ['patients.view'],
        'specialist' => ['patients.view'],
        'dental_assistant' => ['patients.view'],
        'cashier' => ['patients.view'],
    ];

    public function up(): void
    {
        DB::transaction(function (): void {
            foreach (self::GRANTS as $key => $permissions) {
                $roleId = DB::table('roles')->where('key', $key)->value('id');

                foreach ($permissions as $permission) {
                    DB::table('role_permissions')->insertOrIgnore(['role_id' => $roleId, 'permission' => $permission]);
                }
            }
        });
    }

    public function down(): void
    {
        DB::table('role_permissions')->where('permission', 'like', 'patients.%')->delete();
    }
};
