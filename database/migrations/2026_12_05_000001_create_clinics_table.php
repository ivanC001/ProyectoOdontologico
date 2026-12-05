<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * General data of THE clinic (single clinic, multiple branches).
     *
     * The table can hold at most one row: the "singleton" column is always
     * true and unique, enforced by PostgreSQL itself.
     */
    public function up(): void
    {
        Schema::create('clinics', function (Blueprint $table) {
            $table->id();
            $table->boolean('singleton')->default(true)->unique();
            $table->string('legal_name', 200);
            $table->string('trade_name', 120);
            $table->char('ruc', 11)->unique();
            $table->string('fiscal_address', 255);
            $table->char('ubigeo', 6);
            $table->string('phone', 30)->nullable();
            $table->string('email', 255)->nullable();
            $table->string('website', 255)->nullable();
            $table->string('logo_path', 255)->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampsTz();
        });

        DB::statement('ALTER TABLE clinics ADD CONSTRAINT clinics_singleton_check CHECK (singleton = true)');
        DB::statement("ALTER TABLE clinics ADD CONSTRAINT clinics_ruc_format_check CHECK (ruc ~ '^(10|15|16|17|20)[0-9]{9}$')");
        DB::statement("ALTER TABLE clinics ADD CONSTRAINT clinics_ubigeo_format_check CHECK (ubigeo ~ '^(0[1-9]|1[0-9]|2[0-5])[0-9]{4}$')");
        DB::statement("ALTER TABLE clinics ADD CONSTRAINT clinics_legal_name_not_blank_check CHECK (btrim(legal_name) <> '')");
        DB::statement("ALTER TABLE clinics ADD CONSTRAINT clinics_trade_name_not_blank_check CHECK (btrim(trade_name) <> '')");
    }

    public function down(): void
    {
        Schema::dropIfExists('clinics');
    }
};
