<?php

use App\Enums\Permission;
use App\Models\Branch;
use App\Models\Role;
use App\Models\RoleAssignment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

/**
 * Assigns a predefined role (by key) to the user, globally or for a branch.
 */
function assignRole(User $user, string $roleKey, ?Branch $branch = null): User
{
    RoleAssignment::query()->forceCreate([
        'user_id' => $user->id,
        'role_id' => Role::query()->where('key', $roleKey)->valueOrFail('id'),
        'branch_id' => $branch?->id,
    ]);

    $user->forgetPermissions();

    return $user;
}

/**
 * Creates a verified, active user holding a predefined role (by key).
 *
 * @param  array<string, mixed>  $attributes
 */
function userWithRole(string $roleKey, array $attributes = [], ?Branch $branch = null): User
{
    return assignRole(User::factory()->create($attributes), $roleKey, $branch);
}

/**
 * Creates a verified, active user holding a custom role with exactly the
 * given permissions, globally or for a branch.
 *
 * @param  list<Permission>  $permissions
 * @param  array<string, mixed>  $attributes
 */
function userWithPermissions(array $permissions, array $attributes = [], ?Branch $branch = null): User
{
    $role = Role::factory()->withPermissions($permissions)->create();
    $user = User::factory()->create($attributes);

    RoleAssignment::query()->forceCreate([
        'user_id' => $user->id,
        'role_id' => $role->id,
        'branch_id' => $branch?->id,
    ]);

    return $user;
}
