import { Form, Head, Link, setLayoutProps, usePage } from '@inertiajs/react';
import {
    ArrowRightLeft,
    GitMerge,
    Lock,
    MapPin,
    TriangleAlert,
    UserRound,
} from 'lucide-react';
import InputError from '@/components/input-error';
import ContactsCard from '@/components/patients/contacts-card';
import DuplicatesCard from '@/components/patients/duplicates-card';
import GuardiansCard from '@/components/patients/guardians-card';
import IdentifiersCard from '@/components/patients/identifiers-card';
import PhotoCard from '@/components/patients/photo-card';
import PossibleDuplicatesAlert from '@/components/patients/possible-duplicates-alert';
import PreferencesCard from '@/components/patients/preferences-card';
import FormField from '@/components/shared/form-field';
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
import { Input } from '@/components/ui/input';
import { useRegionalFormat } from '@/hooks/use-regional-format';
import { cn } from '@/lib/utils';
import { index, show, store, update } from '@/routes/patients';
import type {
    PatientBranchOption,
    PatientContactItem,
    PatientDetail,
    PatientGuardianItem,
    PatientIdentifierItem,
    PatientMergeItem,
    PatientOperationBranch,
    PatientOptions,
    PatientPreferences,
    PatientSummary,
} from '@/types';

const selectClass =
    'min-h-11 w-full rounded-md border border-input bg-background px-3 text-sm focus-visible:ring-2 focus-visible:ring-ring';

const warningAlertClass =
    'border-warning/40 bg-warning-soft [&>svg]:text-warning';

type Props = {
    patient: PatientDetail | null;
    identifiers: PatientIdentifierItem[];
    contacts: PatientContactItem[];
    guardians: PatientGuardianItem[];
    preferences: PatientPreferences | null;
    merges: PatientMergeItem[];
    /** Possible duplicates (only for users who can merge). */
    duplicates: PatientSummary[];
    /** Branches for the preferred branch. */
    branches: PatientBranchOption[];
    options: PatientOptions;
    limits: { contacts: number; guardians: number };
    operationBranch: PatientOperationBranch | null;
    canUpdate: boolean;
    canMerge: boolean;
};

function yearsLabel(age: number): string {
    return `${age} ${age === 1 ? 'año' : 'años'}`;
}

