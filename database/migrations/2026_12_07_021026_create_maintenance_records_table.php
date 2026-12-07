<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Module 06 — maintenance history of chairs and equipment. Records are
     * immutable (no edition or deletion): a mistake is corrected with a new
     * record. Civil dates are DATE and the optional cost is NUMERIC.
     */
    public function up(): void
    {
        Schema::create('maintenance_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained()->restrictOnDelete();
            $table->foreignId('dental_chair_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('equipment_id')->nullable()->constrained('equipment')->restrictOnDelete();
            $table->string('kind', 20);
            $table->date('performed_on');
            $table->string('description', 1000);
            $table->string('provider', 120)->nullable();
            $table->decimal('cost', 12, 2)->nullable();
            $table->date('next_due_on')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampsTz();

            $table->index(['dental_chair_id', 'performed_on']);
            $table->index(['equipment_id', 'performed_on']);
        });

        DB::statement('ALTER TABLE maintenance_records ADD CONSTRAINT maintenance_records_single_resource_check CHECK (num_nonnulls(dental_chair_id, equipment_id) = 1)');
        DB::statement("ALTER TABLE maintenance_records ADD CONSTRAINT maintenance_records_kind_check CHECK (kind IN ('preventive', 'corrective'))");
        DB::statement('ALTER TABLE maintenance_records ADD CONSTRAINT maintenance_records_cost_check CHECK (cost IS NULL OR cost >= 0)');
        DB::statement('ALTER TABLE maintenance_records ADD CONSTRAINT maintenance_records_due_check CHECK (next_due_on IS NULL OR next_due_on >= performed_on)');
        DB::statement("ALTER TABLE maintenance_records ADD CONSTRAINT maintenance_records_description_not_blank_check CHECK (btrim(description) <> '')");
    }

    public function down(): void
    {
        Schema::dropIfExists('maintenance_records');
    }
};
