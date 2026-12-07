<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Module 06 permissions (resources.*) for the predefined roles of module 04.
     * Literal values on purpose: a published migration must never change.
     * Roles that will book rooms (dentists, assistants) get them with the
     * agenda module.
     */
    private const GRANTS = [
        'owner' => ['resources.view', 'resources.manage'],
        'general_admin' => ['resources.view', 'resources.manage'],
        'branch_admin' => ['resources.view', 'resources.manage'],
        'clinical_director' => ['resources.view'],
        'receptionist' => ['resources.view'],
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
        DB::table('role_permissions')->where('permission', 'like', 'resources.%')->delete();
    }
};
