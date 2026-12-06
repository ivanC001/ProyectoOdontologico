<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Permissions granted by each role.
     *
     * `permission` stores a value of App\Enums\Permission (the catalog lives in
     * code, ADR 0009). The CHECK only enforces the "module.action" format;
     * the application validates the value against the enum and ignores
     * values that are no longer in the catalog.
     */
    public function up(): void
    {
        Schema::create('role_permissions', function (Blueprint $table) {
            $table->foreignId('role_id')->constrained()->cascadeOnDelete();
            $table->string('permission', 100);

            $table->primary(['role_id', 'permission']);
        });

        DB::statement("ALTER TABLE role_permissions ADD CONSTRAINT role_permissions_permission_format_check CHECK (permission ~ '^[a-z][a-z_]*\\.[a-z][a-z_]*$')");
    }

    public function down(): void
    {
        Schema::dropIfExists('role_permissions');
    }
};
