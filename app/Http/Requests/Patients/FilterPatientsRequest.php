<?php

namespace App\Http\Requests\Patients;

use App\Models\Patient;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Search of the patient registry: by code, document, name (ignoring case
 * and accents) or phone, and by status (current or merged records).
 */
class FilterPatientsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('viewAny', Patient::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['active', 'merged'])],
        ];
    }

    public function search(): string
    {
        return (string) preg_replace('/\s+/u', ' ', trim($this->string('search')->toString()));
    }

    /**
     * @return 'active'|'merged'
     */
    public function status(): string
    {
        return $this->input('status') === 'merged' ? 'merged' : 'active';
    }
}
