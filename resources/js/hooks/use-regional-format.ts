import { usePage } from '@inertiajs/react';
import { useMemo } from 'react';
import {
    formatCivilDate,
    formatCurrency,
    formatDate,
    formatDateTime,
    formatLongDate,
    formatTime,
} from '@/lib/format';

/**
 * Formatters bound to the regional settings shared by the backend.
 */
export function useRegionalFormat() {
    const { regional } = usePage().props;

    return useMemo(
        () => ({
            regional,
            date: (value: Date | string | number) =>
                formatDate(value, regional),
            time: (value: Date | string | number) =>
                formatTime(value, regional),
            dateTime: (value: Date | string | number) =>
                formatDateTime(value, regional),
            longDate: (value: Date | string | number) =>
                formatLongDate(value, regional),
            civilDate: formatCivilDate,
            currency: (amount: number | string) =>
                formatCurrency(amount, regional),
        }),
        [regional],
    );
}
