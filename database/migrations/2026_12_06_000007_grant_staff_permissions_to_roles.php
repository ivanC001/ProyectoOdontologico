<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Module 05 permissions (staff.*) for the predefined roles of module 04.
     *
     * Literal values on purpose: a published migration must never change.
     * Remuneration (commissions) is only granted to the roles that need it.
     */
    private const GRANTS = [
        'owner' => [
            'staff.view', 'staff.manage',
            'staff.documents_view', 'staff.documents_manage',
            'staff.commissions_view', 'staff.commissions_manage',
        ],
        'general_admin' => [
            'staff.view', 'staff.manage',
            'staff.documents_view', 'staff.documents_manage',
            'staff.commissions_view', 'staff.commissions_manage',
        ],
        'branch_admin' => [
            'staff.view', 'staff.manage',
            'staff.documents_view', 'staff.documents_manage',
        ],
        'clinical_director' => ['staff.view'],
        'accountant' => ['staff.view', 'staff.commissions_view'],
        'auditor' => ['staff.view', 'staff.commissions_view'],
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
        DB::table('role_permissions')->where('permission', 'like', 'staff.%')->delete();
    }
};
