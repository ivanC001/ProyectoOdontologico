import { Form } from '@inertiajs/react';
import { Pencil, Plus, UsersRound } from 'lucide-react';
import { useState } from 'react';
import type { ReactNode } from 'react';
import InputError from '@/components/input-error';
import CheckboxField from '@/components/patients/checkbox-field';
import RemoveItemButton from '@/components/patients/remove-item-button';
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
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { destroy, store, update } from '@/routes/patients/guardians';
import type { PatientGuardianItem, PatientOption } from '@/types';

const selectClass =
    'min-h-11 w-full rounded-md border border-input bg-background px-3 text-sm focus-visible:ring-2 focus-visible:ring-ring';

function GuardianDialog({
    patientId,
    guardian,
    relationships,
    documentTypes,
    trigger,
}: {
    patientId: number;
    guardian: PatientGuardianItem | null;
    relationships: PatientOption[];
    documentTypes: PatientOption[];
    trigger: ReactNode;
}) {
    const [open, setOpen] = useState(false);

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>{trigger}</DialogTrigger>
            <DialogContent className="max-h-[90dvh] overflow-y-auto">
                <DialogTitle>
                    {guardian
                        ? `Editar a ${guardian.name}`
                        : 'Nuevo representante'}
                </DialogTitle>
                <DialogDescription>
                    Registra un teléfono o un correo para poder contactarlo.
                </DialogDescription>
                <Form
                    {...(guardian
                        ? update.form({
                              patient: patientId,
                              guardian: guardian.id,
                          })
                        : store.form(patientId))}
                    options={{ preserveScroll: true }}
                    onSuccess={() => setOpen(false)}
                    className="grid gap-4"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid items-start gap-4 sm:grid-cols-[1fr_12rem]">
                                <FormField
                                    id="guardian-name"
                                    label="Nombre completo"
                                    error={errors.name}
                                >
                                    {(control) => (
                                        <Input
                                            {...control}
                                            name="name"
                                            defaultValue={guardian?.name}
                                            required
                                            maxLength={120}
                                            autoComplete="off"
                                            className="min-h-11"
                                        />
                                    )}
                                </FormField>
                                <FormField
                                    id="guardian-relationship"
                                    label="Relación"
                                    error={errors.relationship}
                                >
                                    {(control) => (
                                        <select
                                            {...control}
                                            name="relationship"
                                            defaultValue={
                                                guardian?.relationship ??
                                                relationships[0]?.value
                                            }
                                            className={selectClass}
                                        >
                                            {relationships.map((option) => (
                                                <option
                                                    key={option.value}
                                                    value={option.value}
                                                >
                                                    {option.label}
                                                </option>
                                            ))}
                                        </select>
                                    )}
                                </FormField>
                            </div>
                            <div className="grid items-start gap-4 sm:grid-cols-[13rem_1fr]">
                                <FormField
                                    id="guardian-document-type"
                                    label="Documento (opcional)"
                                    error={errors.document_type}
                                >
                                    {(control) => (
                                        <select
                                            {...control}
                                            name="document_type"
                                            defaultValue={
                                                guardian?.document_type ?? ''
                                            }
                                            className={selectClass}
                                        >
                                            <option value="">
                                                Sin documento
                                            </option>
                                            {documentTypes.map((option) => (
                                                <option
                                                    key={option.value}
                                                    value={option.value}
                                                >
                                                    {option.label}
                                                </option>
                                            ))}
                                        </select>
                                    )}
                                </FormField>
                                <FormField
                                    id="guardian-document-number"
                                    label="Número de documento"
                                    error={errors.document_number}
                                >
                                    {(control) => (
                                        <Input
                                            {...control}
                                            name="document_number"
                                            defaultValue={
                                                guardian?.document_number ?? ''
                                            }
                                            maxLength={24}
                                            autoComplete="off"
                                            className="min-h-11 font-mono uppercase"
                                        />
                                    )}
                                </FormField>
                            </div>
                            <div className="grid items-start gap-4 sm:grid-cols-2">
                                <FormField
                                    id="guardian-phone"
                                    label="Teléfono"
                                    error={errors.phone}
                                >
                                    {(control) => (
                                        <Input
                                            {...control}
                                            name="phone"
                                            type="tel"
                                            defaultValue={guardian?.phone ?? ''}
                                            maxLength={30}
                                            autoComplete="off"
                                            className="min-h-11"
                                        />
                                    )}
                                </FormField>
                                <FormField
                                    id="guardian-email"
                                    label="Correo electrónico"
                                    error={errors.email}
                                >
                                    {(control) => (
                                        <Input
                                            {...control}
                                            name="email"
                                            type="email"
                                            defaultValue={guardian?.email ?? ''}
                                            maxLength={255}
                                            autoComplete="off"
                                            className="min-h-11"
                                        />
                                    )}
                                </FormField>
                            </div>
                            <CheckboxField
                                id="guardian-primary"
                                name="is_primary"
                                label="Representante principal"
                                hint="El primer representante siempre es el principal."
                                defaultChecked={guardian?.is_primary ?? false}
                                error={errors.is_primary}
                            />
                            <InputError message={errors.branch} />
                            <DialogFooter>
                                <Button type="submit" disabled={processing}>
                                    {guardian
                                        ? 'Guardar cambios'
                                        : 'Registrar representante'}
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}

