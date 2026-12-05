import { CopyCheck, Plus, Trash2 } from 'lucide-react';
import { useRef, useState } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { MAX_INTERVALS_PER_DAY, WEEKDAYS } from '@/lib/schedule';
import type { ScheduleInterval } from '@/types';

type EditableInterval = ScheduleInterval & { key: string };

type Props = {
    /** Base name of the submitted fields: name[n][weekday|opens_at|closes_at]. */
    name?: string;
    initial: ScheduleInterval[];
    errors: Record<string, string | undefined>;
    disabled?: boolean;
};

/**
 * Editor of a weekly schedule with up to four intervals per day.
 *
 * Fields are submitted in weekday order, so the server's error keys
 * (schedule.N.field) match the position shown here. To reset the editor
 * after the server returns a new schedule, render it with a new `key`.
 */
export default function WeeklyScheduleEditor({
    name = 'schedule',
    initial,
    errors,
    disabled = false,
}: Props) {
    const counter = useRef(initial.length);
    const [intervals, setIntervals] = useState<EditableInterval[]>(() =>
        initial.map((interval, index) => ({ ...interval, key: `i${index}` })),
    );

    const newKey = () => `i${counter.current++}`;

    // Stable sort: weekday order, insertion order within the day (no
    // reordering while the user types).
    const ordered = [...intervals].sort((a, b) => a.weekday - b.weekday);
    const positionOf = new Map(
        ordered.map((interval, index) => [interval.key, index]),
    );

    const add = (weekday: number) => {
        const sameDay = intervals.filter(
            (interval) => interval.weekday === weekday,
        );

        if (sameDay.length >= MAX_INTERVALS_PER_DAY) {
            return;
        }

        setIntervals([
            ...intervals,
            sameDay.length === 0
                ? {
                      key: newKey(),
                      weekday,
                      opens_at: '09:00',
                      closes_at: '13:00',
                  }
                : {
                      key: newKey(),
                      weekday,
                      opens_at: '15:00',
                      closes_at: '19:00',
                  },
        ]);
    };

    const update = (
        key: string,
        field: 'opens_at' | 'closes_at',
        value: string,
    ) => {
        setIntervals(
            intervals.map((interval) =>
                interval.key === key
                    ? { ...interval, [field]: value }
                    : interval,
            ),
        );
    };

    const remove = (key: string) => {
        setIntervals(intervals.filter((interval) => interval.key !== key));
    };

    const copyMondayToWeekdays = () => {
        const monday = intervals.filter((interval) => interval.weekday === 1);
        const kept = intervals.filter(
            (interval) => interval.weekday < 2 || interval.weekday > 5,
        );
        const copies = [2, 3, 4, 5].flatMap((weekday) =>
            monday.map((interval) => ({ ...interval, weekday, key: newKey() })),
        );

        setIntervals([...kept, ...copies]);
    };

    return (
        <div className="divide-y divide-border rounded-lg border border-border">
            {WEEKDAYS.map((dayName, dayIndex) => {
                const weekday = dayIndex + 1;
                const dayIntervals = ordered.filter(
                    (interval) => interval.weekday === weekday,
                );

                return (
                    <div
                        key={weekday}
                        className="flex flex-col gap-3 p-4 md:flex-row md:items-start"
                    >
                        <div className="flex items-center justify-between md:w-32 md:pt-2">
                            <span className="font-medium">{dayName}</span>
                        </div>

                        <div className="flex flex-1 flex-col gap-3">
                            {dayIntervals.length === 0 && (
                                <p className="pt-2 text-sm text-muted-foreground">
                                    Cerrado
                                </p>
                            )}

                            {dayIntervals.map((interval, n) => {
                                const position =
                                    positionOf.get(interval.key) ?? 0;
                                const error =
                                    errors[`${name}.${position}.opens_at`] ??
                                    errors[`${name}.${position}.closes_at`] ??
                                    errors[`${name}.${position}.weekday`];

                                return (
                                    <div
                                        key={interval.key}
                                        className="grid gap-1"
                                    >
                                        <div className="flex flex-wrap items-center gap-2">
                                            <input
                                                type="hidden"
                                                name={`${name}[${position}][weekday]`}
                                                value={weekday}
                                            />
                                            <Input
                                                type="time"
                                                step={300}
                                                name={`${name}[${position}][opens_at]`}
                                                value={interval.opens_at}
                                                onChange={(event) =>
                                                    update(
                                                        interval.key,
                                                        'opens_at',
                                                        event.target.value,
                                                    )
                                                }
                                                aria-label={`${dayName}, horario ${n + 1}: hora de apertura`}
                                                aria-invalid={
                                                    error ? true : undefined
                                                }
                                                disabled={disabled}
                                                required
                                                className="w-32"
                                            />
                                            <span
                                                className="text-muted-foreground"
                                                aria-hidden="true"
                                            >
                                                a
                                            </span>
                                            <Input
                                                type="time"
                                                step={300}
                                                name={`${name}[${position}][closes_at]`}
                                                value={interval.closes_at}
                                                onChange={(event) =>
                                                    update(
                                                        interval.key,
                                                        'closes_at',
                                                        event.target.value,
                                                    )
                                                }
                                                aria-label={`${dayName}, horario ${n + 1}: hora de cierre`}
                                                aria-invalid={
                                                    error ? true : undefined
                                                }
                                                disabled={disabled}
                                                required
                                                className="w-32"
                                            />
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="icon"
                                                onClick={() =>
                                                    remove(interval.key)
                                                }
                                                disabled={disabled}
                                                aria-label={`Quitar el horario ${n + 1} del ${dayName.toLowerCase()}`}
                                                className="text-muted-foreground hover:text-destructive-foreground"
                                            >
                                                <Trash2 className="size-4" />
                                            </Button>
                                        </div>
                                        <InputError message={error} />
                                    </div>
                                );
                            })}
                        </div>

                        <div className="flex flex-wrap gap-2 md:pt-0.5">
                            {!disabled &&
                                dayIntervals.length < MAX_INTERVALS_PER_DAY && (
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        onClick={() => add(weekday)}
                                    >
                                        <Plus
                                            className="size-4"
                                            aria-hidden="true"
                                        />
                                        Agregar horario
                                        <span className="sr-only">
                                            {' '}
                                            al {dayName.toLowerCase()}
                                        </span>
                                    </Button>
                                )}
                            {!disabled &&
                                weekday === 1 &&
                                dayIntervals.length > 0 && (
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="sm"
                                        onClick={copyMondayToWeekdays}
                                    >
                                        <CopyCheck
                                            className="size-4"
                                            aria-hidden="true"
                                        />
                                        Copiar a martes–viernes
                                    </Button>
                                )}
                        </div>
                    </div>
                );
            })}
        </div>
    );
}
