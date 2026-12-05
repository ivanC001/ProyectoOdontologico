import type { ScheduleInterval } from '@/types';

/** ISO weekdays: index 0 = lunes (1) … index 6 = domingo (7). */
export const WEEKDAYS = [
    'Lunes',
    'Martes',
    'Miércoles',
    'Jueves',
    'Viernes',
    'Sábado',
    'Domingo',
] as const;

export const MAX_INTERVALS_PER_DAY = 4;

export function weekdayName(weekday: number): string {
    return WEEKDAYS[weekday - 1] ?? '';
}

/** Intervals grouped by ISO weekday (1–7), each day sorted by opening time. */
export function groupByWeekday(
    intervals: ScheduleInterval[],
): Map<number, ScheduleInterval[]> {
    const days = new Map<number, ScheduleInterval[]>();

    for (let weekday = 1; weekday <= 7; weekday++) {
        days.set(
            weekday,
            intervals
                .filter((interval) => interval.weekday === weekday)
                .sort((a, b) => a.opens_at.localeCompare(b.opens_at)),
        );
    }

    return days;
}
