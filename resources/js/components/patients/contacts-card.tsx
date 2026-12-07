import { Form } from '@inertiajs/react';
import { Pencil, PhoneCall, Plus } from 'lucide-react';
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
import { destroy, store, update } from '@/routes/patients/contacts';
import type { PatientContactItem } from '@/types';

function ContactDialog({
    patientId,
    contact,
    trigger,
}: {
    patientId: number;
    contact: PatientContactItem | null;
    trigger: ReactNode;
}) {
    const [open, setOpen] = useState(false);

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>{trigger}</DialogTrigger>
            <DialogContent>
                <DialogTitle>
                    {contact ? `Editar a ${contact.name}` : 'Nuevo contacto'}
                </DialogTitle>
                <DialogDescription>
                    Persona a la que la clínica puede llamar, por ejemplo en una
                    emergencia.
                </DialogDescription>
                <Form
                    {...(contact
                        ? update.form({
                              patient: patientId,
                              contact: contact.id,
                          })
                        : store.form(patientId))}
                    options={{ preserveScroll: true }}
                    onSuccess={() => setOpen(false)}
                    className="grid gap-4"
                >
                    {({ processing, errors }) => (
                        <>
                            <FormField
                                id="contact-name"
                                label="Nombre completo"
                                error={errors.name}
                            >
                                {(control) => (
                                    <Input
                                        {...control}
                                        name="name"
                                        defaultValue={contact?.name}
                                        required
                                        maxLength={120}
                                        autoComplete="off"
                                        className="min-h-11"
                                    />
                                )}
                            </FormField>
                            <div className="grid items-start gap-4 sm:grid-cols-2">
                                <FormField
                                    id="contact-relationship"
                                    label="Relación"
                                    hint="Ej.: esposa, hijo, vecina."
                                    error={errors.relationship}
                                >
                                    {(control) => (
                                        <Input
                                            {...control}
                                            name="relationship"
                                            defaultValue={contact?.relationship}
                                            required
                                            maxLength={60}
                                            autoComplete="off"
                                            className="min-h-11"
                                        />
                                    )}
                                </FormField>
                                <FormField
                                    id="contact-phone"
                                    label="Teléfono"
                                    error={errors.phone}
                                >
                                    {(control) => (
                                        <Input
                                            {...control}
                                            name="phone"
                                            type="tel"
                                            defaultValue={contact?.phone}
                                            required
                                            maxLength={30}
                                            autoComplete="off"
                                            className="min-h-11"
                                        />
                                    )}
                                </FormField>
                            </div>
                            <CheckboxField
                                id="contact-emergency"
                                name="is_emergency"
                                label="Contacto de emergencia"
                                defaultChecked={contact?.is_emergency ?? true}
                                error={errors.is_emergency}
                            />
                            <InputError message={errors.branch} />
                            <DialogFooter>
                                <Button type="submit" disabled={processing}>
                                    {contact
                                        ? 'Guardar cambios'
                                        : 'Registrar contacto'}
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
 * Contact people of a patient (emergency or others).
 */
export default function ContactsCard({
    patientId,
    contacts,
    maxContacts,
    canUpdate,
}: {
    patientId: number;
    contacts: PatientContactItem[];
    maxContacts: number;
    canUpdate: boolean;
}) {
    return (
        <Card className="shadow-card">
            <CardHeader className="flex flex-row flex-wrap items-start justify-between gap-3">
                <div className="grid gap-1.5">
                    <CardTitle className="flex items-center gap-2 font-display text-lg">
                        <PhoneCall
                            className="size-5 text-brand-secondary-strong"
                            aria-hidden="true"
                        />
                        Contactos
                    </CardTitle>
                    <CardDescription>
                        Personas a las que avisar en una emergencia.
                    </CardDescription>
                </div>
                {canUpdate && contacts.length < maxContacts && (
                    <ContactDialog
                        patientId={patientId}
                        contact={null}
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
                {contacts.length === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        Sin contactos registrados.
                    </p>
                ) : (
                    <ul className="grid gap-2">
                        {contacts.map((contact) => (
                            <li
                                key={contact.id}
                                className="flex flex-wrap items-start justify-between gap-2 rounded-lg border border-border px-3 py-2 text-sm"
                            >
                                <div className="grid min-w-0 gap-1">
                                    <span className="flex flex-wrap items-center gap-2 font-medium">
                                        {contact.name}
                                        <span className="font-normal text-muted-foreground">
                                            · {contact.relationship}
                                        </span>
                                        {contact.is_emergency && (
                                            <Badge variant="secondary">
                                                Emergencia
                                            </Badge>
                                        )}
                                    </span>
                                    <span className="text-xs text-muted-foreground">
                                        {contact.phone}
                                    </span>
                                </div>
                                {canUpdate && (
                                    <div className="flex gap-1">
                                        <ContactDialog
                                            patientId={patientId}
                                            contact={contact}
                                            trigger={
                                                <Button
                                                    variant="ghost"
                                                    size="sm"
                                                    aria-label={`Editar a ${contact.name}`}
                                                >
                                                    <Pencil aria-hidden="true" />
                                                </Button>
                                            }
                                        />
                                        <RemoveItemButton
                                            url={destroy.url({
                                                patient: patientId,
                                                contact: contact.id,
                                            })}
                                            label={`Eliminar a ${contact.name}`}
                                            title={`¿Eliminar a ${contact.name} de los contactos?`}
                                            description="El contacto se quitará de la ficha. El cambio queda en la auditoría."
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
