<?php

namespace App\Http\Requests\Staff;

use Carbon\CarbonImmutable;

class EndCommissionRequest extends EmployeeOperationRequest
{
    protected string $ability = 'manageCommissions';

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['ends_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.CarbonImmutable::now((string) config('regional.display_timezone'))->toDateString()]];
    }
}
