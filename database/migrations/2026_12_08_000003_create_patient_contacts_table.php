<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Contact people of a patient (emergency contacts or other people the
     * clinic may call). The patient's own phone and e-mail live in patients.
     */
    public function up(): void
    {
        Schema::create('patient_contacts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->index()->constrained()->restrictOnDelete();
            $table->string('name', 120);
            $table->string('relationship', 60);
            $table->string('phone', 30);
            $table->boolean('is_emergency')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampsTz();
        });

        DB::statement("ALTER TABLE patient_contacts ADD CONSTRAINT patient_contacts_values_check CHECK (btrim(name) <> '' AND btrim(relationship) <> '' AND btrim(phone) <> '')");
    }

    public function down(): void
    {
        Schema::dropIfExists('patient_contacts');
    }
};
