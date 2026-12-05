<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

test('tests run on the dedicated PostgreSQL testing database', function () {
    expect(DB::connection()->getDriverName())->toBe('pgsql')
        ->and(DB::connection()->getDatabaseName())->toBe('odontologia_testing')
        ->and(DB::connection()->getDatabaseName())->not->toBe('odontologia');
});

test('the application connects without superuser privileges', function () {
    $role = DB::selectOne('select rolsuper, rolcreatedb, rolcreaterole from pg_roles where rolname = current_user');

    expect($role->rolsuper)->toBeFalse()
        ->and($role->rolcreatedb)->toBeFalse()
        ->and($role->rolcreaterole)->toBeFalse();
});

test('the initial migrations create the infrastructure tables', function () {
    foreach (['users', 'password_reset_tokens', 'sessions', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs', 'passkeys'] as $table) {
        expect(Schema::hasTable($table))->toBeTrue("Missing table [{$table}]");
    }
});

test('every timestamp column stores instants with time zone', function () {
    // Framework queue tables (jobs, job_batches) use integer Unix timestamps
    // by design; every real timestamp column must be timestamptz.
    $types = collect(DB::select(
        "select table_name || '.' || column_name as col, data_type
         from information_schema.columns
         where table_schema = 'public' and data_type like 'timestamp%'"
    ))->pluck('data_type', 'col');

    expect($types->keys())->toContain('users.created_at', 'users.email_verified_at', 'failed_jobs.failed_at');

    foreach ($types as $column => $type) {
        expect($type)->toBe('timestamp with time zone', "Column [{$column}] must be timestamptz");
    }
});

test('no multi-tenant structures exist', function () {
    $tenantColumns = DB::select(
        "select table_name, column_name from information_schema.columns
         where table_schema = 'public' and column_name in ('tenant_id', 'organization_id')"
    );

    expect($tenantColumns)->toBeEmpty()
        ->and(Schema::hasTable('tenants'))->toBeFalse()
        ->and(Schema::hasTable('organizations'))->toBeFalse();
});