/**
 * Legal representatives of a patient (required in practice for minors).
 */
export default function GuardiansCard({
    patientId,
    guardians,
    relationships,
    documentTypes,
    maxGuardians,
    canUpdate,
}: {
    patientId: number;
    guardians: PatientGuardianItem[];
    relationships: PatientOption[];
    documentTypes: PatientOption[];
    maxGuardians: number;
    canUpdate: boolean;
}) {
    return (
        <Card className="shadow-card">
            <CardHeader className="flex flex-row flex-wrap items-start justify-between gap-3">
                <div className="grid gap-1.5">
                    <CardTitle className="flex items-center gap-2 font-display text-lg">
                        <UsersRound
                            className="size-5 text-brand-secondary-strong"
                            aria-hidden="true"
                        />
                        Representantes
                    </CardTitle>
                    <CardDescription>
                        Representantes legales del paciente. Registrarlos no
                        valida la representación.
                    </CardDescription>
                </div>
                {canUpdate && guardians.length < maxGuardians && (
                    <GuardianDialog
                        patientId={patientId}
                        guardian={null}
                        relationships={relationships}
                        documentTypes={documentTypes}
                        trigger={
                            <Button variant="outline" size="sm">
                                <Plus aria-hidden="true" />
                                Agregar
                            </Button>
                        }
                    />
                )}
            </CardHeader>
            <CardContent>
                {guardians.length === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        Sin representantes registrados.
                    </p>
                ) : (
                    <ul className="grid gap-2">
                        {guardians.map((guardian) => (
                            <li
                                key={guardian.id}
                                className="flex flex-wrap items-start justify-between gap-2 rounded-lg border border-border px-3 py-2 text-sm"
                            >
                                <div className="grid min-w-0 gap-1">
                                    <span className="flex flex-wrap items-center gap-2 font-medium">
                                        {guardian.name}
                                        <span className="font-normal text-muted-foreground">
                                            · {guardian.relationship_label}
                                        </span>
                                        {guardian.is_primary && (
                                            <Badge variant="secondary">
                                                Principal
                                            </Badge>
                                        )}
                                    </span>
                                    <span className="text-xs break-words text-muted-foreground">
                                        {[
                                            guardian.document_label,
                                            guardian.phone,
                                            guardian.email,
                                        ]
                                            .filter(Boolean)
                                            .join(' · ')}
                                    </span>
                                </div>
                                {canUpdate && (
                                    <div className="flex gap-1">
                                        <GuardianDialog
                                            patientId={patientId}
                                            guardian={guardian}
                                            relationships={relationships}
                                            documentTypes={documentTypes}
                                            trigger={
                                                <Button
                                                    variant="ghost"
                                                    size="sm"
                                                    aria-label={`Editar a ${guardian.name}`}
                                                >
                                                    <Pencil aria-hidden="true" />
                                                </Button>
                                            }
                                        />
                                        <RemoveItemButton
                                            url={destroy.url({
                                                patient: patientId,
                                                guardian: guardian.id,
                                            })}
                                            label={`Eliminar a ${guardian.name}`}
                                            title={`¿Eliminar a ${guardian.name} como representante?`}
                                            description="Dejará de figurar como representante del paciente. El cambio queda en la auditoría."
                                        />
                                    </div>
                                )}
                            </li>
                        ))}
                    </ul>
                )}
            </CardContent>
        </Card>
    );
}
