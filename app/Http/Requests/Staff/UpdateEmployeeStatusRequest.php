<?php

namespace App\Http\Requests\Staff;

class UpdateEmployeeStatusRequest extends EmployeeOperationRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['is_active' => ['required', 'boolean']];
    }
}
