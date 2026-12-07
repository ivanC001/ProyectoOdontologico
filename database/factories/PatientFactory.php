<?php

namespace Database\Factories;

use App\Models\Branch;
use App\Models\Patient;
use App\Models\PatientIdentifier;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Fictitious patients for tests (never real data).
 *
 * @extends Factory<Patient>
 */
class PatientFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => Patient::nextCode(),
            'given_names' => fake()->firstName(),
            'paternal_surname' => fake()->lastName(),
            'maternal_surname' => fake()->lastName(),
            'birth_date' => fake()->dateTimeBetween('-70 years', '-20 years')->format('Y-m-d'),
            'registered_branch_id' => Branch::factory(),
        ];
    }

    public function minor(): static
    {
        return $this->state(fn () => ['birth_date' => Patient::today()->subYears(10)->toDateString()]);
    }

    /**
     * Adds a primary identity document.
     */
    public function withDocument(string $type, string $number): static
    {
        return $this->afterCreating(function (Patient $patient) use ($type, $number): void {
            $identifier = new PatientIdentifier;
            $identifier->forceFill(['patient_id' => $patient->id, 'type' => $type, 'number' => $number, 'is_primary' => true])->save();
        });
    }
}
