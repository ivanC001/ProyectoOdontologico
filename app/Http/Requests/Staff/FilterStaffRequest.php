<?php

namespace App\Http\Requests\Staff;

use App\Models\Employee;
use App\Services\BranchAccess;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FilterStaffRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('viewAny', Employee::class);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:120'], 'status' => ['nullable', Rule::in(['all', 'active', 'inactive'])],
            'kind' => ['nullable', Rule::in(['all', 'professional', 'employee'])],
            'branchId' => ['nullable', 'integer', Rule::in(app(BranchAccess::class)->accessibleBranches($this->user())->modelKeys())],
        ];
    }
}
