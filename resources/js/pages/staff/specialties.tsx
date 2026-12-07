import { Form, Head, Link, router } from '@inertiajs/react';
import { ArrowLeft, Power, Tags } from 'lucide-react';
import { useState } from 'react';
import ConfirmDialog from '@/components/shared/confirm-dialog';
import EmptyState from '@/components/shared/empty-state';
import FormField from '@/components/shared/form-field';
import PageContainer from '@/components/shared/page-container';
import PageHeader from '@/components/shared/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { index as staffIndex } from '@/routes/staff';
import { index, store, update } from '@/routes/staff/specialties';
type Specialty = { id: number; name: string; is_active: boolean };
export default function Specialties({
    specialties,
    canUpdate,
}: {
    specialties: Specialty[];
    canUpdate: boolean;
}) {
    const [busy, setBusy] = useState(false);
    return (
        <>
            <Head title="Especialidades" />
            <PageContainer className="max-w-4xl">
                <Button variant="ghost" asChild className="w-fit">
                    <Link href={staffIndex()}>
                        <ArrowLeft aria-hidden="true" />
                        Volver al personal
                    </Link>
                </Button>
                <PageHeader
                    title="Especialidades"
                    description="Catálogo compartido por los profesionales de la clínica. Desactivar conserva las asignaciones existentes."
                />
                {canUpdate && (
                    <Card>
                        <CardHeader>
                            <CardTitle>Registrar especialidad</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <Form
                                {...store.form()}
                                options={{ preserveScroll: true }}
                                resetOnSuccess
                            >
                                {({ processing, errors }) => (
                                    <fieldset
                                        disabled={processing}
                                        className="grid gap-4"
                                    >
                                        <legend className="sr-only">
                                            Nueva especialidad
                                        </legend>
                                        <input
                                            type="hidden"
                                            name="is_active"
                                            value="1"
                                        />
                                        <FormField
                                            id="new-specialty"
                                            label="Nombre de la especialidad"
                                            error={errors.name}
                                        >
                                            {(control) => (
                                                <Input
                                                    {...control}
                                                    name="name"
                                                    required
                                                    maxLength={120}
                                                    className="min-h-11"
                                                />
                                            )}
                                        </FormField>
                                        <Button
                                            type="submit"
                                            disabled={processing}
                                            className="min-h-11 w-fit"
                                        >
                                            {processing
                                                ? 'Guardando…'
                                                : 'Registrar especialidad'}
                                        </Button>
                                    </fieldset>
                                )}
                            </Form>
                        </CardContent>
                    </Card>
                )}
                {specialties.length === 0 ? (
                    <EmptyState
                        icon={Tags}
                        title="Aún no hay especialidades"
                        description="Registra las especialidades que utiliza la clínica."
                    />
                ) : (
                    <div className="divide-y divide-border rounded-xl border border-border bg-card">
                        {specialties.map((specialty) => (
                            <article
                                key={specialty.id}
                                className="grid gap-4 p-4"
                            >
                                <div className="flex flex-wrap items-center justify-between gap-3">
                                    <h2 className="font-semibold break-words">
                                        {specialty.name}
                                    </h2>
                                    <Badge variant="outline">
                                        {specialty.is_active
                                            ? 'Activa'
                                            : 'Inactiva'}
                                    </Badge>
                                </div>
                                {canUpdate && (
                                    <>
                                        <Form
                                            key={JSON.stringify(specialty)}
                                            {...update.form(specialty.id)}
                                            options={{ preserveScroll: true }}
                                        >
                                            {({ processing, errors }) => (
                                                <fieldset
                                                    disabled={processing}
                                                    className="flex flex-wrap items-end gap-3"
                                                >
                                                    <legend className="sr-only">
                                                        Editar {specialty.name}
                                                    </legend>
                                                    <input
                                                        type="hidden"
                                                        name="is_active"
                                                        value={
                                                            specialty.is_active
                                                                ? '1'
                                                                : '0'
                                                        }
                                                    />
                                                    <FormField
                                                        id={`specialty-${specialty.id}`}
                                                        label="Nombre"
                                                        error={errors.name}
                                                        className="min-w-0 flex-1"
                                                    >
                                                        {(control) => (
                                                            <Input
                                                                {...control}
                                                                name="name"
                                                                defaultValue={
                                                                    specialty.name
                                                                }
                                                                required
                                                                maxLength={120}
                                                                className="min-h-11"
                                                            />
                                                        )}
                                                    </FormField>
                                                    <Button
                                                        type="submit"
                                                        variant="outline"
                                                        disabled={processing}
                                                        className="min-h-11"
                                                    >
                                                        {processing
                                                            ? 'Guardando…'
                                                            : 'Guardar nombre'}
                                                    </Button>
                                                </fieldset>
                                            )}
                                        </Form>
                                        <ConfirmDialog
                                            trigger={
                                                <Button
                                                    type="button"
                                                    variant="outline"
                                                    className="min-h-11 w-fit"
                                                    disabled={busy}
                                                >
                                                    <Power aria-hidden="true" />
                                                    {specialty.is_active
                                                        ? 'Desactivar'
                                                        : 'Activar'}
                                                </Button>
                                            }
                                            title={`¿${specialty.is_active ? 'Desactivar' : 'Activar'} ${specialty.name}?`}
                                            description={
                                                specialty.is_active
                                                    ? 'Se conservarán las asignaciones actuales. No se podrá agregar esta especialidad a otros perfiles mientras esté inactiva.'
                                                    : 'La especialidad volverá a estar disponible para asignaciones.'
                                            }
                                            confirmLabel={
                                                specialty.is_active
                                                    ? 'Desactivar especialidad'
                                                    : 'Activar especialidad'
                                            }
                                            destructive={specialty.is_active}
                                            processing={busy}
                                            onConfirm={(close) =>
                                                router.put(
                                                    update.url(specialty.id),
                                                    {
                                                        name: specialty.name,
                                                        is_active:
                                                            !specialty.is_active,
                                                    },
                                                    {
                                                        preserveScroll: true,
                                                        onStart: () =>
                                                            setBusy(true),
                                                        onFinish: () =>
                                                            setBusy(false),
                                                        onSuccess: () =>
                                                            close(),
                                                    },
                                                )
                                            }
                                        />
                                    </>
                                )}
                            </article>
                        ))}
                    </div>
                )}
            </PageContainer>
        </>
    );
}
Specialties.layout = {
    breadcrumbs: [
        { title: 'Personal', href: staffIndex() },
        { title: 'Especialidades', href: index() },
    ],
};
