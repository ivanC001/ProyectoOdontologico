<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Module 05 — staff and dentists (ADR 0011).
     *
     * - Staff records are independent from user accounts: linking an account
     *   grants nothing. Authorization uses the roles and permissions of
     *   module 04 (staff.*); changes go to audit_logs.
     * - Records are deactivated, never deleted; absences are cancelled and
     *   documents archived, keeping their history.
     * - Civil dates are DATE, instants timestamptz and percentages NUMERIC.
     */
    public function up(): void
    {
        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained()->restrictOnDelete();
            $table->string('name', 255);
            $table->string('document_type', 20);
            $table->string('document_number', 30);
            $table->string('job_title', 120);
            $table->string('email')->nullable();
            $table->string('phone', 30)->nullable();
            $table->date('hired_on')->nullable();
            $table->date('ended_on')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->foreignId('created_branch_id')->constrained('branches')->restrictOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampsTz();
            $table->unique(['document_type', 'document_number']);
        });
        Schema::create('branch_employee', function (Blueprint $table) {
            $table->foreignId('employee_id')->constrained()->restrictOnDelete();
            $table->foreignId('branch_id')->constrained()->restrictOnDelete();
            $table->primary(['employee_id', 'branch_id']);
        });
        Schema::create('professionals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->unique()->constrained()->restrictOnDelete();
            $table->string('cop_number', 20)->unique();
            $table->timestampsTz();
        });
        Schema::create('specialties', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->boolean('is_active')->default(true);
            $table->timestampsTz();
        });
        DB::statement('CREATE UNIQUE INDEX specialties_name_unique ON specialties (lower(name))');
        Schema::create('professional_specialty', function (Blueprint $table) {
            $table->foreignId('professional_id')->constrained()->restrictOnDelete();
            $table->foreignId('specialty_id')->constrained()->restrictOnDelete();
            $table->primary(['professional_id', 'specialty_id']);
        });
        Schema::create('professional_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('professional_id')->constrained()->restrictOnDelete();
            $table->foreignId('branch_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('weekday');
            $table->time('opens_at');
            $table->time('closes_at');
            $table->timestampsTz();
            $table->index(['professional_id', 'branch_id', 'weekday']);
        });
        Schema::create('employee_absences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->restrictOnDelete();
            $table->foreignId('branch_id')->constrained()->restrictOnDelete();
            $table->string('kind', 20);
            $table->timestampTz('starts_at');
            $table->timestampTz('ends_at');
            $table->string('reason', 1000)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampTz('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampsTz();
            $table->index(['employee_id', 'starts_at', 'ends_at']);
        });
        Schema::create('employee_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->restrictOnDelete();
            $table->foreignId('branch_id')->constrained()->restrictOnDelete();
            $table->string('title', 160);
            $table->string('path');
            $table->string('mime_type', 100);
            $table->unsignedInteger('size');
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampTz('archived_at')->nullable();
            $table->timestampsTz();
        });
        Schema::create('professional_commissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('professional_id')->constrained()->restrictOnDelete();
            $table->foreignId('branch_id')->constrained()->restrictOnDelete();
            $table->decimal('percentage', 5, 2);
            $table->date('starts_on');
            $table->date('ends_on')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampsTz();
            $table->index(['professional_id', 'branch_id', 'starts_on']);
        });
        DB::statement("ALTER TABLE employees ADD CONSTRAINT employees_document_type_check CHECK (document_type IN ('dni', 'ce', 'passport'))");
        DB::statement('ALTER TABLE employees ADD CONSTRAINT employees_dates_check CHECK (ended_on IS NULL OR hired_on IS NULL OR ended_on >= hired_on)');
        DB::statement('ALTER TABLE professional_schedules ADD CONSTRAINT professional_schedules_range_check CHECK (weekday BETWEEN 1 AND 7 AND closes_at > opens_at)');
        DB::statement("ALTER TABLE employee_absences ADD CONSTRAINT employee_absences_range_kind_check CHECK (ends_at > starts_at AND kind IN ('vacation', 'leave', 'other'))");
        DB::statement('ALTER TABLE professional_commissions ADD CONSTRAINT professional_commissions_range_check CHECK (percentage BETWEEN 0 AND 100 AND (ends_on IS NULL OR ends_on >= starts_on))');
    }

    public function down(): void
    {
        foreach (['professional_commissions', 'employee_documents', 'employee_absences', 'professional_schedules', 'professional_specialty', 'specialties', 'professionals', 'branch_employee', 'employees'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
