<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Account administration fields (module 03).
     *
     * - is_active: deactivated accounts cannot sign in; users are never
     *   deleted (traceability of future clinical and financial records).
     * - all_branches: general access to every active branch; otherwise
     *   access is limited to the branches in branch_user.
     * - last_login_at: helps administrators spot unused accounts.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_active')->default(true)->after('password');
            $table->boolean('all_branches')->default(false)->after('is_active');
            $table->timestampTz('last_login_at')->nullable()->after('remember_token');
            $table->foreignId('created_by')->nullable()->after('last_login_at')->constrained('users')->nullOnDelete();

            $table->index('is_active');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('created_by');
            $table->dropIndex(['is_active']);
            $table->dropColumn(['is_active', 'all_branches', 'last_login_at']);
        });
    }
};
