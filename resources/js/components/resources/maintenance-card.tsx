import { Form } from '@inertiajs/react';
import { Wrench } from 'lucide-react';
import FormField from '@/components/shared/form-field';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { useRegionalFormat } from '@/hooks/use-regional-format';
import type { RouteFormDefinition } from '@/wayfinder';
import type { KindOption, MaintenanceItem } from '@/types';

const selectClass =
    'min-h-11 w-full rounded-md border border-input bg-background px-3 text-sm focus-visible:ring-2 focus-visible:ring-ring';

type Props = {
    records: MaintenanceItem[];
    kinds: KindOption[];
    form: RouteFormDefinition<'post'>;
    /** For a room: its chairs (maintenance is recorded per chair). */
    chairs?: { id: number; name: string }[];
    canUpdate: boolean;
};

/**
 * Maintenance history of chairs or of an equipment. Records are immutable: a
 * mistake is corrected with a new record.
 */
export default function MaintenanceCard({
    records,
    kinds,
    form,
    chairs,
    canUpdate,
}: Props) {
    const format = useRegionalFormat();
    const needsChair = chairs !== undefined;

    return (
        <Card className="shadow-card">
            <CardHeader>
                <CardTitle className="flex items-center gap-2 font-display text-lg">
                    <Wrench
                        className="size-5 text-brand-secondary-strong"
                        aria-hidden="true"
                    />
                    Mantenimiento
                </CardTitle>
                <CardDescription>
                    Historial de mantenimientos. Los registros no se editan: un
                    error se corrige con un registro nuevo.
                </CardDescription>
            </CardHeader>
            <CardContent className="grid gap-6">
                {canUpdate && (!needsChair || chairs.length > 0) && (
                    <Form
                        {...form}
                        options={{ preserveScroll: true }}
                        resetOnSuccess
                    >
                        {({ processing, errors }) => (
                            <fieldset
                                disabled={processing}
                                className="grid items-start gap-4 [color-scheme:light] sm:grid-cols-2 dark:[color-scheme:dark]"
                            >
                                <legend className="sr-only">
                                    Nuevo mantenimiento
                                </legend>
                                {needsChair && (
                                    <FormField
                                        id="maintenance-chair"
                                        label="Sillón"
                                        error={errors.dental_chair_id}
                                    >
                                        {(control) => (
                                            <select
                                                {...control}
                                                name="dental_chair_id"
                                                required
                                                defaultValue=""
                                                className={selectClass}
                                            >
                                                <option value="" disabled>
                                                    Elige un sillón
                                                </option>
                                                {chairs.map((chair) => (
                                                    <option
                                                        key={chair.id}
                                                        value={chair.id}
                                                    >
                                                        {chair.name}
                                                    </option>
                                                ))}
                                            </select>
                                        )}
                                    </FormField>
                                )}
                                <FormField
                                    id="maintenance-kind"
                                    label="Tipo"
                                    error={errors.kind}
                                >
                                    {(control) => (
                                        <select
                                            {...control}
                                            name="kind"
                                            defaultValue={kinds[0]?.value}
                                            className={selectClass}
                                        >
                                            {kinds.map((kind) => (
                                                <option
                                                    key={kind.value}
                                                    value={kind.value}
                                                >
                                                    {kind.label}
                                                </option>
                                            ))}
                                        </select>
                                    )}
                                </FormField>
                                <FormField
                                    id="maintenance-date"
                                    label="Fecha"
                                    error={errors.performed_on}
                                >
                                    {(control) => (
                                        <Input
                                            {...control}
                                            name="performed_on"
                                            type="date"
                                            required
                                            className="min-h-11"
                                        />
                                    )}
                                </FormField>
                                <FormField
                                    id="maintenance-due"
                                    label="Próximo mantenimiento (opcional)"
                                    error={errors.next_due_on}
                                >
                                    {(control) => (
                                        <Input
                                            {...control}
                                            name="next_due_on"
                                            type="date"
                                            className="min-h-11"
                                        />
                                    )}
                                </FormField>
                                <FormField
                                    id="maintenance-description"
                                    label="Descripción"
                                    error={errors.description}
                                    className="sm:col-span-2"
                                >
                                    {(control) => (
                                        <Input
                                            {...control}
                                            name="description"
                                            required
                                            maxLength={1000}
                                            autoComplete="off"
                                            className="min-h-11"
                                        />
                                    )}
                                </FormField>
                                <FormField
                                    id="maintenance-provider"
                                    label="Proveedor (opcional)"
                                    error={errors.provider}
                                >
                                    {(control) => (
                                        <Input
                                            {...control}
                                            name="provider"
                                            maxLength={120}
                                            autoComplete="off"
                                            className="min-h-11"
                                        />
                                    )}
                                </FormField>
                                <FormField
                                    id="maintenance-cost"
                                    label="Costo en soles (opcional)"
                                    error={errors.cost}
                                >
                                    {(control) => (
                                        <Input
                                            {...control}
                                            name="cost"
                                            inputMode="decimal"
                                            placeholder="0.00"
                                            className="min-h-11"
                                        />
                                    )}
                                </FormField>
                                <div className="sm:col-span-2">
                                    <Button type="submit">
                                        Registrar mantenimiento
                                    </Button>
                                </div>
                            </fieldset>
                        )}
                    </Form>
                )}

                {records.length === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        No hay mantenimientos registrados.
                    </p>
                ) : (
                    <ul className="grid gap-2">
                        {records.map((record) => (
                            <li
                                key={record.id}
                                className="grid gap-1 rounded-lg border border-border px-3 py-2 text-sm"
                            >
                                <span className="font-medium">
                                    {record.kind_label} · {record.target}
                                    <span className="font-normal text-muted-foreground">
                                        {' '}
                                        ·{' '}
                                        {format.civilDate(record.performed_on)}
                                    </span>
                                </span>
                                <span>{record.description}</span>
                                <span className="text-xs text-muted-foreground">
                                    {[
                                        record.provider,
                                        record.cost !== null
                                            ? format.currency(record.cost)
                                            : null,
                                        record.next_due_on
                                            ? `Próximo: ${format.civilDate(record.next_due_on)}`
                                            : null,
                                        record.author
                                            ? `Registró: ${record.author}`
                                            : null,
                                    ]
                                        .filter(Boolean)
                                        .join(' · ')}
                                </span>
                            </li>
                        ))}
                    </ul>
                )}
            </CardContent>
        </Card>
    );
}
