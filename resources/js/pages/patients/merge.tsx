import { Head, Link, router, setLayoutProps, usePage } from '@inertiajs/react';
import { ArrowLeftRight, CircleAlert, GitMerge } from 'lucide-react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import ConfirmDialog from '@/components/shared/confirm-dialog';
import PageContainer from '@/components/shared/page-container';
import PageHeader from '@/components/shared/page-header';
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
import { Label } from '@/components/ui/label';
import { useRegionalFormat } from '@/hooks/use-regional-format';
import { index, show } from '@/routes/patients';
import { create, store } from '@/routes/patients/merge';
import type { PatientComparison } from '@/types';

type Props = {
    /** The record that is kept. */
    target: PatientComparison;
    /** The duplicate that is merged and becomes read only. */
    source: PatientComparison;
    conflicts: string[];
    conflictMessage: string | null;
    /** Empty fields of the target that take the duplicate's value. */
    fieldsToFill: string[];
};

const FIELD_LABELS: Record<string, string> = {
    sex: 'sexo',
    phone: 'teléfono',
    email: 'correo',
    address: 'dirección',
    address_reference: 'referencia',
    ubigeo: 'ubigeo',
    photo_path: 'foto',
};

type Row = {
    label: string;
    value: (patient: PatientComparison) => string;
    /** Registration metadata always differs: not marked. */
    informative?: boolean;
};

