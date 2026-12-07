<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Preferences of a patient (one row per patient, created on first save).
     *
     * - Reminders about the patient's own appointments are on by default;
     *   marketing needs explicit consent, and marketing_consent_at records
     *   when it was given (null while there is no consent).
     * - The communications module (22) will read these values; nothing is
     *   sent from this module.
     */
    public function up(): void
    {
        Schema::create('patient_preferences', function (Blueprint $table) {
            $table->foreignId('patient_id')->primary()->constrained()->restrictOnDelete();
            $table->foreignId('preferred_branch_id')->nullable()->constrained('branches')->restrictOnDelete();
            $table->string('contact_channel', 10)->nullable();
            $table->boolean('accepts_reminders')->default(true);
            $table->boolean('accepts_marketing')->default(false);
            $table->timestampTz('marketing_consent_at')->nullable();
            $table->string('notes', 255)->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampsTz();
        });

        DB::statement("ALTER TABLE patient_preferences ADD CONSTRAINT patient_preferences_channel_check CHECK (contact_channel IS NULL OR contact_channel IN ('phone', 'whatsapp', 'email'))");
        DB::statement('ALTER TABLE patient_preferences ADD CONSTRAINT patient_preferences_marketing_check CHECK (accepts_marketing = (marketing_consent_at IS NOT NULL))');
    }

    public function down(): void
    {
        Schema::dropIfExists('patient_preferences');
    }
};
