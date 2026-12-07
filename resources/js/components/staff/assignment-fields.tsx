import { useId } from 'react';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';

import type { StaffAssignmentOption } from '@/types/staff';
export type { StaffAssignmentOption } from '@/types/staff';

type Props = {
    title: string;
    description: string;
    name: string;
    options: StaffAssignmentOption[];
    selectedIds: number[];
    error?: string;
    disabled?: boolean;
    emptyMessage: string;
};

/** Reusable for work branches and professional specialties. */
export default function AssignmentFields({
    title,
    description,
    name,
    options,
    selectedIds,
    error,
    disabled = false,
    emptyMessage,
}: Props) {
    const prefix = useId();
    const hintId = `${prefix}-hint`;
    const errorId = error ? `${prefix}-error` : undefined;
    return (
        <fieldset
            disabled={disabled}
            className="min-w-0"
            aria-describedby={[hintId, errorId].filter(Boolean).join(' ')}
            aria-invalid={error ? true : undefined}
        >
            <legend className="sr-only">{title}</legend>
            <Card>
                <CardHeader>
                    <CardTitle className="font-display text-lg">
                        {title}
                    </CardTitle>
                    <CardDescription id={hintId}>{description}</CardDescription>
                </CardHeader>
                <CardContent className="grid gap-3">
                    {options.length === 0 ? (
                        <p className="text-sm text-muted-foreground">
                            {emptyMessage}
                        </p>
                    ) : (
                        <div className="grid gap-2 sm:grid-cols-2">
                            {options.map((option) => (
                                <Label
                                    key={option.id}
                                    htmlFor={`${prefix}-${option.id}`}
                                    className="flex min-h-12 cursor-pointer items-center gap-3 rounded-md border border-border p-3 font-normal has-checked:border-ring has-checked:bg-secondary has-disabled:cursor-default has-disabled:opacity-70"
                                >
                                    <Checkbox
                                        id={`${prefix}-${option.id}`}
                                        name={`${name}[]`}
                                        value={String(option.id)}
                                        defaultChecked={selectedIds.includes(
                                            option.id,
                                        )}
                                        disabled={
                                            disabled ||
                                            (!option.isActive &&
                                                !selectedIds.includes(
                                                    option.id,
                                                ))
                                        }
                                        aria-describedby={errorId}
                                        aria-invalid={error ? true : undefined}
                                    />
                                    <span className="min-w-0 flex-1 break-words">
                                        {option.name}
                                    </span>
                                    {!option.isActive && (
                                        <Badge
                                            variant="outline"
                                            className="shrink-0"
                                        >
                                            Inactiva
                                        </Badge>
                                    )}
                                </Label>
                            ))}
                        </div>
                    )}
                    <InputError id={errorId} message={error} />
                </CardContent>
            </Card>
        </fieldset>
    );
}
