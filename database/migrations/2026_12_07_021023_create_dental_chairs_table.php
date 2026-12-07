<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Module 06 — dental chairs. A chair belongs to one room (and therefore to
     * the room's branch). The room's capacity is its number of active chairs.
     */
    public function up(): void
    {
        Schema::create('dental_chairs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dental_room_id')->constrained()->restrictOnDelete();
            $table->string('code', 10);
            $table->string('name', 80);
            $table->string('notes', 255)->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampsTz();

            $table->unique(['dental_room_id', 'code']);
        });

        DB::statement("ALTER TABLE dental_chairs ADD CONSTRAINT dental_chairs_code_format_check CHECK (code ~ '^[A-Z0-9][A-Z0-9-]{0,9}$')");
        DB::statement("ALTER TABLE dental_chairs ADD CONSTRAINT dental_chairs_name_not_blank_check CHECK (btrim(name) <> '')");
    }

    public function down(): void
    {
        Schema::dropIfExists('dental_chairs');
    }
};
