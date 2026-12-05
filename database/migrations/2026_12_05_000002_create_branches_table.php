<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Branches of the (single) clinic.
     *
     * - At most one main branch (partial unique index) and it must be active.
     * - Branches are deactivated, never deleted: future operations (visits,
     *   payments, cash, inventory) will reference them.
     * - No clinic_id: the system manages exactly one clinic (ADR 0001).
     */
    public function up(): void
    {
        Schema::create('branches', function (Blueprint $table) {
            $table->id();
            $table->string('code', 10)->unique();
            $table->string('name', 120);
            $table->boolean('is_main')->default(false);
            $table->boolean('is_active')->default(true);
            $table->string('address', 255);
            $table->char('ubigeo', 6);
            $table->string('phone', 30)->nullable();
            $table->string('email', 255)->nullable();
            $table->boolean('uses_clinic_schedule')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampsTz();

            $table->index('is_active');
        });

        DB::statement('CREATE UNIQUE INDEX branches_name_lower_unique ON branches (lower(name))');
        DB::statement('CREATE UNIQUE INDEX branches_single_main_unique ON branches (is_main) WHERE is_main');
        DB::statement("ALTER TABLE branches ADD CONSTRAINT branches_code_format_check CHECK (code ~ '^[A-Z0-9][A-Z0-9-]{0,9}$')");
        DB::statement("ALTER TABLE branches ADD CONSTRAINT branches_ubigeo_format_check CHECK (ubigeo ~ '^(0[1-9]|1[0-9]|2[0-5])[0-9]{4}$')");
        DB::statement("ALTER TABLE branches ADD CONSTRAINT branches_name_not_blank_check CHECK (btrim(name) <> '')");
        DB::statement('ALTER TABLE branches ADD CONSTRAINT branches_main_is_active_check CHECK (NOT is_main OR is_active)');
    }

    public function down(): void
    {
        Schema::dropIfExists('branches');
    }
};
