<?php

namespace App\Http\Requests\Staff;

use Carbon\CarbonImmutable;

class StoreCommissionRequest extends EmployeeOperationRequest
{
    protected string $ability = 'manageCommissions';

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'percentage' => ['required', 'numeric', 'decimal:0,2', 'between:0,100'],
            'starts_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.CarbonImmutable::now((string) config('regional.display_timezone'))->toDateString()],
            'ends_on' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:starts_on'],
        ];
    }
}
