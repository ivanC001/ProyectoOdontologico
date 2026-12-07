import { Form, router } from '@inertiajs/react';
import { CalendarOff } from 'lucide-react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import ConfirmDialog from '@/components/shared/confirm-dialog';
import EmptyState from '@/components/shared/empty-state';
import FormField from '@/components/shared/form-field';
import { Badge } from '@/components/ui/badge';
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
import { cancel, store } from '@/routes/staff/absences';
import type { StaffAbsence } from '@/types/staff';
const kinds = {
    vacation: 'Vacaciones',
    leave: 'Permiso',
    other: 'Otra ausencia',
};
export default function StaffAbsencesPanel({
    employeeId,
    absences,
    canManage,
}: {
    employeeId: number;
    absences: StaffAbsence[];
    canManage: boolean;
}) {
    const format = useRegionalFormat();
    const [busy, setBusy] = useState(false);
    return (
        <section className="grid gap-6" aria-label="Ausencias y vacaciones">
            {canManage && (
                <Card>
                    <CardHeader>
                        <CardTitle>Registrar ausencia</CardTitle>
                        <CardDescription>
                            Bloquea la disponibilidad de esta persona en todas
                            sus sucursales. Horas en {format.regional.timezone};
                            el fin no está incluido en el periodo.
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <Form
                            {...store.form(employeeId)}
                            options={{ preserveScroll: true }}
                            resetOnSuccess
                        >
                            {({ processing, errors }) => (
                                <fieldset
                                    disabled={processing}
                                    className="grid items-start gap-5 [color-scheme:light] sm:grid-cols-2 dark:[color-scheme:dark]"
                                >
                                    <legend className="sr-only">
                                        Nueva ausencia
                                    </legend>
                                    <FormField
                                        id="absence-kind"
                                        label="Tipo"
                                        error={errors.kind}
                                        className="content-start sm:col-span-2"
                                    >
                                        {(control) => (
                                            <select
                                                {...control}
                                                name="kind"
                                                defaultValue="vacation"
                                                className="min-h-11 w-full rounded-md border border-input bg-background px-3 text-sm focus-visible:ring-2 focus-visible:ring-ring"
                                            >
                                                {Object.entries(kinds).map(
                                                    ([value, label]) => (
                                                        <option
                                                            value={value}
                                                            key={value}
                                                        >
                                                            {label}
                                                        </option>
                                                    ),
                                                )}
                                            </select>
                                        )}
                                    </FormField>
                                    <FormField
                                        id="absence-start"
                                        label="Desde"
                                        error={errors.starts_at_local}
                                        className="content-start"
                                    >
                                        {(control) => (
                                            <Input
                                                {...control}
                                                name="starts_at_local"
                                                type="datetime-local"
                                                required
                                                className="min-h-11"
                                            />
                                        )}
                                    </FormField>
                                    <FormField
                                        id="absence-end"
                                        label="Hasta (no incluido)"
                                        error={errors.ends_at_local}
                                        className="content-start"
                                    >
                                        {(control) => (
                                            <Input
                                                {...control}
                                                name="ends_at_local"
                                                type="datetime-local"
                                                required
                                                className="min-h-11"
                                            />
                                        )}
                                    </FormField>
                                    <FormField
                                        id="absence-reason"
                                        label="Motivo (opcional)"
                                        error={errors.reason}
                                        className="content-start sm:col-span-2"
                                        hint="Incluye solo la información laboral necesaria."
                                    >
                                        {(control) => (
                                            <Input
                                                {...control}
                                                name="reason"
                                                maxLength={1000}
                                                autoComplete="off"
                                                className="min-h-11"
                                            />
                                        )}
                                    </FormField>
                                    <InputError message={errors.branch_id} />
                                    <Button
                                        type="submit"
                                        className="min-h-11 w-fit sm:col-span-2"
                                        disabled={processing}
                                    >
                                        {processing
                                            ? 'Registrando…'
                                            : 'Registrar ausencia'}
                                    </Button>
                                </fieldset>
                            )}
                        </Form>
                    </CardContent>
                </Card>
            )}
            {absences.length === 0 ? (
                <EmptyState
                    icon={CalendarOff}
                    title="Sin ausencias registradas"
                    description="Aquí se conservarán los permisos, vacaciones y sus cancelaciones."
                />
            ) : (
                <div className="divide-y divide-border rounded-xl border border-border bg-card">
                    {absences.map((absence) => (
                        <article
                            key={absence.id}
                            className="flex flex-wrap items-center justify-between gap-4 p-4"
                        >
                            <div className="min-w-0 space-y-1">
                                <h2 className="font-semibold">
                                    {kinds[absence.kind]}
                                </h2>
                                <p className="text-sm text-muted-foreground">
                                    {format.dateTime(absence.starts_at)} —{' '}
                                    {format.dateTime(absence.ends_at)}
                                </p>
                                {absence.reason && (
                                    <p className="max-w-prose text-sm break-words">
                                        {absence.reason}
                                    </p>
                                )}
                                <Badge variant="outline">
                                    {absence.cancelled_at
                                        ? 'Cancelada'
                                        : 'Registrada'}
                                </Badge>
                            </div>
                            {canManage && !absence.cancelled_at && (
                                <ConfirmDialog
                                    trigger={
                                        <Button
                                            type="button"
                                            variant="outline"
                                            disabled={busy}
                                        >
                                            Cancelar ausencia
                                        </Button>
                                    }
                                    title="¿Cancelar esta ausencia?"
                                    description="Dejará de bloquear la disponibilidad. El periodo y el motivo se conservarán en el historial."
                                    confirmLabel="Cancelar ausencia"
                                    destructive
                                    processing={busy}
                                    onConfirm={(close) =>
                                        router.patch(
                                            cancel.url({
                                                employee: employeeId,
                                                absence: absence.id,
                                            }),
                                            {},
                                            {
                                                preserveScroll: true,
                                                onStart: () => setBusy(true),
                                                onFinish: () => setBusy(false),
                                                onSuccess: () => close(),
                                            },
                                        )
                                    }
                                />
                            )}
                        </article>
                    ))}
                </div>
            )}
        </section>
    );
}
