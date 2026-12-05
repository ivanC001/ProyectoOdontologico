<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Weekly business hours.
     *
     * branch_id NULL  = general schedule of the clinic (inherited by default).
     * branch_id set   = a branch's own schedule (when it does not inherit).
     *
     * Times are civil local times (America/Lima) without a date, so TIME is
     * used instead of timestamptz. Several intervals per day are allowed
     * (e.g. 09:00-13:00 and 15:00-20:00); overlaps are rejected by the
     * application.
     */
    public function up(): void
    {
        Schema::create('business_hours', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->nullable()->constrained()->cascadeOnDelete();
            $table->smallInteger('weekday'); // ISO-8601: 1 = lunes … 7 = domingo
            $table->time('opens_at', 0);
            $table->time('closes_at', 0);
            $table->timestampsTz();
        });

        DB::statement('ALTER TABLE business_hours ADD CONSTRAINT business_hours_weekday_check CHECK (weekday BETWEEN 1 AND 7)');
        DB::statement('ALTER TABLE business_hours ADD CONSTRAINT business_hours_range_check CHECK (closes_at > opens_at)');
        DB::statement('CREATE UNIQUE INDEX business_hours_owner_start_unique ON business_hours (branch_id, weekday, opens_at) NULLS NOT DISTINCT');
    }

    public function down(): void
    {
        Schema::dropIfExists('business_hours');
    }
};
