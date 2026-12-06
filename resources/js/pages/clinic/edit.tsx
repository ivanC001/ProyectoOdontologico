import { Form, Head, usePage } from '@inertiajs/react';
import {
    Building2,
    CalendarClock,
    Globe2,
    ImageIcon,
    Info,
    Lock,
    MapPin,
} from 'lucide-react';
import type { ReactNode } from 'react';
import { useEffect, useState } from 'react';
import ClinicLogo from '@/components/shared/clinic-logo';
import FormField from '@/components/shared/form-field';
import PageContainer from '@/components/shared/page-container';
import PageHeader from '@/components/shared/page-header';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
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
import { Spinner } from '@/components/ui/spinner';
import { useRegionalFormat } from '@/hooks/use-regional-format';
import { edit, update } from '@/routes/clinic';
import { update as updateSchedule } from '@/routes/clinic/schedule';
import ScheduleSummary from '@/components/shared/schedule-summary';
import WeeklyScheduleEditor from '@/components/shared/weekly-schedule-editor';
import type { ClinicData, ScheduleInterval } from '@/types';

type Props = {
    clinicData: ClinicData | null;
    hasLogo: boolean;
    updatedAt: string | null;
    canUpdate: boolean;
    schedule: ScheduleInterval[];
    /** Not "regional": that name is the shared prop used for formatting. */
    regionalSettings: {
        country: string;
        timezone: string;
        currency: string;
        dateFormat: string;
        timeFormat: string;
    };
};

function Section({
    icon: Icon,
    title,
    description,
    children,
}: {
    icon: typeof Building2;
    title: string;
    description: string;
    children: ReactNode;
}) {
    return (
        <Card className="shadow-card">
            <CardHeader>
                <CardTitle className="flex items-center gap-2 font-display text-lg">
                    <Icon
                        className="size-5 text-brand-secondary-strong"
                        aria-hidden="true"
                    />
                    {title}
                </CardTitle>
                <CardDescription>{description}</CardDescription>
            </CardHeader>
            <CardContent className="grid gap-6">{children}</CardContent>
        </Card>
    );
}

