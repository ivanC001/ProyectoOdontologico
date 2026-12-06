<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Roles held by each user.
     *
     * - branch_id NULL: global assignment (valid in every branch).
     * - branch_id set: the role only applies in that branch, and only its
     *   branch-scopable permissions (App\Enums\Permission::isBranchScopable).
     * - The same role cannot be assigned twice with the same scope (NULLs
     *   are compared as equal, so a duplicate global assignment is rejected).
     * - A role with assignments cannot be deleted (restrict).
     */
    public function up(): void
    {
        Schema::create('role_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('role_id')->constrained()->restrictOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampsTz();

            $table->index('role_id');
            $table->index('branch_id');
        });

        DB::statement('CREATE UNIQUE INDEX role_assignments_user_role_branch_unique ON role_assignments (user_id, role_id, branch_id) NULLS NOT DISTINCT');
    }

    public function down(): void
    {
        Schema::dropIfExists('role_assignments');
    }
};
