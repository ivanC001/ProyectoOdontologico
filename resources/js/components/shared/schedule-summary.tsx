import { groupByWeekday, weekdayName } from '@/lib/schedule';
import { cn } from '@/lib/utils';
import type { ScheduleInterval } from '@/types';

/**
 * Read-only weekly schedule ("Lunes: 09:00–13:00, 15:00–20:00").
 */
export default function ScheduleSummary({
    intervals,
    className,
}: {
    intervals: ScheduleInterval[];
    className?: string;
}) {
    const days = groupByWeekday(intervals);

    return (
        <dl
            className={cn(
                'grid gap-x-6 gap-y-2 text-sm sm:grid-cols-[8rem_1fr]',
                className,
            )}
        >
            {[...days.entries()].map(([weekday, dayIntervals]) => (
                <div key={weekday} className="contents">
                    <dt className="font-medium">{weekdayName(weekday)}</dt>
                    <dd
                        className={cn(
                            'mb-2 sm:mb-0',
                            dayIntervals.length === 0 &&
                                'text-muted-foreground',
                        )}
                    >
                        {dayIntervals.length === 0
                            ? 'Cerrado'
                            : dayIntervals
                                  .map(
                                      (interval) =>
                                          `${interval.opens_at}–${interval.closes_at}`,
                                  )
                                  .join(', ')}
                    </dd>
                </div>
            ))}
        </dl>
    );
}
