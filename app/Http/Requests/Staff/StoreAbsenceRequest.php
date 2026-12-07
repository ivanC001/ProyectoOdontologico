<?php

namespace App\Http\Requests\Staff;

use Illuminate\Validation\Rule;

class StoreAbsenceRequest extends EmployeeOperationRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'kind' => ['required', Rule::in(['vacation', 'leave', 'other'])],
            'starts_at_local' => ['required', 'date_format:Y-m-d\\TH:i'],
            'ends_at_local' => ['required', 'date_format:Y-m-d\\TH:i', 'after:starts_at_local'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
