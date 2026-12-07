<?php

namespace Database\Factories;

use App\Models\Branch;
use App\Models\DentalRoom;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Fictitious consulting rooms for tests (never real data).
 *
 * @extends Factory<DentalRoom>
 */
class DentalRoomFactory extends Factory
{
    public function definition(): array
    {
        $number = fake()->unique()->numberBetween(1, 9999);

        return [
            'branch_id' => Branch::factory(),
            'code' => 'C'.$number,
            'name' => 'Consultorio '.$number,
            'description' => null,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}
