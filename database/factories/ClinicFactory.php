<?php

namespace Database\Factories;

use App\Models\Clinic;
use App\Rules\Ruc;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Fictitious clinic data for tests (never real data).
 *
 * @extends Factory<Clinic>
 */
class ClinicFactory extends Factory
{
    public function definition(): array
    {
        $firstTen = '20'.fake()->numerify('########');

        return [
            'legal_name' => 'Clínica Dental '.fake()->lastName().' S.A.C.',
            'trade_name' => 'Sonrisa '.fake()->lastName(),
            'ruc' => $firstTen.Ruc::checkDigit($firstTen),
            'fiscal_address' => 'Av. Ejemplo '.fake()->buildingNumber(),
            'ubigeo' => '150101',
            'phone' => '01 '.fake()->numerify('### ####'),
            'email' => fake()->unique()->safeEmail(),
            'website' => 'https://www.example.com',
        ];
    }
}
