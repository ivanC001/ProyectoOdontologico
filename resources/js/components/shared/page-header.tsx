import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';

type Props = {
    title: string;
    description?: ReactNode;
    /** Primary actions shown on the right (stacked on small screens). */
    actions?: ReactNode;
    className?: string;
};

/**
 * Page title block. Renders the page's single <h1>.
 */
export default function PageHeader({
    title,
    description,
    actions,
    className,
}: Props) {
    return (
        <header
            className={cn(
                'flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between',
                className,
            )}
        >
            <div className="min-w-0 space-y-1">
                <h1 className="font-display text-2xl font-bold tracking-tight text-foreground md:text-3xl">
                    {title}
                </h1>
                {description && (
                    <p className="text-sm text-muted-foreground md:text-base">
                        {description}
                    </p>
                )}
            </div>
            {actions && (
                <div className="flex shrink-0 flex-wrap items-center gap-2">
                    {actions}
                </div>
            )}
        </header>
    );
}
