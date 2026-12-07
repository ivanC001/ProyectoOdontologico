<?php

namespace App\Http\Requests\Resources;

use App\Models\DentalChair;
use App\Models\DentalRoom;
use App\Models\Equipment;
use App\Models\MaintenanceRecord;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Record a maintenance of a chair (route of its room, with dental_chair_id)
 * or of an equipment. The date cannot be in the future (clinic's date).
 */
class RecordMaintenanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        $target = $this->route('equipment') ?? $this->route('room');

        return ($target instanceof DentalRoom || $target instanceof Equipment)
            && ($this->user()?->can('update', $target) ?? false);
    }

    protected function prepareForValidation(): void
    {
        $clean = fn (string $key): ?string => is_string($this->input($key)) && trim($this->input($key)) !== ''
            ? preg_replace('/\s+/u', ' ', trim($this->input($key)))
            : null;

        $this->merge([
            'description' => $clean('description'),
            'provider' => $clean('provider'),
            'cost' => $this->filled('cost') ? str_replace(',', '.', (string) $this->input('cost')) : null,
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $room = $this->route('room');
        $today = CarbonImmutable::now((string) config('regional.display_timezone'))->toDateString();

        return [
            'dental_chair_id' => $room instanceof DentalRoom
                ? ['required', 'integer', Rule::exists(DentalChair::class, 'id')->where('dental_room_id', $room->id)]
                : ['prohibited'],
            'kind' => ['required', 'string', Rule::in(array_keys(MaintenanceRecord::KINDS))],
            'performed_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.$today],
            'description' => ['required', 'string', 'max:1000'],
            'provider' => ['nullable', 'string', 'max:120'],
            'cost' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999.99'],
            'next_due_on' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:performed_on'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'dental_chair_id' => 'sillón',
            'kind' => 'tipo',
            'performed_on' => 'fecha',
            'description' => 'descripción',
            'provider' => 'proveedor',
            'cost' => 'costo',
            'next_due_on' => 'próximo mantenimiento',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'performed_on.before_or_equal' => 'La fecha del mantenimiento no puede ser futura.',
        ];
    }

    public function resource(): DentalChair|Equipment
    {
        $equipment = $this->route('equipment');

        if ($equipment instanceof Equipment) {
            return $equipment;
        }

        /** @var DentalRoom $room */
        $room = $this->route('room');

        return $room->chairs()->findOrFail($this->integer('dental_chair_id'));
    }

    /**
     * @return array{kind: string, performed_on: string, description: string, provider: string|null, cost: string|null, next_due_on: string|null}
     */
    public function maintenanceData(): array
    {
        return [
            'kind' => $this->string('kind')->toString(),
            'performed_on' => $this->string('performed_on')->toString(),
            'description' => $this->string('description')->toString(),
            'provider' => $this->filled('provider') ? $this->string('provider')->toString() : null,
            'cost' => $this->filled('cost') ? number_format((float) $this->input('cost'), 2, '.', '') : null,
            'next_due_on' => $this->filled('next_due_on') ? $this->string('next_due_on')->toString() : null,
        ];
    }
}
