<?php

namespace App\Http\Requests\Resources;

use App\Models\DentalRoom;
use App\Models\Equipment;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Activate or deactivate a room, a chair (authorized through its room) or
 * an equipment.
 */
class UpdateResourceStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        $target = $this->route('equipment') ?? $this->route('room');

        return ($target instanceof DentalRoom || $target instanceof Equipment)
            && ($this->user()?->can('update', $target) ?? false);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'is_active' => ['required', 'boolean'],
        ];
    }
}
