<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Module 06 — periods in which a room, a chair or an equipment cannot be
     * booked (maintenance, repair, cleaning…).
     *
     * - Exactly one resource per row (explicit foreign keys, RESTRICT).
     * - Intervals [starts_at, ends_at) in UTC. Active blocks of the same
     *   resource cannot overlap: EXCLUDE constraints with btree_gist (a
     *   trusted extension since PostgreSQL 13, created by the database owner).
     * - Blocks are cancelled, never deleted.
     * - branch_id repeats the resource's branch for scoping and auditing.
     */
    public function up(): void
    {
        DB::statement('CREATE EXTENSION IF NOT EXISTS btree_gist');

        Schema::create('resource_blocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained()->restrictOnDelete();
            $table->foreignId('dental_room_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('dental_chair_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('equipment_id')->nullable()->constrained('equipment')->restrictOnDelete();
            $table->string('kind', 20);
            $table->timestampTz('starts_at');
            $table->timestampTz('ends_at');
            $table->string('reason', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampTz('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampsTz();

            $table->index(['branch_id', 'starts_at']);
        });

        DB::statement('ALTER TABLE resource_blocks ADD CONSTRAINT resource_blocks_single_resource_check CHECK (num_nonnulls(dental_room_id, dental_chair_id, equipment_id) = 1)');
        DB::statement('ALTER TABLE resource_blocks ADD CONSTRAINT resource_blocks_range_check CHECK (ends_at > starts_at)');
        DB::statement("ALTER TABLE resource_blocks ADD CONSTRAINT resource_blocks_kind_check CHECK (kind IN ('maintenance', 'repair', 'cleaning', 'other'))");

        foreach (['dental_room_id', 'dental_chair_id', 'equipment_id'] as $column) {
            DB::statement("ALTER TABLE resource_blocks ADD CONSTRAINT resource_blocks_{$column}_no_overlap EXCLUDE USING gist ({$column} WITH =, tstzrange(starts_at, ends_at, '[)') WITH &&) WHERE ({$column} IS NOT NULL AND cancelled_at IS NULL)");
        }
    }

    public function down(): void
    {
        // The btree_gist extension is kept: other objects may use it.
        Schema::dropIfExists('resource_blocks');
    }
};
