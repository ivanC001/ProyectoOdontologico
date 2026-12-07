<?php

namespace Database\Factories;

use App\Models\Branch;
use App\Models\Equipment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Fictitious equipment for tests (never real data).
 *
 * @extends Factory<Equipment>
 */
class EquipmentFactory extends Factory
{
    public function definition(): array
    {
        $number = fake()->unique()->numberBetween(1, 9999);

        return [
            'branch_id' => Branch::factory(),
            'code' => 'EQ'.$number,
            'name' => 'Equipo ficticio '.$number,
            'kind' => 'other',
            'serial_number' => null,
            'is_reservable' => false,
        ];
    }

    public function reservable(): static
    {
        return $this->state(fn () => ['is_reservable' => true]);
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}