export default function PatientForm({
    patient,
    identifiers,
    contacts,
    guardians,
    preferences,
    merges,
    duplicates,
    branches,
    options,
    limits,
    operationBranch,
    canUpdate,
    canMerge,
}: Props) {
    const format = useRegionalFormat();
    const { flash } = usePage();
    const possibleDuplicates = flash.possibleDuplicates ?? [];
    const branchAllowed = operationBranch?.allowed ?? false;
    // Changes are recorded in the session branch: without permission there,
    // the file is shown read only.
    const editable = canUpdate && branchAllowed;
    const title = patient ? patient.full_name : 'Nuevo paciente';

    setLayoutProps({
        breadcrumbs: [
            { title: 'Pacientes', href: index() },
            patient
                ? { title: patient.code, href: show(patient.id) }
                : { title: 'Nuevo paciente', href: index() },
        ],
    });

    return (
        <>
            <Head title={title} />

            <PageContainer className={patient ? 'max-w-6xl' : 'max-w-4xl'}>
                <PageHeader
                    title={title}
                    description={
                        patient ? (
                            <span className="flex flex-wrap items-center gap-x-3 gap-y-1">
                                <span className="font-mono text-xs">
                                    {patient.code}
                                </span>
                                <span>
                                    {yearsLabel(patient.age)} (
                                    {format.civilDate(patient.birth_date)})
                                </span>
                                {patient.is_minor && (
                                    <Badge variant="outline">
                                        Menor de edad
                                    </Badge>
                                )}
                                {patient.merged_into && (
                                    <Badge variant="outline">Fusionado</Badge>
                                )}
                                {patient.registered_branch && (
                                    <span>
                                        Registrado en{' '}
                                        {patient.registered_branch.name}
                                    </span>
                                )}
                            </span>
                        ) : (
                            'Busca antes en el registro para no crear duplicados. El documento es opcional.'
                        )
                    }
                />

                {patient?.merged_into && (
                    <Alert role="status">
                        <GitMerge aria-hidden="true" />
                        <AlertTitle>Registro fusionado</AlertTitle>
                        <AlertDescription>
                            <p>
                                Este registro se fusionó en{' '}
                                <Link
                                    href={show(patient.merged_into.id)}
                                    className="font-medium text-foreground underline underline-offset-2"
                                >
                                    {patient.merged_into.code} ·{' '}
                                    {patient.merged_into.name}
                                </Link>
                                {patient.merged_at &&
                                    ` el ${format.dateTime(patient.merged_at)}`}
                                . Se conserva solo para consulta.
                            </p>
                        </AlertDescription>
                    </Alert>
                )}

                {patient && !patient.merged_into && !canUpdate && (
                    <Alert role="status">
                        <Lock aria-hidden="true" />
                        <AlertTitle>Solo lectura</AlertTitle>
                        <AlertDescription>
                            Tu rol permite consultar este paciente, pero no
                            modificarlo.
                        </AlertDescription>
                    </Alert>
                )}

                {canUpdate && !branchAllowed && (
                    <Alert className={warningAlertClass}>
                        <MapPin aria-hidden="true" />
                        <AlertTitle>Cambia de sucursal</AlertTitle>
                        <AlertDescription>
                            {operationBranch
                                ? `Los cambios se registran en la sucursal activa, y en ${operationBranch.name} tu rol no permite registrar ni editar pacientes. Cambia de sucursal en la cabecera.`
                                : 'Selecciona una sucursal activa en la cabecera para registrar o editar pacientes.'}
                        </AlertDescription>
                    </Alert>
                )}

                {patient &&
                    patient.is_minor &&
                    !patient.merged_into &&
                    guardians.length === 0 && (
                        <Alert className={warningAlertClass}>
                            <TriangleAlert aria-hidden="true" />
                            <AlertTitle>
                                Menor de edad sin representante
                            </AlertTitle>
                            <AlertDescription>
                                Registra al menos un representante legal del
                                paciente.
                            </AlertDescription>
                        </Alert>
                    )}

                <div
                    className={cn(
                        'grid items-start gap-6',
                        patient && 'xl:grid-cols-[minmax(0,1fr)_20rem]',
                    )}
                >
                    {patient && (
                        <div className="grid items-start gap-6 md:grid-cols-2 xl:col-start-2 xl:row-start-1 xl:grid-cols-1">
                            <PhotoCard
                                patientId={patient.id}
                                name={patient.full_name}
                                photoUrl={patient.photo_url}
                                canUpdate={editable}
                            />
                            <IdentifiersCard
                                patientId={patient.id}
                                identifiers={identifiers}
                                documentTypes={options.documentTypes}
                                canUpdate={editable}
                            />
                        </div>
                    )}

                    <div className="grid min-w-0 gap-6 xl:col-start-1 xl:row-start-1">
                        <Form
                            // Remount with the normalized values returned by the server.
                            key={JSON.stringify(patient)}
                            {...(patient
                                ? update.form(patient.id)
                                : store.form())}
                            options={{ preserveScroll: true }}
                        >
                            {({ processing, errors }) => (
                                <fieldset
                                    disabled={!editable || processing}
                                    className="@container grid gap-6"
                                >
                                    <legend className="sr-only">
                                        Datos del paciente
                                    </legend>

                                    {!patient &&
                                        possibleDuplicates.length > 0 && (
                                            <PossibleDuplicatesAlert
                                                duplicates={possibleDuplicates}
                                                error={
                                                    errors.confirm_duplicates
                                                }
                                            />
                                        )}

                                    <Card className="shadow-card">
                                        <CardHeader>
                                            <CardTitle className="flex items-center gap-2 font-display text-lg">
                                                <UserRound
                                                    className="size-5 text-brand-secondary-strong"
                                                    aria-hidden="true"
                                                />
                                                Datos personales
                                            </CardTitle>
                                            <CardDescription>
                                                Como figuran en el documento de
                                                identidad.
                                            </CardDescription>
                                        </CardHeader>
                                        <CardContent className="grid gap-5">
                                            <FormField
                                                id="given_names"
                                                label="Nombres"
                                                error={errors.given_names}
                                            >
                                                {(control) => (
                                                    <Input
                                                        {...control}
                                                        name="given_names"
                                                        defaultValue={
                                                            patient?.given_names
                                                        }
                                                        required
                                                        maxLength={100}
                                                        autoComplete="off"
                                                        className="min-h-11"
                                                    />
                                                )}
                                            </FormField>
                                            <div className="grid items-start gap-5 @lg:grid-cols-2">
                                                <FormField
                                                    id="paternal_surname"
                                                    label="Apellido paterno"
                                                    error={
                                                        errors.paternal_surname
                                                    }
                                                >
                                                    {(control) => (
                                                        <Input
                                                            {...control}
                                                            name="paternal_surname"
                                                            defaultValue={
                                                                patient?.paternal_surname
                                                            }
                                                            required
                                                            maxLength={60}
                                                            autoComplete="off"
                                                            className="min-h-11"
                                                        />
                                                    )}
                                                </FormField>
                                                <FormField
                                                    id="maternal_surname"
                                                    label="Apellido materno (opcional)"
                                                    error={
                                                        errors.maternal_surname
                                                    }
                                                >
                                                    {(control) => (
                                                        <Input
                                                            {...control}
                                                            name="maternal_surname"
                                                            defaultValue={
                                                                patient?.maternal_surname ??
                                                                ''
                                                            }
                                                            maxLength={60}
                                                            autoComplete="off"
                                                            className="min-h-11"
                                                        />
                                                    )}
                                                </FormField>
                                            </div>
                                            <div className="grid items-start gap-5 @lg:grid-cols-2">
                                                <FormField
                                                    id="birth_date"
                                                    label="Fecha de nacimiento"
                                                    error={errors.birth_date}
                                                >
                                                    {(control) => (
                                                        <Input
                                                            {...control}
                                                            name="birth_date"
                                                            type="date"
                                                            defaultValue={
                                                                patient?.birth_date
                                                            }
                                                            required
                                                            min="1900-01-01"
                                                            className="min-h-11 [color-scheme:light] dark:[color-scheme:dark]"
                                                        />
                                                    )}
                                                </FormField>
                                                <FormField
                                                    id="sex"
                                                    label="Sexo (opcional)"
                                                    error={errors.sex}
                                                >
                                                    {(control) => (
                                                        <select
                                                            {...control}
                                                            name="sex"
                                                            defaultValue={
                                                                patient?.sex ??
                                                                ''
                                                            }
                                                            className={
                                                                selectClass
                                                            }
                                                        >
                                                            <option value="">
                                                                No registrado
                                                            </option>
                                                            {options.sexes.map(
                                                                (option) => (
                                                                    <option
                                                                        key={
                                                                            option.value
                                                                        }
                                                                        value={
                                                                            option.value
                                                                        }
                                                                    >
                                                                        {
                                                                            option.label
                                                                        }
                                                                    </option>
                                                                ),
                                                            )}
                                                        </select>
                                                    )}
                                                </FormField>
                                            </div>
                                            {!patient && (
                                                <div className="grid items-start gap-5 @lg:grid-cols-[13rem_1fr]">
                                                    <FormField
                                                        id="document_type"
                                                        label="Documento (opcional)"
                                                        error={
                                                            errors.document_type
                                                        }
                                                    >
                                                        {(control) => (
                                                            <select
                                                                {...control}
                                                                name="document_type"
                                                                defaultValue=""
                                                                className={
                                                                    selectClass
                                                                }
                                                            >
                                                                <option value="">
                                                                    Sin
                                                                    documento
                                                                </option>
                                                                {options.documentTypes.map(
                                                                    (
                                                                        option,
                                                                    ) => (
                                                                        <option
                                                                            key={
                                                                                option.value
                                                                            }
                                                                            value={
                                                                                option.value
                                                                            }
                                                                        >
                                                                            {
                                                                                option.label
                                                                            }
                                                                        </option>
                                                                    ),
                                                                )}
                                                            </select>
                                                        )}
                                                    </FormField>
                                                    <FormField
                                                        id="document_number"
                                                        label="Número de documento"
                                                        hint="Los espacios y guiones se quitan solos."
                                                        error={
                                                            errors.document_number
                                                        }
                                                    >
                                                        {(control) => (
                                                            <Input
                                                                {...control}
                                                                name="document_number"
                                                                maxLength={24}
                                                                autoComplete="off"
                                                                className="min-h-11 font-mono uppercase"
                                                            />
                                                        )}
                                                    </FormField>
                                                </div>
                                            )}
                                        </CardContent>
                                    </Card>

                                    <Card className="shadow-card">
                                        <CardHeader>
                                            <CardTitle className="flex items-center gap-2 font-display text-lg">
                                                <MapPin
                                                    className="size-5 text-brand-secondary-strong"
                                                    aria-hidden="true"
                                                />
                                                Contacto y dirección
                                            </CardTitle>
                                            <CardDescription>
                                                Datos para comunicarse con el
                                                paciente.
                                            </CardDescription>
                                        </CardHeader>
                                        <CardContent className="grid gap-5">
                                            <div className="grid items-start gap-5 @lg:grid-cols-2">
                                                <FormField
                                                    id="phone"
                                                    label="Teléfono (opcional)"
                                                    error={errors.phone}
                                                >
                                                    {(control) => (
                                                        <Input
                                                            {...control}
                                                            name="phone"
                                                            type="tel"
                                                            defaultValue={
                                                                patient?.phone ??
                                                                ''
                                                            }
                                                            maxLength={30}
                                                            autoComplete="off"
                                                            className="min-h-11"
                                                        />
                                                    )}
                                                </FormField>
                                                <FormField
                                                    id="email"
                                                    label="Correo electrónico (opcional)"
                                                    error={errors.email}
                                                >
                                                    {(control) => (
                                                        <Input
                                                            {...control}
                                                            name="email"
                                                            type="email"
                                                            defaultValue={
                                                                patient?.email ??
                                                                ''
                                                            }
                                                            maxLength={255}
                                                            autoComplete="off"
                                                            className="min-h-11"
                                                        />
                                                    )}
                                                </FormField>
                                            </div>
                                            <FormField
                                                id="address"
                                                label="Dirección (opcional)"
                                                error={errors.address}
                                            >
                                                {(control) => (
                                                    <Input
                                                        {...control}
                                                        name="address"
                                                        defaultValue={
                                                            patient?.address ??
                                                            ''
                                                        }
                                                        maxLength={255}
                                                        autoComplete="off"
                                                        className="min-h-11"
                                                    />
                                                )}
                                            </FormField>
                                            <div className="grid items-start gap-5 @lg:grid-cols-[1fr_10rem]">
                                                <FormField
                                                    id="address_reference"
                                                    label="Referencia (opcional)"
                                                    error={
                                                        errors.address_reference
                                                    }
                                                >
                                                    {(control) => (
                                                        <Input
                                                            {...control}
                                                            name="address_reference"
                                                            defaultValue={
                                                                patient?.address_reference ??
                                                                ''
                                                            }
                                                            maxLength={255}
                                                            autoComplete="off"
                                                            className="min-h-11"
                                                        />
                                                    )}
                                                </FormField>
                                                <FormField
                                                    id="ubigeo"
                                                    label="Ubigeo (opcional)"
                                                    hint="6 dígitos del INEI."
                                                    error={errors.ubigeo}
                                                >
                                                    {(control) => (
                                                        <Input
                                                            {...control}
                                                            name="ubigeo"
                                                            defaultValue={
                                                                patient?.ubigeo ??
                                                                ''
                                                            }
                                                            inputMode="numeric"
                                                            maxLength={6}
                                                            autoComplete="off"
                                                            className="min-h-11 font-mono"
                                                        />
                                                    )}
                                                </FormField>
                                            </div>
                                            <InputError
                                                message={errors.branch}
                                            />
                                            {editable && (
                                                <div className="flex flex-wrap items-center gap-3">
                                                    <Button type="submit">
                                                        {patient
                                                            ? 'Guardar cambios'
                                                            : 'Registrar paciente'}
                                                    </Button>
                                                    {!patient &&
                                                        operationBranch && (
                                                            <p className="text-sm text-muted-foreground">
                                                                Se registrará en{' '}
                                                                {
                                                                    operationBranch.name
                                                                }
                                                                .
                                                            </p>
                                                        )}
                                                </div>
                                            )}
                                        </CardContent>
                                    </Card>
                                </fieldset>
                            )}
                        </Form>

                        {patient && preferences && (
                            <>
                                <GuardiansCard
                                    patientId={patient.id}
                                    guardians={guardians}
                                    relationships={options.relationships}
                                    documentTypes={options.documentTypes}
                                    maxGuardians={limits.guardians}
                                    canUpdate={editable}
                                />
                                <ContactsCard
                                    patientId={patient.id}
                                    contacts={contacts}
                                    maxContacts={limits.contacts}
                                    canUpdate={editable}
                                />
                                <PreferencesCard
                                    patientId={patient.id}
                                    preferences={preferences}
                                    branches={branches}
                                    channels={options.channels}
                                    canUpdate={editable}
                                />
                                {canMerge && (
                                    <DuplicatesCard
                                        patientId={patient.id}
                                        duplicates={duplicates}
                                    />
                                )}
                                {merges.length > 0 && (
                                    <Card className="shadow-card">
                                        <CardHeader>
                                            <CardTitle className="flex items-center gap-2 font-display text-lg">
                                                <ArrowRightLeft
                                                    className="size-5 text-brand-secondary-strong"
                                                    aria-hidden="true"
                                                />
                                                Registros fusionados en esta
                                                ficha
                                            </CardTitle>
                                            <CardDescription>
                                                Duplicados cuyos datos pasaron a
                                                este paciente.
                                            </CardDescription>
                                        </CardHeader>
                                        <CardContent>
                                            <ul className="grid gap-2">
                                                {merges.map((merge) => (
                                                    <li
                                                        key={merge.id}
                                                        className="grid gap-1 rounded-lg border border-border px-3 py-2 text-sm"
                                                    >
                                                        <span className="flex flex-wrap items-center gap-2">
                                                            <Link
                                                                href={show(
                                                                    merge.source
                                                                        .id,
                                                                )}
                                                                className="font-medium hover:underline"
                                                            >
                                                                {
                                                                    merge.source
                                                                        .code
                                                                }{' '}
                                                                ·{' '}
                                                                {
                                                                    merge.source
                                                                        .name
                                                                }
                                                            </Link>
                                                        </span>
                                                        <span className="text-xs break-words text-muted-foreground">
                                                            {format.dateTime(
                                                                merge.occurred_at,
                                                            )}
                                                            {merge.performed_by &&
                                                                ` · ${merge.performed_by}`}{' '}
                                                            · Motivo:{' '}
                                                            {merge.reason}
                                                        </span>
                                                    </li>
                                                ))}
                                            </ul>
                                        </CardContent>
                                    </Card>
                                )}
                            </>
                        )}
                    </div>
                </div>
            </PageContainer>
        </>
    );
}
