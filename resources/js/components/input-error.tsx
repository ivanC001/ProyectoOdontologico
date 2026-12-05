import type { HTMLAttributes } from 'react';
import { cn } from '@/lib/utils';

/**
 * Validation message. Uses role="alert" so screen readers announce it and
 * an icon-free text color that meets WCAG AA in both themes.
 */
export default function InputError({
    message,
    className = '',
    ...props
}: HTMLAttributes<HTMLParagraphElement> & { message?: string }) {
    return message ? (
        <p
            role="alert"
            {...props}
            className={cn(
                'text-sm font-medium text-destructive-foreground',
                className,
            )}
        >
            {message}
        </p>
    ) : null;
}
