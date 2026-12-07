<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Trace of every merge of a duplicate patient into another one.
     *
     * - The duplicate (source) is kept, marked as merged; its documents,
     *   contacts, representatives and preferences move to the target.
     * - moved lists the ids of the rows that changed patient; filled lists
     *   the target fields that were empty and took the duplicate's value.
     * - Rows are never updated: the application only inserts them.
     */
    public function up(): void
    {
        Schema::create('patient_merge_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('source_patient_id')->unique()->constrained('patients')->restrictOnDelete();
            $table->foreignId('target_patient_id')->index()->constrained('patients')->restrictOnDelete();
            $table->foreignId('branch_id')->constrained()->restrictOnDelete();
            $table->foreignId('performed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('reason', 500);
            $table->jsonb('moved');
            $table->jsonb('filled');
            $table->timestampTz('occurred_at');
        });

        DB::statement("ALTER TABLE patient_merge_records ADD CONSTRAINT patient_merge_records_values_check CHECK (source_patient_id <> target_patient_id AND btrim(reason) <> '')");
    }

    public function down(): void
    {
        Schema::dropIfExists('patient_merge_records');
    }
};
