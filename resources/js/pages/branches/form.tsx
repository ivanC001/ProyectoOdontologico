import { Form, Head, Link, router, setLayoutProps } from '@inertiajs/react';
import { CalendarClock, Copy, Info, Lock, MapPin, Power } from 'lucide-react';
import { useState } from 'react';
import ConfirmDialog from '@/components/shared/confirm-dialog';
import FormField from '@/components/shared/form-field';
import InputError from '@/components/input-error';
import PageContainer from '@/components/shared/page-container';
import PageHeader from '@/components/shared/page-header';
import ScheduleSummary from '@/components/shared/schedule-summary';
import WeeklyScheduleEditor from '@/components/shared/weekly-schedule-editor';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Spinner } from '@/components/ui/spinner';
import { edit as editClinic } from '@/routes/clinic';
import { index, show, store, update } from '@/routes/branches';
import { copy } from '@/routes/branches/schedule';
import { update as updateStatus } from '@/routes/branches/status';
import type { BranchDetail, BranchOption, ScheduleInterval } from '@/types';

type Props = {
    branch: BranchDetail | null;
    schedule: ScheduleInterval[];
    clinicSchedule: ScheduleInterval[];
    otherBranches: BranchOption[];
    canUpdate: boolean;
    canChangeStatus: boolean;
    /** Designating the main branch requires the global edit permission. */
    canDesignateMain: boolean;
    isFirstBranch: boolean;
};

