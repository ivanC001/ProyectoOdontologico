<?php

namespace App\Http\Requests\Patients;

use App\Http\Requests\Patients\Concerns\CleansPatientInput;
use App\Http\Requests\Patients\Concerns\ResolvesPatientBranch;
use App\Models\Patient;
use App\Models\PatientIdentifier;
use App\Rules\IdentityDocumentNumber;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Add or correct an identity document of a patient: one per type and
 * patient, and never one that belongs to another patient.
 */
class SavePatientIdentifierRequest extends FormRequest
{
    use CleansPatientInput;
    use ResolvesPatientBranch;

    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->patient()) ?? false;
    }

    public function patient(): Patient
    {
        $patient = $this->route('patient');

        return $patient instanceof Patient ? $patient : abort(404);
    }

    public function identifier(): ?PatientIdentifier
    {
        $identifier = $this->route('identifier');

        return $identifier instanceof PatientIdentifier ? $identifier : null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'type' => $this->cleanText('type'),
            'number' => $this->cleanDocumentNumber('number'),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'type' => [
                'required',
                Rule::in(array_keys(PatientIdentifier::TYPES)),
                Rule::unique(PatientIdentifier::class)->where('patient_id', $this->patient()->id)->ignore($this->identifier()?->id),
            ],
            'number' => ['required', 'string', new IdentityDocumentNumber($this->input('type')), $this->notTakenByAnotherPatient()],
            'is_primary' => ['boolean'],
        ];
    }

    /**
     * @return array<int, Closure(Validator): void>
     */
    public function after(): array
    {
        return [$this->operationBranchRule()];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'type' => 'tipo de documento',
            'number' => 'número de documento',
            'is_primary' => 'documento principal',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'type.unique' => 'El paciente ya tiene un documento de este tipo. Corrige el existente.',
        ];
    }

    /**
     * @return array{type: string, number: string, is_primary: bool}
     */
    public function identifierData(): array
    {
        return [
            'type' => $this->string('type')->toString(),
            'number' => $this->string('number')->toString(),
            'is_primary' => $this->boolean('is_primary'),
        ];
    }

    private function notTakenByAnotherPatient(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $existing = PatientIdentifier::query()
                ->with('patient:id,code')
                ->where('type', $this->input('type'))
                ->where('number', $value)
                ->when($this->identifier() !== null, fn ($query) => $query->whereKeyNot($this->identifier()->id))
                ->first();

            if ($existing === null) {
                return;
            }

            $fail($existing->patient_id === $this->patient()->id
                ? 'El paciente ya tiene este documento.'
                : "Este documento ya pertenece al paciente {$existing->patient->code}. Si es la misma persona, fusiona los registros.");
        };
    }
}
