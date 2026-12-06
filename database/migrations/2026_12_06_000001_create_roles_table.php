<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Roles: named sets of permissions (ADR 0009).
     *
     * - `key` identifies the predefined roles (inserted by a data migration);
     *   custom roles have no key. The owner role (key "owner") can be neither
     *   edited nor deleted.
     * - Names are unique regardless of case.
     */
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('key', 40)->nullable()->unique();
            $table->string('name', 80);
            $table->string('description', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampsTz();
        });

        DB::statement('CREATE UNIQUE INDEX roles_name_lower_unique ON roles (lower(name))');
        DB::statement("ALTER TABLE roles ADD CONSTRAINT roles_key_format_check CHECK (key ~ '^[a-z][a-z_]*$')");
        DB::statement("ALTER TABLE roles ADD CONSTRAINT roles_name_not_blank_check CHECK (btrim(name) <> '')");
    }

    public function down(): void
    {
        Schema::dropIfExists('roles');
    }
};
