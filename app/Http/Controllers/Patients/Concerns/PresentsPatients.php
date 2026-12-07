<?php

namespace App\Http\Controllers\Patients\Concerns;

use App\Models\Patient;
use App\Models\PatientGuardian;
use App\Models\PatientIdentifier;
use App\Models\PatientPreference;
use Illuminate\Support\Collection;

/**
 * Plain data of patients for the Inertia pages (only what the views need:
 * never photo_path, search_name or ids of the authors).
 */
trait PresentsPatients
{
    /**
     * A row of a list (index, possible duplicates).
     *
     * @return array{id: int, code: string, name: string, document: string|null, birth_date: string, age: int, is_minor: bool, phone: string|null, registered_branch: string|null, is_merged: bool}
     */
    protected function patientSummary(Patient $patient): array
    {
        $today = Patient::today();

        return [
            'id' => $patient->id,
            'code' => $patient->code,
            'name' => $patient->listName(),
            'document' => $patient->primaryIdentifier?->label(),
            'birth_date' => $patient->birth_date->toDateString(),
            'age' => $patient->ageOn($today),
            'is_minor' => $patient->isMinor($today),
            'phone' => $patient->phone,
            'registered_branch' => $patient->registeredBranch?->name,
            'is_merged' => $patient->isMerged(),
        ];
    }

    /**
     * @param  iterable<Patient>  $patients
     * @return list<array<string, mixed>>
     */
    protected function patientSummaries(iterable $patients): array
    {
        return array_values(Collection::make($patients)->map(fn (Patient $patient): array => $this->patientSummary($patient))->all());
    }

    /**
     * @param  array<string, string>  $labels
     * @return list<array{value: string, label: string}>
     */
    protected function options(array $labels): array
    {
        return array_map(
            fn (string $value, string $label): array => ['value' => $value, 'label' => $label],
            array_keys($labels),
            array_values($labels),
        );
    }

    /**
     * Option lists of the patient forms.
     *
     * @return array{documentTypes: list<array{value: string, label: string}>, sexes: list<array{value: string, label: string}>, relationships: list<array{value: string, label: string}>, channels: list<array{value: string, label: string}>}
     */
    protected function patientOptions(): array
    {
        return [
            'documentTypes' => $this->options(PatientIdentifier::TYPES),
            'sexes' => $this->options(Patient::SEXES),
            'relationships' => $this->options(PatientGuardian::RELATIONSHIPS),
            'channels' => $this->options(PatientPreference::CHANNELS),
        ];
    }
}
