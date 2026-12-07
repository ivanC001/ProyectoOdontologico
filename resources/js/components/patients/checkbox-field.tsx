import InputError from '@/components/input-error';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';

type Props = {
    id: string;
    name: string;
    label: string;
    hint?: string;
    defaultChecked?: boolean;
    error?: string;
};

/**
 * Checkbox of an Inertia form: sends "1" when checked and nothing when not
 * (the backend reads it as false).
 */
export default function CheckboxField({
    id,
    name,
    label,
    hint,
    defaultChecked = false,
    error,
}: Props) {
    const hintId = hint ? `${id}-hint` : undefined;

    return (
        <div className="flex items-start gap-3">
            <Checkbox
                id={id}
                name={name}
                value="1"
                defaultChecked={defaultChecked}
                aria-describedby={hintId}
                aria-invalid={error ? true : undefined}
                className="mt-0.5"
            />
            <div className="grid gap-1">
                <Label htmlFor={id}>{label}</Label>
                {hint && (
                    <p id={hintId} className="text-xs text-muted-foreground">
                        {hint}
                    </p>
                )}
                <InputError message={error} />
            </div>
        </div>
    );
}
