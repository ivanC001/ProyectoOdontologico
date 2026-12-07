import { Form, router } from '@inertiajs/react';
import { Camera, Trash2 } from 'lucide-react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import ConfirmDialog from '@/components/shared/confirm-dialog';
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
import { useInitials } from '@/hooks/use-initials';
import { destroy, store } from '@/routes/patients/photo';

/**
 * Optional photo of the patient. The image comes from an authorized route
 * (never a public file).
 */
export default function PhotoCard({
    patientId,
    name,
    photoUrl,
    canUpdate,
}: {
    patientId: number;
    name: string;
    photoUrl: string | null;
    canUpdate: boolean;
}) {
    const getInitials = useInitials();
    const [busy, setBusy] = useState(false);

    const remove = (close: () => void) =>
        router.delete(destroy.url(patientId), {
            preserveScroll: true,
            onStart: () => setBusy(true),
            onFinish: () => {
                setBusy(false);
                close();
            },
        });

    return (
        <Card className="shadow-card">
            <CardHeader>
                <CardTitle className="flex items-center gap-2 font-display text-lg">
                    <Camera
                        className="size-5 text-brand-secondary-strong"
                        aria-hidden="true"
                    />
                    Foto
                </CardTitle>
                <CardDescription>
                    Opcional. Ayuda a reconocer al paciente en recepción.
                </CardDescription>
            </CardHeader>
            <CardContent className="grid gap-4">
                <div className="flex justify-center">
                    {photoUrl ? (
                        <img
                            src={photoUrl}
                            alt={`Foto de ${name}`}
                            className="aspect-square w-40 rounded-xl border border-border object-cover"
                        />
                    ) : (
                        <div
                            className="flex aspect-square w-40 items-center justify-center rounded-xl border border-dashed border-border bg-secondary font-display text-3xl text-secondary-foreground"
                            role="img"
                            aria-label="Sin foto"
                        >
                            {getInitials(name)}
                        </div>
                    )}
                </div>
                {canUpdate && (
                    <Form
                        {...store.form(patientId)}
                        options={{ preserveScroll: true }}
                        resetOnSuccess
                        className="grid gap-3"
                    >
                        {({ processing, errors }) => (
                            <>
                                <FormField
                                    id="patient-photo"
                                    label={
                                        photoUrl ? 'Cambiar foto' : 'Subir foto'
                                    }
                                    hint="JPG, PNG o WebP de hasta 2 MB."
                                    error={errors.photo}
                                >
                                    {(control) => (
                                        <Input
                                            {...control}
                                            name="photo"
                                            type="file"
                                            accept="image/jpeg,image/png,image/webp"
                                            required
                                            className="min-h-11 py-2"
                                        />
                                    )}
                                </FormField>
                                <InputError message={errors.branch} />
                                <div className="flex flex-wrap gap-2">
                                    <Button
                                        type="submit"
                                        variant="outline"
                                        disabled={processing}
                                    >
                                        Guardar foto
                                    </Button>
                                    {photoUrl && (
                                        <ConfirmDialog
                                            trigger={
                                                <Button
                                                    type="button"
                                                    variant="ghost"
                                                >
                                                    <Trash2 aria-hidden="true" />
                                                    Quitar
                                                </Button>
                                            }
                                            title="¿Quitar la foto?"
                                            description="La foto se eliminará de la ficha del paciente."
                                            confirmLabel="Quitar foto"
                                            cancelLabel="Conservar"
                                            destructive
                                            processing={busy}
                                            onConfirm={remove}
                                        />
                                    )}
                                </div>
                            </>
                        )}
                    </Form>
                )}
            </CardContent>
        </Card>
    );
}
