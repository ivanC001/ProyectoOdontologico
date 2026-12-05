<?php

namespace App\Http\Requests\Clinic;

use App\Concerns\ValidatesWeeklySchedule;
use App\Models\Clinic;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * General business hours of the clinic (inherited by the branches).
 */
class UpdateClinicScheduleRequest extends FormRequest
{
    use ValidatesWeeklySchedule;

    public function authorize(): bool
    {
        return $this->user()?->can('update', Clinic::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return $this->scheduleRules();
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [fn (Validator $validator) => $this->validateScheduleIntervals($validator)];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return $this->scheduleAttributes();
    }

    /**
     * @return list<array{weekday: int, opens_at: string, closes_at: string}>
     */
    public function intervals(): array
    {
        return $this->scheduleIntervals();
    }
}
