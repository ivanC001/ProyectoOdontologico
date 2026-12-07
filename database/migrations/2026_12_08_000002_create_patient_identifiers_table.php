<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Identity documents of a patient (DNI, carné de extranjería, passport).
     *
     * - A document belongs to a single patient in the whole clinic: this is
     *   what makes the patient unique (UNIQUE type + number).
     * - At most one document of each type per patient, and at most one
     *   primary document.
     * - Numbers are stored normalized: upper case, without spaces or hyphens.
     */
    public function up(): void
    {
        Schema::create('patient_identifiers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained()->restrictOnDelete();
            $table->string('type', 10);
            $table->string('number', 20);
            $table->boolean('is_primary')->default(false);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampsTz();
            $table->unique(['type', 'number']);
            $table->unique(['patient_id', 'type']);
        });

        DB::statement('CREATE UNIQUE INDEX patient_identifiers_primary_unique ON patient_identifiers (patient_id) WHERE is_primary');
        DB::statement("ALTER TABLE patient_identifiers ADD CONSTRAINT patient_identifiers_type_check CHECK (type IN ('dni', 'ce', 'passport'))");
        DB::statement("ALTER TABLE patient_identifiers ADD CONSTRAINT patient_identifiers_number_format_check CHECK (number ~ '^[A-Z0-9]{4,20}$' AND (type <> 'dni' OR number ~ '^[0-9]{8}$') AND (type <> 'ce' OR number ~ '^[A-Z0-9]{6,12}$'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('patient_identifiers');
    }
};
