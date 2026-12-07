<?php

namespace App\Http\Requests\Resources;

use App\Models\DentalChair;
use App\Models\DentalRoom;
use App\Models\Equipment;
use App\Models\ResourceBlock;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Block a room (or one of its chairs, with dental_chair_id) or an equipment.
 * Times are entered in the clinic's time zone (America/Lima) and stored in
 * UTC; the period is [start, end) and must end in the future.
 */
class StoreResourceBlockRequest extends FormRequest
{
    private const LOCAL_FORMAT = 'Y-m-d\TH:i';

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
        $room = $this->route('room');

        return [
            'dental_chair_id' => $room instanceof DentalRoom
                ? ['nullable', 'integer', Rule::exists(DentalChair::class, 'id')->where('dental_room_id', $room->id)]
                : ['prohibited'],
            'kind' => ['required', 'string', Rule::in(array_keys(ResourceBlock::KINDS))],
            'starts_at_local' => ['required', 'date_format:'.self::LOCAL_FORMAT],
            'ends_at_local' => ['required', 'date_format:'.self::LOCAL_FORMAT],
            'reason' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['starts_at_local', 'ends_at_local'])) {
                    return;
                }

                if ($this->endsAt() <= $this->startsAt()) {
                    $validator->errors()->add('ends_at_local', 'El fin debe ser posterior al inicio.');
                } elseif ($this->endsAt() <= CarbonImmutable::now()) {
                    $validator->errors()->add('ends_at_local', 'El bloqueo debe terminar en el futuro.');
                }
            },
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
            'starts_at_local' => 'inicio',
            'ends_at_local' => 'fin',
            'reason' => 'motivo',
        ];
    }

    /**
     * The resource to block: the chosen chair, the room or the equipment.
     */
    public function resource(): DentalRoom|DentalChair|Equipment
    {
        $equipment = $this->route('equipment');

        if ($equipment instanceof Equipment) {
            return $equipment;
        }

        /** @var DentalRoom $room */
        $room = $this->route('room');

        return $this->filled('dental_chair_id')
            ? $room->chairs()->findOrFail($this->integer('dental_chair_id'))
            : $room;
    }

    public function startsAt(): CarbonImmutable
    {
        return $this->instant('starts_at_local');
    }

    public function endsAt(): CarbonImmutable
    {
        return $this->instant('ends_at_local');
    }

    private function instant(string $key): CarbonImmutable
    {
        $instant = CarbonImmutable::createFromFormat(self::LOCAL_FORMAT, $this->string($key)->toString(), (string) config('regional.display_timezone'));

        return ($instant ?: CarbonImmutable::now())->utc();
    }
}
