<?php

namespace Database\Factories;

use App\Enums\Permission;
use App\Models\Role;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Fictitious custom roles for tests (never real data). Predefined roles are
 * inserted by a migration; look them up by key instead of creating them.
 *
 * @extends Factory<Role>
 */
class RoleFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'Rol '.fake()->unique()->word().' '.fake()->unique()->numberBetween(1, 99999),
            'description' => 'Rol personalizado de prueba.',
        ];
    }

    /**
     * @param  list<Permission>  $permissions
     */
    public function withPermissions(array $permissions): static
    {
        return $this->afterCreating(fn (Role $role) => $role->syncPermissions($permissions));
    }
}
