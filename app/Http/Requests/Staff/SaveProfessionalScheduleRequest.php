<?php

namespace App\Http\Requests\Staff;

use App\Concerns\ValidatesWeeklySchedule;
use Illuminate\Validation\Validator;

class SaveProfessionalScheduleRequest extends EmployeeOperationRequest
{
    use ValidatesWeeklySchedule;

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return $this->scheduleRules();
    }

    /** @return array<int, callable(Validator): void> */
    public function after(): array
    {
        return [fn (Validator $validator) => $this->validateScheduleIntervals($validator)];
    }

    /** @return list<array{weekday: int, opens_at: string, closes_at: string}> */
    public function intervals(): array
    {
        return $this->scheduleIntervals();
    }
}