export default function PatientMerge({
    target,
    source,
    conflictMessage,
    fieldsToFill,
}: Props) {
    const format = useRegionalFormat();
    const { errors } = usePage().props as { errors: Record<string, string> };
    const [reason, setReason] = useState('');
    const [busy, setBusy] = useState(false);

    setLayoutProps({
        breadcrumbs: [
            { title: 'Pacientes', href: index() },
            { title: target.code, href: show(target.id) },
            {
                title: 'Fusionar',
                href: create({ patient: target.id, duplicate: source.id }),
            },
        ],
    });

    const rows: Row[] = [
        { label: 'Nombre completo', value: (p) => p.full_name },
        {
            label: 'Fecha de nacimiento',
            value: (p) => `${format.civilDate(p.birth_date)} (${p.age} años)`,
        },
        { label: 'Sexo', value: (p) => p.sex ?? '—' },
        {
            label: 'Documentos',
            value: (p) =>
                p.identifiers.length > 0
                    ? p.identifiers.join(', ')
                    : 'Sin documento',
        },
        { label: 'Teléfono', value: (p) => p.phone ?? '—' },
        { label: 'Correo', value: (p) => p.email ?? '—' },
        { label: 'Dirección', value: (p) => p.address ?? '—' },
        { label: 'Referencia', value: (p) => p.address_reference ?? '—' },
        { label: 'Ubigeo', value: (p) => p.ubigeo ?? '—' },
        { label: 'Foto', value: (p) => (p.has_photo ? 'Sí' : 'No') },
        {
            label: 'Representantes',
            value: (p) => String(p.guardians_count),
        },
        { label: 'Contactos', value: (p) => String(p.contacts_count) },
        {
            label: 'Registrado en',
            value: (p) => p.registered_branch ?? '—',
            informative: true,
        },
        {
            label: 'Fecha de registro',
            value: (p) => (p.created_at ? format.dateTime(p.created_at) : '—'),
            informative: true,
        },
    ];

    const merge = (close: () => void) =>
        router.post(
            store.url({ patient: target.id, duplicate: source.id }),
            { reason },
            {
                preserveScroll: true,
                onStart: () => setBusy(true),
                onFinish: () => {
                    setBusy(false);
                    close();
                },
            },
        );

    const column = (patient: PatientComparison, kept: boolean) => (
        <Card className="shadow-card">
            <CardHeader>
                <CardTitle className="flex flex-wrap items-center gap-2 font-display text-lg">
                    <span className="font-mono text-base">{patient.code}</span>
                    {kept ? (
                        <Badge variant="secondary">Se conserva</Badge>
                    ) : (
                        <Badge variant="outline">Se fusiona</Badge>
                    )}
                </CardTitle>
                <CardDescription>
                    <Link
                        href={show(patient.id)}
                        className="underline underline-offset-2"
                    >
                        Abrir ficha
                    </Link>
                </CardDescription>
            </CardHeader>
            <CardContent>
                <dl className="grid gap-3 text-sm">
                    {rows.map((row) => {
                        const differs =
                            !row.informative &&
                            row.value(target) !== row.value(source);

                        return (
                            <div key={row.label} className="grid gap-0.5">
                                <dt className="flex items-center gap-2 text-xs text-muted-foreground">
                                    {row.label}
                                    {differs && (
                                        <span className="inline-flex items-center gap-1 font-medium text-warning">
                                            <CircleAlert
                                                className="size-3"
                                                aria-hidden="true"
                                            />
                                            Distinto
                                        </span>
                                    )}
                                </dt>
                                <dd className="break-words">
                                    {row.value(patient)}
                                </dd>
                            </div>
                        );
                    })}
                </dl>
            </CardContent>
        </Card>
    );

    return (
        <>
            <Head title={`Fusionar ${source.code} en ${target.code}`} />

            <PageContainer className="max-w-5xl">
                <PageHeader
                    title="Fusionar registros"
                    description={`Se conserva ${target.code} y ${source.code} queda como registro fusionado, solo para consulta.`}
                    actions={
                        <Button asChild variant="outline">
                            <Link
                                href={create({
                                    patient: source.id,
                                    duplicate: target.id,
                                })}
                            >
                                <ArrowLeftRight aria-hidden="true" />
                                Conservar {source.code}
                            </Link>
                        </Button>
                    }
                />

                {conflictMessage && (
                    <Alert variant="destructive">
                        <CircleAlert aria-hidden="true" />
                        <AlertTitle>No se pueden fusionar</AlertTitle>
                        <AlertDescription>{conflictMessage}</AlertDescription>
                    </Alert>
                )}

                <div className="grid items-start gap-6 md:grid-cols-2">
                    {column(target, true)}
                    {column(source, false)}
                </div>

                {!conflictMessage && (
                    <Card className="shadow-card">
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2 font-display text-lg">
                                <GitMerge
                                    className="size-5 text-brand-secondary-strong"
                                    aria-hidden="true"
                                />
                                Qué pasará
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="grid gap-5">
                            <ul className="grid list-disc gap-1.5 pl-5 text-sm">
                                <li>
                                    Los documentos, contactos y representantes
                                    de {source.code} pasan a {target.code}.
                                </li>
                                {fieldsToFill.length > 0 && (
                                    <li>
                                        {target.code} tomará de {source.code}:{' '}
                                        {fieldsToFill
                                            .map(
                                                (field) =>
                                                    FIELD_LABELS[field] ??
                                                    field,
                                            )
                                            .join(', ')}
                                        .
                                    </li>
                                )}
                                <li>
                                    El nombre y la fecha de nacimiento de{' '}
                                    {target.code} no cambian.
                                </li>
                                <li>
                                    {source.code} queda como registro fusionado.
                                    La fusión no se puede deshacer desde el
                                    sistema y queda registrada con su motivo.
                                </li>
                            </ul>
                            <div className="grid gap-2">
                                <Label htmlFor="reason">Motivo</Label>
                                <textarea
                                    id="reason"
                                    name="reason"
                                    value={reason}
                                    onChange={(event) =>
                                        setReason(event.target.value)
                                    }
                                    rows={3}
                                    maxLength={500}
                                    aria-describedby="reason-hint"
                                    aria-invalid={
                                        errors.reason ? true : undefined
                                    }
                                    className="min-h-20 w-full rounded-md border border-input bg-background px-3 py-2 text-sm focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                                />
                                <p
                                    id="reason-hint"
                                    className="text-xs text-muted-foreground"
                                >
                                    Ej.: registro duplicado en recepción; el
                                    paciente confirmó sus datos.
                                </p>
                                <InputError message={errors.reason} />
                                <InputError message={errors.branch} />
                            </div>
                            <div>
                                <ConfirmDialog
                                    trigger={
                                        <Button
                                            disabled={reason.trim().length < 10}
                                        >
                                            <GitMerge aria-hidden="true" />
                                            Fusionar registros
                                        </Button>
                                    }
                                    title={`¿Fusionar ${source.code} en ${target.code}?`}
                                    description="Esta acción no se puede deshacer desde el sistema."
                                    confirmLabel="Fusionar"
                                    cancelLabel="Volver"
                                    destructive
                                    processing={busy}
                                    onConfirm={merge}
                                />
                                {reason.trim().length < 10 && (
                                    <p className="mt-2 text-xs text-muted-foreground">
                                        Escribe un motivo de al menos 10
                                        caracteres.
                                    </p>
                                )}
                            </div>
                        </CardContent>
                    </Card>
                )}
            </PageContainer>
        </>
    );
}
