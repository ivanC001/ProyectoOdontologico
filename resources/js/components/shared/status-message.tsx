import { CircleCheck } from 'lucide-react';
import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';

/**
 * Success / confirmation message announced politely to screen readers.
 */
export default function StatusMessage({
    children,
    className,
}: {
    children: ReactNode;
    className?: string;
}) {
    return (
        <div
            role="status"
            className={cn(
                'flex items-start gap-2 rounded-lg bg-success-soft px-4 py-3 text-sm font-medium text-success',
                className,
            )}
        >
            <CircleCheck
                className="mt-0.5 size-4 shrink-0"
                aria-hidden="true"
            />
            <span>{children}</span>
        </div>
    );
}
