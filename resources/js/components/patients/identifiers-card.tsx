import { Form } from '@inertiajs/react';
import { IdCard, Pencil, Plus } from 'lucide-react';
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
import { destroy, store, update } from '@/routes/patients/identifiers';
import type { PatientIdentifierItem, PatientOption } from '@/types';

const selectClass =
    'min-h-11 w-full rounded-md border border-input bg-background px-3 text-sm focus-visible:ring-2 focus-visible:ring-ring';

function IdentifierDialog({
    patientId,
    identifier,
    types,
    trigger,
}: {
    patientId: number;
    identifier: PatientIdentifierItem | null;
    /** Types that can be chosen (the patient has one document per type). */
    types: PatientOption[];
    trigger: ReactNode;
}) {
    const [open, setOpen] = useState(false);

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>{trigger}</DialogTrigger>
            <DialogContent>
                <DialogTitle>
                    {identifier ? 'Corregir documento' : 'Nuevo documento'}
                </DialogTitle>
                <DialogDescription>
                    Un documento por tipo. Un número solo puede pertenecer a un
                    paciente de la clínica.
                </DialogDescription>
                <Form
                    {...(identifier
                        ? update.form({
                              patient: patientId,
                              identifier: identifier.id,
                          })
                        : store.form(patientId))}
                    options={{ preserveScroll: true }}
                    onSuccess={() => setOpen(false)}
                    className="grid gap-4"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid items-start gap-4 sm:grid-cols-[13rem_1fr]">
                                <FormField
                                    id="identifier-type"
                                    label="Tipo"
                                    error={errors.type}
                                >
                                    {(control) => (
                                        <select
                                            {...control}
                                            name="type"
                                            defaultValue={
                                                identifier?.type ??
                                                types[0]?.value
                                            }
                                            className={selectClass}
                                        >
                                            {types.map((type) => (
                                                <option
                                                    key={type.value}
                                                    value={type.value}
                                                >
                                                    {type.label}
                                                </option>
                                            ))}
                                        </select>
                                    )}
                                </FormField>
                                <FormField
                                    id="identifier-number"
                                    label="Número"
                                    hint="Los espacios y guiones se quitan solos."
                                    error={errors.number}
                                >
                                    {(control) => (
                                        <Input
                                            {...control}
                                            name="number"
                                            defaultValue={identifier?.number}
                                            required
                                            maxLength={24}
                                            autoComplete="off"
                                            className="min-h-11 font-mono uppercase"
                                        />
                                    )}
                                </FormField>
                            </div>
                            <CheckboxField
                                id="identifier-primary"
                                name="is_primary"
                                label="Documento principal"
                                hint="Es el que se muestra en los listados. El primer documento siempre es el principal."
                                defaultChecked={identifier?.is_primary ?? false}
                                error={errors.is_primary}
                            />
                            <InputError message={errors.branch} />
                            <DialogFooter>
                                <Button type="submit" disabled={processing}>
                                    {identifier
                                        ? 'Guardar cambios'
                                        : 'Registrar documento'}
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
 * Identity documents of a patient (DNI, carné de extranjería, passport).
 */
export default function IdentifiersCard({
    patientId,
    identifiers,
    documentTypes,
    canUpdate,
}: {
    patientId: number;
    identifiers: PatientIdentifierItem[];
    documentTypes: PatientOption[];
    canUpdate: boolean;
}) {
    const used = identifiers.map((identifier) => identifier.type);
    const available = documentTypes.filter(
        (type) => !used.includes(type.value),
    );

    return (
        <Card className="shadow-card">
            <CardHeader className="flex flex-row flex-wrap items-start justify-between gap-3">
                <div className="grid gap-1.5">
                    <CardTitle className="flex items-center gap-2 font-display text-lg">
                        <IdCard
                            className="size-5 text-brand-secondary-strong"
                            aria-hidden="true"
                        />
                        Documentos
                    </CardTitle>
                    <CardDescription>
                        Identifican al paciente en toda la clínica.
                    </CardDescription>
                </div>
                {canUpdate && available.length > 0 && (
                    <IdentifierDialog
                        patientId={patientId}
                        identifier={null}
                        types={available}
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
                {identifiers.length === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        Sin documento registrado.
                    </p>
                ) : (
                    <ul className="grid gap-2">
                        {identifiers.map((identifier) => (
                            <li
                                key={identifier.id}
                                className="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-border px-3 py-2 text-sm"
                            >
                                <div className="grid min-w-0 gap-0.5">
                                    <span className="text-xs text-muted-foreground">
                                        {identifier.type_label}
                                    </span>
                                    <span className="flex flex-wrap items-center gap-2">
                                        <span className="font-mono font-medium">
                                            {identifier.number}
                                        </span>
                                        {identifier.is_primary && (
                                            <Badge variant="secondary">
                                                Principal
                                            </Badge>
                                        )}
                                    </span>
                                </div>
                                {canUpdate && (
                                    <div className="flex gap-1">
                                        <IdentifierDialog
                                            patientId={patientId}
                                            identifier={identifier}
                                            types={documentTypes.filter(
                                                (type) =>
                                                    type.value ===
                                                        identifier.type ||
                                                    !used.includes(type.value),
                                            )}
                                            trigger={
                                                <Button
                                                    variant="ghost"
                                                    size="sm"
                                                    aria-label={`Corregir ${identifier.type_label} ${identifier.number}`}
                                                >
                                                    <Pencil aria-hidden="true" />
                                                </Button>
                                            }
                                        />
                                        <RemoveItemButton
                                            url={destroy.url({
                                                patient: patientId,
                                                identifier: identifier.id,
                                            })}
                                            label={`Eliminar ${identifier.type_label} ${identifier.number}`}
                                            title="¿Eliminar el documento?"
                                            description="Úsalo solo para corregir un documento registrado por error. El cambio queda en la auditoría."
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
