import type { ReactNode } from 'react';
import InputError from '@/components/input-error';
import { Label } from '@/components/ui/label';
import { cn } from '@/lib/utils';

export type FieldControlProps = {
    id: string;
    'aria-invalid': boolean | undefined;
    'aria-describedby': string | undefined;
};

type Props = {
    id: string;
    label: string;
    error?: string;
    hint?: string;
    /** Element rendered at the right of the label (e.g. "¿Olvidaste tu contraseña?"). */
    labelAction?: ReactNode;
    className?: string;
    /**
     * Receives the accessibility attributes that associate the control with
     * its label, hint and error message.
     */
    children: (control: FieldControlProps) => ReactNode;
};

/**
 * Label + control + hint + validation error, correctly associated for
 * assistive technologies.
 */
export default function FormField({
    id,
    label,
    error,
    hint,
    labelAction,
    className,
    children,
}: Props) {
    const hintId = hint ? `${id}-hint` : undefined;
    const errorId = error ? `${id}-error` : undefined;
    const describedBy =
        [hintId, errorId].filter(Boolean).join(' ') || undefined;

    return (
        <div className={cn('grid content-start gap-2', className)}>
            <div className="flex items-center justify-between gap-2">
                <Label htmlFor={id}>{label}</Label>
                {labelAction}
            </div>
            {children({
                id,
                'aria-invalid': error ? true : undefined,
                'aria-describedby': describedBy,
            })}
            {hint && (
                <p id={hintId} className="text-xs text-muted-foreground">
                    {hint}
                </p>
            )}
            <InputError id={errorId} message={error} />
        </div>
    );
}