export default function BranchForm({
    branch,
    schedule,
    clinicSchedule,
    otherBranches,
    canUpdate,
    canChangeStatus,
    canDesignateMain,
    isFirstBranch,
}: Props) {
    const [inheritsSchedule, setInheritsSchedule] = useState(
        branch?.uses_clinic_schedule ?? true,
    );
    const [sourceBranchId, setSourceBranchId] = useState<string>('');
    const [busy, setBusy] = useState(false);

    setLayoutProps({
        breadcrumbs: [
            { title: 'Sucursales', href: index() },
            branch
                ? { title: branch.name, href: show(branch.id) }
                : { title: 'Nueva sucursal', href: index() },
        ],
    });

    const changeStatus = (close: () => void) => {
        if (!branch) {
            return;
        }

        router.patch(
            updateStatus.url(branch.id),
            { is_active: !branch.is_active },
            {
                preserveScroll: true,
                onStart: () => setBusy(true),
                onFinish: () => {
                    setBusy(false);
                    close();
                },
            },
        );
    };

    const copySchedule = (close: () => void) => {
        if (!branch || sourceBranchId === '') {
            return;
        }

        router.post(
            copy.url(branch.id),
            { source_branch_id: Number(sourceBranchId) },
            {
                preserveScroll: true,
                onStart: () => setBusy(true),
                onFinish: () => {
                    setBusy(false);
                    close();
                },
                // Sync the schedule source with the copied configuration.
                onSuccess: (page) => {
                    const updated = page.props.branch as BranchDetail | null;

                    if (updated) {
                        setInheritsSchedule(updated.uses_clinic_schedule);
                    }
                },
            },
        );
    };

    const sourceName =
        otherBranches.find((option) => String(option.id) === sourceBranchId)
            ?.name ?? '';

    return (
        <>
            <Head title={branch ? branch.name : 'Nueva sucursal'} />

            <PageContainer className="max-w-5xl">
                <PageHeader
                    title={branch ? branch.name : 'Nueva sucursal'}
                    description={
                        branch ? (
                            <span className="flex flex-wrap items-center gap-2">
                                <span className="font-mono text-xs">
                                    {branch.code}
                                </span>
                                {branch.is_main && (
                                    <Badge className="bg-brand-accent text-brand-accent-foreground">
                                        Sede principal
                                    </Badge>
                                )}
                                {branch.is_active ? (
                                    <Badge variant="secondary">Activa</Badge>
                                ) : (
                                    <Badge variant="outline">Inactiva</Badge>
                                )}
                            </span>
                        ) : (
                            'Registra los datos y el horario de atención de la sucursal.'
                        )
                    }
                    actions={
                        branch &&
                        canChangeStatus &&
                        !branch.is_main && (
                            <ConfirmDialog
                                trigger={
                                    <Button
                                        variant={
                                            branch.is_active
                                                ? 'outline'
                                                : 'default'
                                        }
                                        data-test="toggle-branch-status"
                                    >
                                        <Power aria-hidden="true" />
                                        {branch.is_active
                                            ? 'Desactivar'
                                            : 'Activar'}
                                    </Button>
                                }
                                title={
                                    branch.is_active
                                        ? `¿Desactivar ${branch.name}?`
                                        : `¿Activar ${branch.name}?`
                                }
                                description={
                                    branch.is_active
                                        ? 'La sucursal dejará de estar disponible para nuevas operaciones. Sus datos se conservan y podrás activarla de nuevo.'
                                        : 'La sucursal volverá a estar disponible para nuevas operaciones.'
                                }
                                confirmLabel={
                                    branch.is_active ? 'Desactivar' : 'Activar'
                                }
                                destructive={branch.is_active}
                                processing={busy}
                                onConfirm={changeStatus}
                            />
                        )
                    }
                />

                {!canUpdate && (
                    <Alert role="status">
                        <Lock aria-hidden="true" />
                        <AlertTitle>Solo lectura</AlertTitle>
                        <AlertDescription>
                            Solo los administradores del sistema pueden
                            modificar las sucursales.
                        </AlertDescription>
                    </Alert>
                )}

                {isFirstBranch && (
                    <Alert role="status">
                        <Info aria-hidden="true" />
                        <AlertTitle>Primera sucursal</AlertTitle>
                        <AlertDescription>
                            Será registrada como sede principal de la clínica.
                        </AlertDescription>
                    </Alert>
                )}

                <Form
                    // Remount when the server returns new data so the uncontrolled
                    // fields show the normalized values (e.g. upper-case code).
                    key={JSON.stringify(branch)}
                    {...(branch ? update.form(branch.id) : store.form())}
                    options={{ preserveScroll: true }}
                    className="grid gap-6"
                >
                    {({ processing, errors }) => (
                        <fieldset
                            disabled={!canUpdate || processing}
                            className="grid gap-6"
                        >
                            <legend className="sr-only">
                                Datos de la sucursal
                            </legend>

                            <Card className="shadow-card">
                                <CardHeader>
                                    <CardTitle className="flex items-center gap-2 font-display text-lg">
                                        <MapPin
                                            className="size-5 text-brand-secondary-strong"
                                            aria-hidden="true"
                                        />
                                        Datos de la sucursal
                                    </CardTitle>
                                    <CardDescription>
                                        Identificación, ubicación y contacto.
                                    </CardDescription>
                                </CardHeader>
                                <CardContent className="grid gap-6">
                                    <div className="grid gap-6 md:grid-cols-[12rem_1fr]">
                                        <FormField
                                            id="code"
                                            label="Código"
                                            hint="Ej.: SEDE-01. Mayúsculas, números y guiones."
                                            error={errors.code}
                                        >
                                            {(control) => (
                                                <Input
                                                    {...control}
                                                    name="code"
                                                    defaultValue={branch?.code}
                                                    required
                                                    maxLength={10}
                                                    autoComplete="off"
                                                    className="font-mono uppercase"
                                                />
                                            )}
                                        </FormField>
                                        <FormField
                                            id="name"
                                            label="Nombre"
                                            error={errors.name}
                                        >
                                            {(control) => (
                                                <Input
                                                    {...control}
                                                    name="name"
                                                    defaultValue={branch?.name}
                                                    required
                                                    maxLength={120}
                                                />
                                            )}
                                        </FormField>
                                    </div>

                                    <div className="grid gap-6 md:grid-cols-[1fr_12rem]">
                                        <FormField
                                            id="address"
                                            label="Dirección"
                                            error={errors.address}
                                        >
                                            {(control) => (
                                                <Input
                                                    {...control}
                                                    name="address"
                                                    defaultValue={
                                                        branch?.address
                                                    }
                                                    required
                                                    maxLength={255}
                                                    autoComplete="street-address"
                                                />
                                            )}
                                        </FormField>
                                        <FormField
                                            id="ubigeo"
                                            label="Ubigeo"
                                            hint="Código INEI de 6 dígitos."
                                            error={errors.ubigeo}
                                        >
                                            {(control) => (
                                                <Input
                                                    {...control}
                                                    name="ubigeo"
                                                    defaultValue={
                                                        branch?.ubigeo
                                                    }
                                                    required
                                                    inputMode="numeric"
                                                    maxLength={6}
                                                />
                                            )}
                                        </FormField>
                                    </div>

                                    <div className="grid gap-6 md:grid-cols-2">
                                        <FormField
                                            id="phone"
                                            label="Teléfono"
                                            error={errors.phone}
                                        >
                                            {(control) => (
                                                <Input
                                                    {...control}
                                                    name="phone"
                                                    type="tel"
                                                    defaultValue={
                                                        branch?.phone ?? ''
                                                    }
                                                    maxLength={30}
                                                    autoComplete="tel"
                                                />
                                            )}
                                        </FormField>
                                        <FormField
                                            id="email"
                                            label="Correo electrónico"
                                            error={errors.email}
                                        >
                                            {(control) => (
                                                <Input
                                                    {...control}
                                                    name="email"
                                                    type="email"
                                                    defaultValue={
                                                        branch?.email ?? ''
                                                    }
                                                    maxLength={255}
                                                    autoComplete="email"
                                                />
                                            )}
                                        </FormField>
                                    </div>

                                    {!isFirstBranch && (
                                        <div className="flex items-start gap-3">
                                            <Checkbox
                                                id="is_main"
                                                name="is_main"
                                                value="1"
                                                defaultChecked={
                                                    branch?.is_main ?? false
                                                }
                                                disabled={
                                                    (branch?.is_main ??
                                                        false) ||
                                                    !canDesignateMain
                                                }
                                                aria-describedby="is_main-hint"
                                                aria-invalid={
                                                    errors.is_main
                                                        ? true
                                                        : undefined
                                                }
                                            />
                                            <div className="grid gap-1">
                                                <Label htmlFor="is_main">
                                                    {branch?.is_main
                                                        ? 'Es la sede principal'
                                                        : 'Designar como sede principal'}
                                                </Label>
                                                <p
                                                    id="is_main-hint"
                                                    className="text-xs text-muted-foreground"
                                                >
                                                    {branch?.is_main
                                                        ? 'Para cambiarla, designa otra sucursal como sede principal.'
                                                        : canDesignateMain
                                                          ? 'La sede principal actual dejará de serlo.'
                                                          : 'Solo la administración general puede designar la sede principal.'}
                                                </p>
                                                <InputError
                                                    message={errors.is_main}
                                                />
                                            </div>
                                        </div>
                                    )}
                                </CardContent>
                            </Card>

                            <Card className="shadow-card">
                                <CardHeader>
                                    <CardTitle className="flex items-center gap-2 font-display text-lg">
                                        <CalendarClock
                                            className="size-5 text-brand-secondary-strong"
                                            aria-hidden="true"
                                        />
                                        Horario de atención
                                    </CardTitle>
                                    <CardDescription>
                                        Usa el horario general de la clínica o
                                        define uno propio para esta sucursal.
                                    </CardDescription>
                                </CardHeader>
                                <CardContent className="grid gap-6">
                                    <fieldset className="grid gap-3">
                                        <legend className="sr-only">
                                            Origen del horario
                                        </legend>
                                        <input
                                            type="hidden"
                                            name="uses_clinic_schedule"
                                            value={inheritsSchedule ? '1' : '0'}
                                        />
                                        {[
                                            {
                                                value: true,
                                                label: 'Usar el horario general de la clínica',
                                            },
                                            {
                                                value: false,
                                                label: 'Definir un horario propio',
                                            },
                                        ].map((option) => (
                                            <label
                                                key={String(option.value)}
                                                className="flex cursor-pointer items-center gap-3 rounded-lg border border-border p-3 has-checked:border-brand-secondary has-checked:bg-secondary"
                                            >
                                                <input
                                                    type="radio"
                                                    name="schedule_source"
                                                    checked={
                                                        inheritsSchedule ===
                                                        option.value
                                                    }
                                                    onChange={() =>
                                                        setInheritsSchedule(
                                                            option.value,
                                                        )
                                                    }
                                                    className="size-4 accent-[var(--brand-secondary-strong)]"
                                                />
                                                <span className="text-sm font-medium">
                                                    {option.label}
                                                </span>
                                            </label>
                                        ))}
                                    </fieldset>

                                    {inheritsSchedule ? (
                                        clinicSchedule.length > 0 ? (
                                            <ScheduleSummary
                                                intervals={clinicSchedule}
                                            />
                                        ) : (
                                            <p className="text-sm text-muted-foreground">
                                                La clínica aún no tiene un
                                                horario general.{' '}
                                                <Link
                                                    href={editClinic()}
                                                    className="font-medium text-brand-secondary-strong underline underline-offset-4"
                                                >
                                                    Configúralo en Clínica
                                                </Link>
                                                .
                                            </p>
                                        )
                                    ) : (
                                        <WeeklyScheduleEditor
                                            key={JSON.stringify(schedule)}
                                            initial={schedule}
                                            errors={errors}
                                            disabled={!canUpdate || processing}
                                        />
                                    )}
                                </CardContent>
                            </Card>

                            {canUpdate && (
                                <div className="flex justify-end">
                                    <Button
                                        type="submit"
                                        size="lg"
                                        data-test="save-branch-button"
                                    >
                                        {processing && <Spinner />}
                                        {branch
                                            ? 'Guardar cambios'
                                            : 'Registrar sucursal'}
                                    </Button>
                                </div>
                            )}
                        </fieldset>
                    )}
                </Form>

                {branch && canUpdate && otherBranches.length > 0 && (
                    <Card className="shadow-card">
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2 font-display text-lg">
                                <Copy
                                    className="size-5 text-brand-secondary-strong"
                                    aria-hidden="true"
                                />
                                Copiar horario de otra sucursal
                            </CardTitle>
                            <CardDescription>
                                Solo se copia la configuración del horario. No
                                se copian pacientes, usuarios, caja ni
                                inventario.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="flex flex-col gap-3 sm:flex-row sm:items-end">
                            <div className="grid flex-1 gap-2">
                                <Label htmlFor="source_branch">
                                    Sucursal de origen
                                </Label>
                                <Select
                                    value={sourceBranchId}
                                    onValueChange={setSourceBranchId}
                                >
                                    <SelectTrigger
                                        id="source_branch"
                                        className="w-full"
                                    >
                                        <SelectValue placeholder="Selecciona una sucursal" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {otherBranches.map((option) => (
                                            <SelectItem
                                                key={option.id}
                                                value={String(option.id)}
                                            >
                                                {option.code} · {option.name}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>
                            <ConfirmDialog
                                trigger={
                                    <Button
                                        variant="outline"
                                        disabled={sourceBranchId === ''}
                                    >
                                        <Copy aria-hidden="true" />
                                        Copiar horario
                                    </Button>
                                }
                                title="¿Reemplazar el horario?"
                                description={`El horario de ${branch.name} será reemplazado por la configuración de ${sourceName}. Los cambios no guardados en el formulario se perderán.`}
                                confirmLabel="Copiar horario"
                                processing={busy}
                                onConfirm={copySchedule}
                            />
                        </CardContent>
                    </Card>
                )}
            </PageContainer>
        </>
    );
}
