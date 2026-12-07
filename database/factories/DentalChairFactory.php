<?php

namespace Database\Factories;

use App\Models\DentalChair;
use App\Models\DentalRoom;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Fictitious dental chairs for tests (never real data).
 *
 * @extends Factory<DentalChair>
 */
class DentalChairFactory extends Factory
{
    public function definition(): array
    {
        $number = fake()->unique()->numberBetween(1, 9999);

        return [
            'dental_room_id' => DentalRoom::factory(),
            'code' => 'S'.$number,
            'name' => 'Sillón '.$number,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}
