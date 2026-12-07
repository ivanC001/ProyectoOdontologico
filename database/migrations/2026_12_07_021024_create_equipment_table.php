<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Module 06 — equipment of each branch. dental_room_id is null for
     * portable equipment; when set, the room belongs to the same branch
     * (enforced by the application). Only reservable equipment can be booked
     * by the future agenda.
     */
    public function up(): void
    {
        Schema::create('equipment', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained()->restrictOnDelete();
            $table->foreignId('dental_room_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('code', 10);
            $table->string('name', 80);
            $table->string('kind', 20);
            $table->string('serial_number', 60)->nullable();
            $table->boolean('is_reservable')->default(false);
            $table->boolean('is_active')->default(true);
            $table->string('notes', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampsTz();

            $table->unique(['branch_id', 'code']);
            $table->index(['branch_id', 'is_active']);
        });

        DB::statement("ALTER TABLE equipment ADD CONSTRAINT equipment_code_format_check CHECK (code ~ '^[A-Z0-9][A-Z0-9-]{0,9}$')");
        DB::statement("ALTER TABLE equipment ADD CONSTRAINT equipment_name_not_blank_check CHECK (btrim(name) <> '')");
        DB::statement("ALTER TABLE equipment ADD CONSTRAINT equipment_kind_check CHECK (kind IN ('imaging', 'sterilization', 'surgical', 'diagnostic', 'other'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('equipment');
    }
};
