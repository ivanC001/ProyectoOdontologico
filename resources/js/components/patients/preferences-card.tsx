import { Form } from '@inertiajs/react';
import { SlidersHorizontal } from 'lucide-react';
import InputError from '@/components/input-error';
import CheckboxField from '@/components/patients/checkbox-field';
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
import { update } from '@/routes/patients/preferences';
import type {
    PatientBranchOption,
    PatientOption,
    PatientPreferences,
} from '@/types';

const selectClass =
    'min-h-11 w-full rounded-md border border-input bg-background px-3 text-sm focus-visible:ring-2 focus-visible:ring-ring';

/**
 * Preferred branch and channel, reminders and marketing consent. Nothing is
 * sent from here: the agenda and communications modules will read them.
 */
export default function PreferencesCard({
    patientId,
    preferences,
    branches,
    channels,
    canUpdate,
}: {
    patientId: number;
    preferences: PatientPreferences;
    branches: PatientBranchOption[];
    channels: PatientOption[];
    canUpdate: boolean;
}) {
    const format = useRegionalFormat();

    return (
        <Form
            // Remount with the values saved by the server.
            key={JSON.stringify(preferences)}
            {...update.form(patientId)}
            options={{ preserveScroll: true }}
        >
            {({ processing, errors }) => (
                <fieldset
                    disabled={!canUpdate || processing}
                    className="@container"
                >
                    <legend className="sr-only">Preferencias</legend>
                    <Card className="shadow-card">
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2 font-display text-lg">
                                <SlidersHorizontal
                                    className="size-5 text-brand-secondary-strong"
                                    aria-hidden="true"
                                />
                                Preferencias
                            </CardTitle>
                            <CardDescription>
                                Las usarán la agenda y las comunicaciones. Desde
                                aquí no se envía ningún mensaje.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="grid gap-5">
                            <div className="grid items-start gap-4 @lg:grid-cols-2">
                                <FormField
                                    id="preferred_branch_id"
                                    label="Sucursal preferida"
                                    error={errors.preferred_branch_id}
                                >
                                    {(control) => (
                                        <select
                                            {...control}
                                            name="preferred_branch_id"
                                            defaultValue={
                                                preferences.preferred_branch_id ??
                                                ''
                                            }
                                            className={selectClass}
                                        >
                                            <option value="">
                                                Sin preferencia
                                            </option>
                                            {branches.map((branch) => (
                                                <option
                                                    key={branch.id}
                                                    value={branch.id}
                                                >
                                                    {branch.code} ·{' '}
                                                    {branch.name}
                                                    {branch.is_active
                                                        ? ''
                                                        : ' (inactiva)'}
                                                </option>
                                            ))}
                                        </select>
                                    )}
                                </FormField>
                                <FormField
                                    id="contact_channel"
                                    label="Canal de contacto"
                                    error={errors.contact_channel}
                                >
                                    {(control) => (
                                        <select
                                            {...control}
                                            name="contact_channel"
                                            defaultValue={
                                                preferences.contact_channel ??
                                                ''
                                            }
                                            className={selectClass}
                                        >
                                            <option value="">
                                                Sin preferencia
                                            </option>
                                            {channels.map((channel) => (
                                                <option
                                                    key={channel.value}
                                                    value={channel.value}
                                                >
                                                    {channel.label}
                                                </option>
                                            ))}
                                        </select>
                                    )}
                                </FormField>
                            </div>
                            <CheckboxField
                                id="accepts_reminders"
                                name="accepts_reminders"
                                label="Recibe recordatorios de sus citas"
                                defaultChecked={preferences.accepts_reminders}
                                error={errors.accepts_reminders}
                            />
                            <CheckboxField
                                id="accepts_marketing"
                                name="accepts_marketing"
                                label="Acepta comunicaciones comerciales"
                                hint={
                                    preferences.marketing_consent_at
                                        ? `Consentimiento registrado el ${format.dateTime(preferences.marketing_consent_at)}.`
                                        : 'Márcalo solo si el paciente lo autoriza expresamente. Se guarda la fecha del consentimiento.'
                                }
                                defaultChecked={preferences.accepts_marketing}
                                error={errors.accepts_marketing}
                            />
                            <FormField
                                id="preference-notes"
                                label="Observaciones (opcional)"
                                hint="Ej.: prefiere turnos de mañana. No registres datos clínicos aquí."
                                error={errors.notes}
                            >
                                {(control) => (
                                    <Input
                                        {...control}
                                        name="notes"
                                        defaultValue={preferences.notes ?? ''}
                                        maxLength={255}
                                        autoComplete="off"
                                        className="min-h-11"
                                    />
                                )}
                            </FormField>
                            <InputError message={errors.branch} />
                            {canUpdate && (
                                <div>
                                    <Button type="submit">
                                        Guardar preferencias
                                    </Button>
                                </div>
                            )}
                        </CardContent>
                    </Card>
                </fieldset>
            )}
        </Form>
    );
}