export default function ClinicEdit({
    clinicData,
    hasLogo,
    updatedAt,
    canUpdate,
    regionalSettings,
    schedule,
}: Props) {
    const { clinic: clinicSummary } = usePage().props;
    const format = useRegionalFormat();
    const [logoPreview, setLogoPreview] = useState<string | null>(null);
    const [removeLogo, setRemoveLogo] = useState(false);

    useEffect(() => {
        return () => {
            if (logoPreview) {
                URL.revokeObjectURL(logoPreview);
            }
        };
    }, [logoPreview]);

    const currentLogo =
        logoPreview ?? (removeLogo ? null : clinicSummary.logoUrl);

    return (
        <>
            <Head title="Clínica" />

            <PageContainer className="max-w-5xl">
                <PageHeader
                    title="Configuración de la clínica"
                    description="Datos generales que identifican a la clínica en todo el sistema y en sus documentos."
                />

                {!clinicData && (
                    <Alert role="status">
                        <Info aria-hidden="true" />
                        <AlertTitle>
                            La clínica aún no está configurada
                        </AlertTitle>
                        <AlertDescription>
                            Completa estos datos para que el nombre comercial y
                            el logotipo se muestren en el sistema.
                        </AlertDescription>
                    </Alert>
                )}

                {!canUpdate && (
                    <Alert role="status">
                        <Lock aria-hidden="true" />
                        <AlertTitle>Solo lectura</AlertTitle>
                        <AlertDescription>
                            Solo los administradores del sistema pueden
                            modificar estos datos.
                        </AlertDescription>
                    </Alert>
                )}

                <Form
                    // Remount when the server returns new data so the uncontrolled
                    // fields show the normalized values (e.g. RUC without dashes).
                    key={JSON.stringify(clinicData)}
                    {...update.form()}
                    options={{ preserveScroll: true }}
                    onSuccess={() => {
                        setLogoPreview(null);
                        setRemoveLogo(false);
                    }}
                    className="grid gap-6"
                >
                    {({ processing, errors }) => (
                        <fieldset
                            disabled={!canUpdate || processing}
                            className="grid gap-6"
                        >
                            <legend className="sr-only">
                                Datos generales de la clínica
                            </legend>

                            <Section
                                icon={Building2}
                                title="Identificación"
                                description="Datos legales registrados ante SUNAT."
                            >
                                <FormField
                                    id="legal_name"
                                    label="Razón social"
                                    error={errors.legal_name}
                                >
                                    {(control) => (
                                        <Input
                                            {...control}
                                            name="legal_name"
                                            defaultValue={
                                                clinicData?.legal_name
                                            }
                                            required
                                            maxLength={200}
                                            autoComplete="organization"
                                        />
                                    )}
                                </FormField>

                                <div className="grid gap-6 md:grid-cols-2">
                                    <FormField
                                        id="trade_name"
                                        label="Nombre comercial"
                                        hint="Es el nombre que se muestra en el sistema y en el sitio web."
                                        error={errors.trade_name}
                                    >
                                        {(control) => (
                                            <Input
                                                {...control}
                                                name="trade_name"
                                                defaultValue={
                                                    clinicData?.trade_name
                                                }
                                                required
                                                maxLength={120}
                                            />
                                        )}
                                    </FormField>

                                    <FormField
                                        id="ruc"
                                        label="RUC"
                                        hint="11 dígitos. Se valida el dígito verificador."
                                        error={errors.ruc}
                                    >
                                        {(control) => (
                                            <Input
                                                {...control}
                                                name="ruc"
                                                defaultValue={clinicData?.ruc}
                                                required
                                                inputMode="numeric"
                                                maxLength={11}
                                                autoComplete="off"
                                            />
                                        )}
                                    </FormField>
                                </div>
                            </Section>

                            <Section
                                icon={MapPin}
                                title="Ubicación y contacto"
                                description="Dirección fiscal y canales de contacto generales."
                            >
                                <div className="grid gap-6 md:grid-cols-[1fr_12rem]">
                                    <FormField
                                        id="fiscal_address"
                                        label="Dirección fiscal"
                                        error={errors.fiscal_address}
                                    >
                                        {(control) => (
                                            <Input
                                                {...control}
                                                name="fiscal_address"
                                                defaultValue={
                                                    clinicData?.fiscal_address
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
                                        hint="Código INEI de 6 dígitos (ej.: 150101)."
                                        error={errors.ubigeo}
                                    >
                                        {(control) => (
                                            <Input
                                                {...control}
                                                name="ubigeo"
                                                defaultValue={
                                                    clinicData?.ubigeo
                                                }
                                                required
                                                inputMode="numeric"
                                                maxLength={6}
                                            />
                                        )}
                                    </FormField>
                                </div>

                                <div className="grid gap-6 md:grid-cols-3">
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
                                                    clinicData?.phone ?? ''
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
                                                    clinicData?.email ?? ''
                                                }
                                                maxLength={255}
                                                autoComplete="email"
                                            />
                                        )}
                                    </FormField>

                                    <FormField
                                        id="website"
                                        label="Sitio web"
                                        error={errors.website}
                                    >
                                        {(control) => (
                                            <Input
                                                {...control}
                                                name="website"
                                                type="url"
                                                defaultValue={
                                                    clinicData?.website ?? ''
                                                }
                                                maxLength={255}
                                                placeholder="https://"
                                            />
                                        )}
                                    </FormField>
                                </div>
                            </Section>

                            <Section
                                icon={ImageIcon}
                                title="Identidad visual"
                                description="Logotipo que se muestra en el menú, el inicio de sesión y el sitio web."
                            >
                                <div className="flex flex-col gap-6 sm:flex-row sm:items-start">
                                    <div className="flex size-24 shrink-0 items-center justify-center overflow-hidden rounded-xl border border-border bg-white">
                                        {currentLogo ? (
                                            <img
                                                src={currentLogo}
                                                alt="Vista previa del logotipo"
                                                className="size-full object-contain"
                                            />
                                        ) : (
                                            <ClinicLogo className="size-14" />
                                        )}
                                    </div>

                                    <div className="grid flex-1 gap-4">
                                        <FormField
                                            id="logo"
                                            label="Logotipo"
                                            hint="PNG, JPG o WEBP; máximo 1 MB y 2048 × 2048 píxeles."
                                            error={errors.logo}
                                        >
                                            {(control) => (
                                                <Input
                                                    {...control}
                                                    name="logo"
                                                    type="file"
                                                    accept="image/png,image/jpeg,image/webp"
                                                    onChange={(event) => {
                                                        const file =
                                                            event.target
                                                                .files?.[0];

                                                        setLogoPreview(
                                                            file
                                                                ? URL.createObjectURL(
                                                                      file,
                                                                  )
                                                                : null,
                                                        );
                                                    }}
                                                />
                                            )}
                                        </FormField>

                                        {hasLogo && (
                                            <div className="flex items-center gap-3">
                                                <Checkbox
                                                    id="remove_logo"
                                                    name="remove_logo"
                                                    value="1"
                                                    checked={removeLogo}
                                                    onCheckedChange={(
                                                        checked,
                                                    ) =>
                                                        setRemoveLogo(
                                                            checked === true,
                                                        )
                                                    }
                                                />
                                                <Label htmlFor="remove_logo">
                                                    Quitar el logotipo actual
                                                </Label>
                                            </div>
                                        )}
                                    </div>
                                </div>
                            </Section>

                            <Section
                                icon={Globe2}
                                title="Configuración regional"
                                description="Valores del sistema para Perú. Las sucursales los heredarán cuando se implementen."
                            >
                                <dl className="grid gap-4 text-sm sm:grid-cols-2 lg:grid-cols-4">
                                    {[
                                        ['País', regionalSettings.country],
                                        [
                                            'Zona horaria',
                                            regionalSettings.timezone,
                                        ],
                                        ['Moneda', regionalSettings.currency],
                                        [
                                            'Formato de fecha y hora',
                                            `${regionalSettings.dateFormat} ${regionalSettings.timeFormat}`,
                                        ],
                                    ].map(([label, value]) => (
                                        <div
                                            key={label}
                                            className="rounded-lg bg-muted px-4 py-3"
                                        >
                                            <dt className="text-muted-foreground">
                                                {label}
                                            </dt>
                                            <dd className="mt-1 font-medium">
                                                {value}
                                            </dd>
                                        </div>
                                    ))}
                                </dl>
                            </Section>

                            {canUpdate && (
                                <div className="flex flex-wrap items-center justify-between gap-4">
                                    <p className="text-sm text-muted-foreground">
                                        {updatedAt
                                            ? `Última actualización: ${format.dateTime(updatedAt)}`
                                            : 'Aún no se han guardado datos.'}
                                    </p>
                                    <Button
                                        type="submit"
                                        size="lg"
                                        data-test="save-clinic-button"
                                    >
                                        {processing && <Spinner />}
                                        Guardar configuración
                                    </Button>
                                </div>
                            )}
                        </fieldset>
                    )}
                </Form>

                <Form
                    {...updateSchedule.form()}
                    options={{ preserveScroll: true }}
                >
                    {({ processing, errors }) => (
                        <Section
                            icon={CalendarClock}
                            title="Horario general de atención"
                            description="Lo heredan las sucursales que no definen un horario propio."
                        >
                            {canUpdate ? (
                                <>
                                    <WeeklyScheduleEditor
                                        key={JSON.stringify(schedule)}
                                        initial={schedule}
                                        errors={errors}
                                        disabled={processing}
                                    />
                                    <div className="flex justify-end">
                                        <Button
                                            type="submit"
                                            disabled={processing}
                                            data-test="save-clinic-schedule-button"
                                        >
                                            {processing && <Spinner />}
                                            Guardar horario
                                        </Button>
                                    </div>
                                </>
                            ) : schedule.length > 0 ? (
                                <ScheduleSummary intervals={schedule} />
                            ) : (
                                <p className="text-sm text-muted-foreground">
                                    Aún no se ha definido el horario general.
                                </p>
                            )}
                        </Section>
                    )}
                </Form>
            </PageContainer>
        </>
    );
}

ClinicEdit.layout = {
    breadcrumbs: [
        {
            title: 'Clínica',
            href: edit(),
        },
    ],
};
