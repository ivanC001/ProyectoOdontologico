<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Module 06 — consulting rooms of each branch (ADR 0012).
     *
     * - Code and name are unique within the branch (names regardless of case).
     * - Rooms are deactivated, never deleted: future appointments will
     *   reference them.
     */
    public function up(): void
    {
        Schema::create('dental_rooms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained()->restrictOnDelete();
            $table->string('code', 10);
            $table->string('name', 80);
            $table->string('description', 255)->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampsTz();

            $table->unique(['branch_id', 'code']);
            $table->index(['branch_id', 'is_active']);
        });

        DB::statement('CREATE UNIQUE INDEX dental_rooms_branch_name_lower_unique ON dental_rooms (branch_id, lower(name))');
        DB::statement("ALTER TABLE dental_rooms ADD CONSTRAINT dental_rooms_code_format_check CHECK (code ~ '^[A-Z0-9][A-Z0-9-]{0,9}$')");
        DB::statement("ALTER TABLE dental_rooms ADD CONSTRAINT dental_rooms_name_not_blank_check CHECK (btrim(name) <> '')");
    }

    public function down(): void
    {
        Schema::dropIfExists('dental_rooms');
    }
};
