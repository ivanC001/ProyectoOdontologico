<?php

namespace App\Http\Requests\Patients;

use App\Concerns\ContactValidationRules;
use App\Http\Requests\Patients\Concerns\CleansPatientInput;
use App\Http\Requests\Patients\Concerns\ResolvesPatientBranch;
use App\Models\Patient;
use App\Models\PatientGuardian;
use App\Models\PatientIdentifier;
use App\Rules\IdentityDocumentNumber;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Add or edit a legal representative of a patient (up to four). A phone or
 * an e-mail is required so the clinic can reach them.
 */
class SavePatientGuardianRequest extends FormRequest
{
    use CleansPatientInput;
    use ContactValidationRules;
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

    public function guardian(): ?PatientGuardian
    {
        $guardian = $this->route('guardian');

        return $guardian instanceof PatientGuardian ? $guardian : null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => $this->cleanText('name'),
            'relationship' => $this->cleanText('relationship'),
            'document_type' => $this->cleanText('document_type'),
            'document_number' => $this->cleanDocumentNumber('document_number'),
            'phone' => $this->cleanText('phone'),
            'email' => $this->cleanEmail('email'),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120', 'regex:'.self::NAME_PATTERN],
            'relationship' => ['required', Rule::in(array_keys(PatientGuardian::RELATIONSHIPS))],
            'document_type' => ['nullable', 'required_with:document_number', Rule::in(array_keys(PatientIdentifier::TYPES))],
            'document_number' => ['nullable', 'required_with:document_type', 'string', new IdentityDocumentNumber($this->input('document_type'))],
            'phone' => ['required_without:email', ...$this->phoneRules()],
            'email' => ['required_without:phone', ...$this->contactEmailRules()],
            'is_primary' => ['boolean'],
        ];
    }

    /**
     * @return array<int, Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            $this->operationBranchRule(),
            function (Validator $validator): void {
                if ($this->guardian() === null && $this->patient()->guardians()->count() >= PatientGuardian::MAX_PER_PATIENT) {
                    $validator->errors()->add('name', 'El paciente ya tiene '.PatientGuardian::MAX_PER_PATIENT.' representantes. Edita o elimina uno.');
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'nombre',
            'relationship' => 'relación',
            'document_type' => 'tipo de documento',
            'document_number' => 'número de documento',
            'phone' => 'teléfono',
            'email' => 'correo electrónico',
            'is_primary' => 'representante principal',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            ...$this->contactMessages(),
            ...$this->nameMessages('name'),
            'phone.required_without' => 'Registra un teléfono o un correo del representante.',
            'email.required_without' => 'Registra un teléfono o un correo del representante.',
            'document_type.required_with' => 'Elige el tipo de documento.',
            'document_number.required_with' => 'Escribe el número de documento o deja el tipo vacío.',
        ];
    }

    /**
     * @return array{name: string, relationship: string, document_type: string|null, document_number: string|null, phone: string|null, email: string|null}
     */
    public function guardianData(): array
    {
        $nullable = fn (string $key): ?string => $this->filled($key) ? $this->string($key)->toString() : null;

        return [
            'name' => $this->string('name')->toString(),
            'relationship' => $this->string('relationship')->toString(),
            'document_type' => $nullable('document_type'),
            'document_number' => $nullable('document_number'),
            'phone' => $nullable('phone'),
            'email' => $nullable('email'),
        ];
    }
}
