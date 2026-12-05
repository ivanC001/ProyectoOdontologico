<?php

namespace Database\Factories;

use App\Models\Branch;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Fictitious branch data for tests (never real data).
 *
 * @extends Factory<Branch>
 */
class BranchFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => 'SUC-'.fake()->unique()->numerify('###'),
            'name' => 'Sede '.fake()->unique()->city(),
            'address' => 'Jr. Ejemplo '.fake()->buildingNumber(),
            'ubigeo' => '150101',
            'phone' => '01 '.fake()->numerify('### ####'),
            'email' => fake()->unique()->safeEmail(),
            'uses_clinic_schedule' => true,
        ];
    }

    public function main(): static
    {
        return $this->state(fn () => ['is_main' => true, 'is_active' => true]);
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}
