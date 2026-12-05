<?php

namespace App\Concerns;

use App\Support\WeeklySchedule;
use Illuminate\Validation\Validator;

/**
 * Validation of a weekly schedule submitted as a flat list of intervals:
 * schedule[n][weekday|opens_at|closes_at].
 */
trait ValidatesWeeklySchedule
{
    /**
     * @return array<string, array<int, string>>
     */
    protected function scheduleRules(string $field = 'schedule', string $presence = 'nullable'): array
    {
        return [
            $field => [$presence, 'array', 'max:28'],
            "{$field}.*" => ['array:weekday,opens_at,closes_at'],
            "{$field}.*.weekday" => ['required', 'integer', 'between:1,7'],
            "{$field}.*.opens_at" => ['required', 'date_format:H:i'],
            "{$field}.*.closes_at" => ['required', 'date_format:H:i'],
        ];
    }

    /**
     * Range (closing after opening), overlap and per-day limit checks.
     */
    protected function validateScheduleIntervals(Validator $validator, string $field = 'schedule'): void
    {
        /** @var array<int, array{weekday?: mixed, opens_at?: mixed, closes_at?: mixed}> $intervals */
        $intervals = array_values(array_filter((array) $this->input($field, []), 'is_array'));

        foreach ($intervals as $index => $interval) {
            $opens = (string) ($interval['opens_at'] ?? '');
            $closes = (string) ($interval['closes_at'] ?? '');

            if (preg_match('/^\d{2}:\d{2}$/', $opens) && preg_match('/^\d{2}:\d{2}$/', $closes) && $closes <= $opens) {
                $validator->errors()->add("{$field}.{$index}.closes_at", 'La hora de cierre debe ser posterior a la de apertura.');
            }
        }

        foreach (WeeklySchedule::conflicts($intervals, $field) as $key => $message) {
            $validator->errors()->add($key, $message);
        }
    }

    /**
     * @return array<string, string>
     */
    protected function scheduleAttributes(string $field = 'schedule'): array
    {
        return [
            "{$field}.*.weekday" => 'día',
            "{$field}.*.opens_at" => 'hora de apertura',
            "{$field}.*.closes_at" => 'hora de cierre',
        ];
    }

    /**
     * Validated intervals in the storage format.
     *
     * @return list<array{weekday: int, opens_at: string, closes_at: string}>
     */
    protected function scheduleIntervals(string $field = 'schedule'): array
    {
        /** @var array<int, array{weekday: int|string, opens_at: string, closes_at: string}> $intervals */
        $intervals = (array) $this->validated($field, []);

        return array_values(array_map(fn (array $interval): array => [
            'weekday' => (int) $interval['weekday'],
            'opens_at' => $interval['opens_at'],
            'closes_at' => $interval['closes_at'],
        ], $intervals));
    }
}
