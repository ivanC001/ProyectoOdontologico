<?php

namespace App\Support;

use App\Models\BusinessHour;
use Illuminate\Support\Collection;

/**
 * Converts business hours between the database and the interface.
 *
 * Interface format: a flat list of intervals
 * [['weekday' => 1, 'opens_at' => '09:00', 'closes_at' => '13:00'], …]
 * ordered by weekday and opening time. Times are local civil times (HH:MM).
 */
final class WeeklySchedule
{
    public const MAX_INTERVALS_PER_DAY = 4;

    /**
     * @param  iterable<BusinessHour>  $hours
     * @return list<array{weekday: int, opens_at: string, closes_at: string}>
     */
    public static function toArray(iterable $hours): array
    {
        $intervals = [];

        foreach ($hours as $hour) {
            $intervals[] = [
                'weekday' => $hour->weekday,
                'opens_at' => substr($hour->opens_at, 0, 5),
                'closes_at' => substr($hour->closes_at, 0, 5),
            ];
        }

        usort($intervals, fn (array $a, array $b): int => [$a['weekday'], $a['opens_at']] <=> [$b['weekday'], $b['opens_at']]);

        return $intervals;
    }

    /**
     * Messages for overlapping or excessive intervals, keyed by input path.
     *
     * @param  array<int, array{weekday?: mixed, opens_at?: mixed, closes_at?: mixed}>  $intervals
     * @return array<string, string>
     */
    public static function conflicts(array $intervals, string $field = 'schedule'): array
    {
        $errors = [];

        /** @var Collection<int, Collection<int, array{index: int, opens_at: string, closes_at: string}>> $byDay */
        $byDay = collect($intervals)
            ->map(fn (array $interval, int $index): array => [
                'index' => $index,
                'weekday' => (int) ($interval['weekday'] ?? 0),
                'opens_at' => (string) ($interval['opens_at'] ?? ''),
                'closes_at' => (string) ($interval['closes_at'] ?? ''),
            ])
            ->groupBy('weekday');

        foreach ($byDay as $dayIntervals) {
            if ($dayIntervals->count() > self::MAX_INTERVALS_PER_DAY) {
                $first = $dayIntervals->first();
                $errors["{$field}.{$first['index']}.opens_at"] = 'Se permiten como máximo '.self::MAX_INTERVALS_PER_DAY.' horarios por día.';
            }

            $sorted = $dayIntervals->sortBy('opens_at')->values();

            for ($i = 1; $i < $sorted->count(); $i++) {
                if ($sorted[$i]['opens_at'] < $sorted[$i - 1]['closes_at']) {
                    $errors["{$field}.{$sorted[$i]['index']}.opens_at"] = 'Este horario se cruza con otro del mismo día.';
                }
            }
        }

        return $errors;
    }
}
