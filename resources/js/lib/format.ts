import type { Regional } from '@/types';

/**
 * Presentation helpers for dates, times and money.
 *
 * Instants arrive from the backend in UTC (ISO 8601) and are displayed in
 * the configured time zone. Civil dates (e.g. birth dates, "YYYY-MM-DD")
 * have no time zone and must use formatCivilDate so they never shift a day.
 *
 * These helpers only format values for display. Monetary calculations must
 * be done on the backend with exact decimal types.
 */

type DateInput = Date | string | number;

function toDate(value: DateInput): Date {
    return value instanceof Date ? value : new Date(value);
}

/** dd/MM/yyyy in the display time zone. */
export function formatDate(value: DateInput, regional: Regional): string {
    return new Intl.DateTimeFormat(regional.locale, {
        timeZone: regional.timezone,
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
    }).format(toDate(value));
}

/** HH:mm (24 h) in the display time zone. */
export function formatTime(value: DateInput, regional: Regional): string {
    return new Intl.DateTimeFormat(regional.locale, {
        timeZone: regional.timezone,
        hour: '2-digit',
        minute: '2-digit',
        hourCycle: 'h23',
    }).format(toDate(value));
}

/** dd/MM/yyyy HH:mm in the display time zone. */
export function formatDateTime(value: DateInput, regional: Regional): string {
    return `${formatDate(value, regional)} ${formatTime(value, regional)}`;
}

/** Long date, e.g. "sábado, 5 de diciembre de 2026". */
export function formatLongDate(value: DateInput, regional: Regional): string {
    return new Intl.DateTimeFormat(regional.locale, {
        timeZone: regional.timezone,
        weekday: 'long',
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    }).format(toDate(value));
}

/**
 * Formats a civil date ("YYYY-MM-DD") as dd/MM/yyyy without any time zone
 * conversion.
 */
export function formatCivilDate(value: string): string {
    const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(value);

    if (!match) {
        return value;
    }

    const [, year, month, day] = match;

    return `${day}/${month}/${year}`;
}

/** Money in the configured currency, e.g. "S/ 1,250.00". */
export function formatCurrency(
    amount: number | string,
    regional: Regional,
): string {
    return new Intl.NumberFormat(regional.locale, {
        style: 'currency',
        currency: regional.currency,
    }).format(typeof amount === 'string' ? Number(amount) : amount);
}
