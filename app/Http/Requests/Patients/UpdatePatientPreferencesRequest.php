<?php

namespace App\Http\Requests\Patients;

use App\Http\Requests\Patients\Concerns\CleansPatientInput;
use App\Http\Requests\Patients\Concerns\ResolvesPatientBranch;
use App\Models\Branch;
use App\Models\Patient;
use App\Models\PatientPreference;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Preferred branch and contact channel, reminders and marketing consent.
 */
class UpdatePatientPreferencesRequest extends FormRequest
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

    protected function prepareForValidation(): void
    {
        $this->merge([
            'contact_channel' => $this->cleanText('contact_channel'),
            'notes' => $this->cleanText('notes'),
            'preferred_branch_id' => $this->filled('preferred_branch_id') ? $this->input('preferred_branch_id') : null,
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $current = $this->patient()->preference?->preferred_branch_id;

        return [
            // An inactive branch is only kept if it was already the preferred one.
            'preferred_branch_id' => ['nullable', 'integer', Rule::in(Branch::query()
                ->where(fn ($query) => $query->where('is_active', true)->when($current !== null, fn ($query) => $query->orWhere('id', $current)))
                ->pluck('id')->all())],
            'contact_channel' => ['nullable', Rule::in(array_keys(PatientPreference::CHANNELS))],
            'accepts_reminders' => ['boolean'],
            'accepts_marketing' => ['boolean'],
            'notes' => ['nullable', 'string', 'max:255'],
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
                $channel = $this->input('contact_channel');
                $patient = $this->patient();

                if ($channel === 'email' && $patient->email === null) {
                    $validator->errors()->add('contact_channel', 'El paciente no tiene correo registrado.');
                }

                if (in_array($channel, ['phone', 'whatsapp'], true) && $patient->phone === null) {
                    $validator->errors()->add('contact_channel', 'El paciente no tiene teléfono registrado.');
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
            'preferred_branch_id' => 'sucursal preferida',
            'contact_channel' => 'canal de contacto',
            'accepts_reminders' => 'recordatorios',
            'accepts_marketing' => 'comunicaciones comerciales',
            'notes' => 'observaciones',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'preferred_branch_id.in' => 'Elige una sucursal activa.',
        ];
    }

    /**
     * @return array{preferred_branch_id: int|null, contact_channel: string|null, accepts_reminders: bool, accepts_marketing: bool, notes: string|null}
     */
    public function preferenceData(): array
    {
        return [
            'preferred_branch_id' => $this->filled('preferred_branch_id') ? $this->integer('preferred_branch_id') : null,
            'contact_channel' => $this->filled('contact_channel') ? $this->string('contact_channel')->toString() : null,
            'accepts_reminders' => $this->boolean('accepts_reminders'),
            'accepts_marketing' => $this->boolean('accepts_marketing'),
            'notes' => $this->filled('notes') ? $this->string('notes')->toString() : null,
        ];
    }
}
