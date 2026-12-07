<?php

namespace App\Http\Requests\Patients;

use App\Concerns\ContactValidationRules;
use App\Http\Requests\Patients\Concerns\CleansPatientInput;
use App\Http\Requests\Patients\Concerns\ResolvesPatientBranch;
use App\Models\Patient;
use App\Models\PatientIdentifier;
use App\Rules\IdentityDocumentNumber;
use App\Rules\Ubigeo;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Register a patient (optionally with its primary identity document) or
 * update its identification and contact data. Documents of an existing
 * patient are managed separately.
 */
class SavePatientRequest extends FormRequest
{
    use CleansPatientInput;
    use ContactValidationRules;
    use ResolvesPatientBranch;

    public function authorize(): bool
    {
        $patient = $this->patient();

        return $patient === null
            ? ($this->user()?->can('create', Patient::class) ?? false)
            : ($this->user()?->can('update', $patient) ?? false);
    }

    public function patient(): ?Patient
    {
        $patient = $this->route('patient');

        return $patient instanceof Patient ? $patient : null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'given_names' => $this->cleanText('given_names'),
            'paternal_surname' => $this->cleanText('paternal_surname'),
            'maternal_surname' => $this->cleanText('maternal_surname'),
            'sex' => $this->cleanText('sex'),
            'phone' => $this->cleanText('phone'),
            'email' => $this->cleanEmail('email'),
            'address' => $this->cleanText('address'),
            'address_reference' => $this->cleanText('address_reference'),
            'ubigeo' => $this->cleanText('ubigeo'),
            'document_type' => $this->cleanText('document_type'),
            'document_number' => $this->cleanDocumentNumber('document_number'),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $isNew = $this->patient() === null;

        return [
            'given_names' => ['required', 'string', 'max:100', 'regex:'.self::NAME_PATTERN],
            'paternal_surname' => ['required', 'string', 'max:60', 'regex:'.self::NAME_PATTERN],
            'maternal_surname' => ['nullable', 'string', 'max:60', 'regex:'.self::NAME_PATTERN],
            'birth_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:1900-01-01', 'before_or_equal:'.Patient::today()->toDateString()],
            'sex' => ['nullable', Rule::in(array_keys(Patient::SEXES))],
            'phone' => $this->phoneRules(),
            'email' => $this->contactEmailRules(),
            'address' => ['nullable', 'string', 'max:255'],
            'address_reference' => ['nullable', 'string', 'max:255'],
            'ubigeo' => ['nullable', 'string', new Ubigeo],
            'document_type' => $isNew
                ? ['nullable', 'required_with:document_number', Rule::in(array_keys(PatientIdentifier::TYPES))]
                : ['prohibited'],
            'document_number' => $isNew
                ? ['nullable', 'required_with:document_type', 'string', new IdentityDocumentNumber($this->input('document_type')), $this->documentNotTaken()]
                : ['prohibited'],
            'confirm_duplicates' => $isNew ? ['sometimes', 'boolean'] : ['prohibited'],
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
            'given_names' => 'nombres',
            'paternal_surname' => 'apellido paterno',
            'maternal_surname' => 'apellido materno',
            'birth_date' => 'fecha de nacimiento',
            'sex' => 'sexo',
            'phone' => 'teléfono',
            'email' => 'correo electrónico',
            'address' => 'dirección',
            'address_reference' => 'referencia',
            'ubigeo' => 'ubigeo',
            'document_type' => 'tipo de documento',
            'document_number' => 'número de documento',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            ...$this->contactMessages(),
            ...$this->nameMessages('given_names', 'paternal_surname', 'maternal_surname'),
            'birth_date.before_or_equal' => 'La fecha de nacimiento no puede ser posterior a hoy.',
            'birth_date.after_or_equal' => 'La fecha de nacimiento no puede ser anterior a 1900.',
            'document_type.required_with' => 'Elige el tipo de documento.',
            'document_number.required_with' => 'Escribe el número de documento o deja el tipo vacío.',
        ];
    }

    /**
     * @return array{given_names: string, paternal_surname: string, maternal_surname: string|null, birth_date: string, sex: string|null, phone: string|null, email: string|null, address: string|null, address_reference: string|null, ubigeo: string|null}
     */
    public function patientData(): array
    {
        $nullable = fn (string $key): ?string => $this->filled($key) ? $this->string($key)->toString() : null;

        return [
            'given_names' => $this->string('given_names')->toString(),
            'paternal_surname' => $this->string('paternal_surname')->toString(),
            'maternal_surname' => $nullable('maternal_surname'),
            'birth_date' => $this->string('birth_date')->toString(),
            'sex' => $nullable('sex'),
            'phone' => $nullable('phone'),
            'email' => $nullable('email'),
            'address' => $nullable('address'),
            'address_reference' => $nullable('address_reference'),
            'ubigeo' => $nullable('ubigeo'),
        ];
    }

    /**
     * The primary document typed when registering, if any.
     *
     * @return array{type: string, number: string}|null
     */
    public function document(): ?array
    {
        return $this->filled('document_type') && $this->filled('document_number')
            ? ['type' => $this->string('document_type')->toString(), 'number' => $this->string('document_number')->toString()]
            : null;
    }

    private function documentNotTaken(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $existing = PatientIdentifier::query()
                ->with('patient:id,code')
                ->where('type', $this->input('document_type'))
                ->where('number', $value)
                ->first();

            if ($existing !== null) {
                $fail("Este documento ya pertenece al paciente {$existing->patient->code}.");
            }
        };
    }
}
