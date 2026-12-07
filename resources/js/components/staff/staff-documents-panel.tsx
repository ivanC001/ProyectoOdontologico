import { Form, router } from '@inertiajs/react';
import { Archive, Download, FileText } from 'lucide-react';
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
import { archive, download, store } from '@/routes/staff/documents';
import type { StaffDocument } from '@/types/staff';
export default function StaffDocumentsPanel({
    employeeId,
    documents,
    canManage,
}: {
    employeeId: number;
    documents: StaffDocument[];
    canManage: boolean;
}) {
    const format = useRegionalFormat();
    const [busy, setBusy] = useState(false);
    return (
        <section className="grid gap-6" aria-label="Documentación laboral">
            {canManage && (
                <Card>
                    <CardHeader>
                        <CardTitle>Agregar documento</CardTitle>
                        <CardDescription>
                            Archivo privado. Admite PDF, JPG o PNG de hasta 2
                            MB.
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <Form
                            {...store.form(employeeId)}
                            encType="multipart/form-data"
                            options={{ preserveScroll: true }}
                            resetOnSuccess
                        >
                            {({ processing, errors }) => (
                                <fieldset
                                    disabled={processing}
                                    className="grid gap-5"
                                >
                                    <legend className="sr-only">
                                        Nuevo documento
                                    </legend>
                                    <FormField
                                        id="document-title"
                                        label="Título"
                                        error={errors.title}
                                    >
                                        {(control) => (
                                            <Input
                                                {...control}
                                                name="title"
                                                required
                                                maxLength={160}
                                                className="min-h-11"
                                            />
                                        )}
                                    </FormField>
                                    <FormField
                                        id="document-file"
                                        label="Archivo"
                                        error={errors.document}
                                    >
                                        {(control) => (
                                            <Input
                                                {...control}
                                                type="file"
                                                name="document"
                                                accept="application/pdf,image/jpeg,image/png"
                                                required
                                                className="min-h-11"
                                            />
                                        )}
                                    </FormField>
                                    <InputError message={errors.branch_id} />
                                    <Button
                                        type="submit"
                                        disabled={processing}
                                        className="min-h-11 w-fit"
                                    >
                                        {processing
                                            ? 'Subiendo…'
                                            : 'Guardar documento privado'}
                                    </Button>
                                </fieldset>
                            )}
                        </Form>
                    </CardContent>
                </Card>
            )}
            {documents.length === 0 ? (
                <EmptyState
                    icon={FileText}
                    title="Sin documentos registrados"
                    description="Los archivos laborales se guardarán con acceso restringido."
                />
            ) : (
                <div className="divide-y divide-border rounded-xl border border-border bg-card">
                    {documents.map((document) => (
                        <article
                            key={document.id}
                            className="flex flex-wrap items-center justify-between gap-4 p-4"
                        >
                            <div className="min-w-0 flex-1 space-y-1">
                                <h2 className="font-semibold break-words">
                                    {document.title}
                                </h2>
                                <p className="text-sm text-muted-foreground">
                                    {format.dateTime(document.created_at)} ·{' '}
                                    {Math.ceil(document.size / 1024)} KB
                                </p>
                                {document.archived_at && (
                                    <Badge variant="outline">Archivado</Badge>
                                )}
                            </div>
                            <div className="flex flex-wrap gap-2">
                                <Button asChild variant="outline">
                                    <a
                                        href={download.url({
                                            employee: employeeId,
                                            document: document.id,
                                        })}
                                    >
                                        <Download aria-hidden="true" />
                                        Descargar
                                        <span className="sr-only">
                                            {' '}
                                            {document.title}
                                        </span>
                                    </a>
                                </Button>
                                {canManage && !document.archived_at && (
                                    <ConfirmDialog
                                        trigger={
                                            <Button
                                                variant="outline"
                                                type="button"
                                                disabled={busy}
                                            >
                                                <Archive aria-hidden="true" />
                                                Archivar
                                            </Button>
                                        }
                                        title="¿Archivar este documento?"
                                        description="El archivo se conservará y seguirá disponible para las personas autorizadas."
                                        confirmLabel="Archivar documento"
                                        processing={busy}
                                        onConfirm={(close) =>
                                            router.patch(
                                                archive.url({
                                                    employee: employeeId,
                                                    document: document.id,
                                                }),
                                                {},
                                                {
                                                    preserveScroll: true,
                                                    onStart: () =>
                                                        setBusy(true),
                                                    onFinish: () =>
                                                        setBusy(false),
                                                    onSuccess: () => close(),
                                                },
                                            )
                                        }
                                    />
                                )}
                            </div>
                        </article>
                    ))}
                </div>
            )}
        </section>
    );
}
