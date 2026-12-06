<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Business audit log (ADR 0010): who changed what, when, from where and
     * in which branch.
     *
     * - Append-only: triggers reject UPDATE, DELETE and TRUNCATE. In
     *   production the application role must also lack those privileges
     *   (see docs/architecture/database.md); the triggers are defence in
     *   depth.
     * - actor_id and branch_id use RESTRICT, not SET NULL: SET NULL is an
     *   UPDATE on this table and the trigger would reject it. Users and
     *   branches are deactivated, never deleted.
     * - subject_type uses the morph map aliases (user, branch, role, clinic).
     * - old_values/new_values only hold whitelisted, changed attributes
     *   (never passwords, tokens or secrets).
     */
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->timestampTz('occurred_at')->useCurrent();
            $table->foreignId('actor_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('event', 60);
            $table->string('subject_type', 40)->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->jsonb('old_values')->nullable();
            $table->jsonb('new_values')->nullable();
            $table->ipAddress('ip')->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->uuid('request_id')->nullable();

            $table->index('occurred_at');
            $table->index(['actor_id', 'id']);
            $table->index(['subject_type', 'subject_id', 'id']);
            $table->index(['event', 'id']);
        });

        DB::statement(<<<'SQL'
            CREATE OR REPLACE FUNCTION audit_logs_reject_changes() RETURNS trigger
            LANGUAGE plpgsql AS $$
            BEGIN
                RAISE EXCEPTION 'audit_logs is append-only (% rejected)', TG_OP;
            END;
            $$
            SQL);

        DB::statement('CREATE TRIGGER audit_logs_reject_update_delete BEFORE UPDATE OR DELETE ON audit_logs FOR EACH ROW EXECUTE FUNCTION audit_logs_reject_changes()');
        DB::statement('CREATE TRIGGER audit_logs_reject_truncate BEFORE TRUNCATE ON audit_logs FOR EACH STATEMENT EXECUTE FUNCTION audit_logs_reject_changes()');
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        DB::statement('DROP FUNCTION IF EXISTS audit_logs_reject_changes()');
    }
};
