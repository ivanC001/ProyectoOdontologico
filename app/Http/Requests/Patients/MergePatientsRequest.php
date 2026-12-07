<?php

namespace App\Http\Requests\Patients;

use App\Actions\Patients\MergePatients;
use App\Models\Branch;
use App\Models\Patient;
use App\Services\BranchAccess;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;
use RuntimeException;

/**
 * Merge {duplicate} into {patient}. Needs a global patients.merge, a reason,
 * and two current records without conflicting documents.
 */
class MergePatientsRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null
            && $user->can('merge', $this->target())
            && $user->can('merge', $this->source());
    }

    /**
     * The record that is kept.
     */
    public function target(): Patient
    {
        $patient = $this->route('patient');

        return $patient instanceof Patient ? $patient : abort(404);
    }

    /**
     * The duplicate that is merged and becomes read only.
     */
    public function source(): Patient
    {
        $patient = $this->route('duplicate');

        return $patient instanceof Patient && $patient->id !== $this->target()->id ? $patient : abort(404);
    }

    protected function prepareForValidation(): void
    {
        $reason = $this->input('reason');

        $this->merge(['reason' => is_string($reason) ? trim($reason) : null]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'reason' => ['required', 'string', 'min:10', 'max:500'],
        ];
    }

    /**
     * @return array<int, Closure(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if (app(BranchAccess::class)->current($this) === null) {
                $validator->errors()->add('branch', 'Selecciona una sucursal activa a la que tengas acceso.');
            }

            $conflicts = MergePatients::conflicts($this->target(), $this->source());

            if ($conflicts !== []) {
                $validator->errors()->add('reason', MergePatients::conflictMessage($conflicts));
            }
        }];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['reason' => 'motivo'];
    }

    public function operationBranch(): Branch
    {
        return app(BranchAccess::class)->current($this)
            ?? throw new RuntimeException('The operation branch must be validated first.');
    }

    public function reason(): string
    {
        return $this->string('reason')->toString();
    }
}
