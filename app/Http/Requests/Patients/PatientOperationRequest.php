<?php

namespace App\Http\Requests\Patients;

use App\Http\Requests\Patients\Concerns\ResolvesPatientBranch;
use App\Models\Patient;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * A change without input (removing a document, contact, representative or
 * the photo): authorizes the update and resolves the session branch.
 */
class PatientOperationRequest extends FormRequest
{
    use ResolvesPatientBranch;

    public function authorize(): bool
    {
        $patient = $this->route('patient');

        return $patient instanceof Patient && ($this->user()?->can('update', $patient) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }

    /**
     * @return array<int, Closure(Validator): void>
     */
    public function after(): array
    {
        return [$this->operationBranchRule()];
    }
}
