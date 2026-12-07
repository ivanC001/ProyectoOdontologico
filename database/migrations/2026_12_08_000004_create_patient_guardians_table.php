<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Legal representatives of a patient (minors, or adults who need one).
     *
     * - The document is optional, but type and number go together and follow
     *   the same formats as patient_identifiers. It is not unique: a person
     *   can represent several patients.
     * - At most one primary representative per patient.
     * - Registering a representative does not validate legal representation:
     *   consents (module 13) and the patient portal (module 21) will.
     */
    public function up(): void
    {
        Schema::create('patient_guardians', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->index()->constrained()->restrictOnDelete();
            $table->string('name', 120);
            $table->string('relationship', 20);
            $table->string('document_type', 10)->nullable();
            $table->string('document_number', 20)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('email')->nullable();
            $table->boolean('is_primary')->default(false);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampsTz();
        });

        DB::statement('CREATE UNIQUE INDEX patient_guardians_primary_unique ON patient_guardians (patient_id) WHERE is_primary');
        DB::statement("ALTER TABLE patient_guardians ADD CONSTRAINT patient_guardians_name_check CHECK (btrim(name) <> '')");
        DB::statement("ALTER TABLE patient_guardians ADD CONSTRAINT patient_guardians_relationship_check CHECK (relationship IN ('mother', 'father', 'legal_guardian', 'other'))");
        DB::statement("ALTER TABLE patient_guardians ADD CONSTRAINT patient_guardians_document_check CHECK ((document_type IS NULL) = (document_number IS NULL) AND (document_type IS NULL OR (document_type IN ('dni', 'ce', 'passport') AND document_number ~ '^[A-Z0-9]{4,20}$' AND (document_type <> 'dni' OR document_number ~ '^[0-9]{8}$') AND (document_type <> 'ce' OR document_number ~ '^[A-Z0-9]{6,12}$'))))");
    }

    public function down(): void
    {
        Schema::dropIfExists('patient_guardians');
    }
};
