<?php

namespace App\Http\Requests\Branch;

use App\Models\Branch;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Copy the business hours configuration of another branch. Only the
 * schedule is copied (never patients, users, stock, cash or credentials).
 */
class CopyBranchScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        $branch = $this->route('branch');

        return $branch instanceof Branch && ($this->user()?->can('update', $branch) ?? false);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Branch $branch */
        $branch = $this->route('branch');

        return [
            'source_branch_id' => ['required', 'integer', Rule::exists(Branch::class, 'id'), Rule::notIn([$branch->id])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['source_branch_id' => 'sucursal de origen'];
    }

    public function sourceBranch(): Branch
    {
        return Branch::query()->findOrFail($this->integer('source_branch_id'));
    }
}
