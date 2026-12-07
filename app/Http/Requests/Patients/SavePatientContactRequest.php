<?php

namespace App\Http\Requests\Patients;

use App\Concerns\ContactValidationRules;
use App\Http\Requests\Patients\Concerns\CleansPatientInput;
use App\Http\Requests\Patients\Concerns\ResolvesPatientBranch;
use App\Models\Patient;
use App\Models\PatientContact;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Add or edit a contact person of a patient (up to five).
 */
class SavePatientContactRequest extends FormRequest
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

    public function contact(): ?PatientContact
    {
        $contact = $this->route('contact');

        return $contact instanceof PatientContact ? $contact : null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => $this->cleanText('name'),
            'relationship' => $this->cleanText('relationship'),
            'phone' => $this->cleanText('phone'),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120', 'regex:'.self::NAME_PATTERN],
            'relationship' => ['required', 'string', 'max:60'],
            'phone' => ['required', ...array_slice($this->phoneRules(), 1)],
            'is_emergency' => ['boolean'],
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
                if ($this->contact() === null && $this->patient()->contacts()->count() >= PatientContact::MAX_PER_PATIENT) {
                    $validator->errors()->add('name', 'El paciente ya tiene '.PatientContact::MAX_PER_PATIENT.' contactos. Edita o elimina uno.');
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
            'phone' => 'teléfono',
            'is_emergency' => 'contacto de emergencia',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [...$this->contactMessages(), ...$this->nameMessages('name')];
    }

    /**
     * @return array{name: string, relationship: string, phone: string, is_emergency: bool}
     */
    public function contactData(): array
    {
        return [
            'name' => $this->string('name')->toString(),
            'relationship' => $this->string('relationship')->toString(),
            'phone' => $this->string('phone')->toString(),
            'is_emergency' => $this->boolean('is_emergency'),
        ];
    }
}
