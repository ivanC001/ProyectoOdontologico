import { Head, Link, usePage } from '@inertiajs/react';
import type { LucideIcon } from 'lucide-react';
import {
    Building2,
    CalendarDays,
    ChevronRight,
    CircleAlert,
    CircleCheck,
    CircleDashed,
    KeyRound,
    MapPinned,
    Palette,
    UserCog,
    UserRound,
    Wallet,
} from 'lucide-react';
import PageContainer from '@/components/shared/page-container';
import PageHeader from '@/components/shared/page-header';
import { Badge } from '@/components/ui/badge';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { useRegionalFormat } from '@/hooks/use-regional-format';
import { cn } from '@/lib/utils';
import { dashboard } from '@/routes';
import { edit as editAppearance } from '@/routes/appearance';
import { index as branchesIndex } from '@/routes/branches';
import { edit as editClinic } from '@/routes/clinic';
import { edit as editProfile } from '@/routes/profile';
import { edit as editSecurity } from '@/routes/security';

type Props = {
    system: {
        environment: string;
        emailVerified: boolean;
        twoFactorEnabled: boolean;
    };
    branches: {
        active: number;
        total: number;
        main: string | null;
    };
};

type StatusTone = 'ok' | 'pending' | 'attention';

const toneStyles: Record<StatusTone, { icon: LucideIcon; className: string }> =
    {
        ok: { icon: CircleCheck, className: 'text-success' },
        pending: { icon: CircleDashed, className: 'text-muted-foreground' },
        attention: { icon: CircleAlert, className: 'text-warning' },
    };

const environmentLabels: Record<string, string> = {
    local: 'Desarrollo',
    testing: 'Pruebas',
    staging: 'Preproducción',
    production: 'Producción',
};

type Indicator = {
    title: string;
    icon: LucideIcon;
    status: string;
    value?: number;
};

const unavailableIndicators: Indicator[] = [
    { title: 'Pacientes', icon: UserRound, status: 'Módulo no disponible' },
    {
        title: 'Citas de hoy',
        icon: CalendarDays,
        status: 'Módulo no disponible',
    },
    { title: 'Ingresos del día', icon: Wallet, status: 'Módulo no disponible' },
];

function StatusRow({
    label,
    value,
    tone,
}: {
    label: string;
    value: string;
    tone: StatusTone;
}) {
    const { icon: Icon, className } = toneStyles[tone];

    return (
        <li className="flex items-start gap-3 py-3">
            <Icon
                className={cn('mt-0.5 size-5 shrink-0', className)}
                aria-hidden="true"
            />
            <div className="min-w-0 flex-1">
                <p className="text-sm font-medium">{label}</p>
                <p className="text-sm text-muted-foreground">{value}</p>
            </div>
        </li>
    );
}

export default function Dashboard({ system, branches }: Props) {
    const { auth, clinic } = usePage().props;
    const format = useRegionalFormat();
    const firstName = auth.user.name.trim().split(/\s+/u)[0] ?? auth.user.name;
    const today = format.longDate(new Date());

    const indicators: Indicator[] = [...unavailableIndicators];
    indicators.splice(2, 0, {
        title: 'Sucursales activas',
        icon: MapPinned,
        status:
            branches.total > 0
                ? `Sede principal: ${branches.main ?? '—'}`
                : 'Pendiente de configuración',
        value: branches.total > 0 ? branches.active : undefined,
    });

    const quickLinks = [
        {
            title: 'Sucursales',
            description: 'Sedes, estado y horarios de atención',
            href: branchesIndex(),
            icon: MapPinned,
        },
        {
            title: 'Clínica',
            description: auth.can.manageClinic
                ? 'Datos generales de la clínica'
                : 'Consultar los datos de la clínica',
            href: editClinic(),
            icon: Building2,
        },
        {
            title: 'Mi perfil',
            description: 'Nombre y correo electrónico',
            href: editProfile(),
            icon: UserCog,
        },
        {
            title: 'Seguridad',
            description: 'Contraseña, doble factor y llaves de acceso',
            href: editSecurity(),
            icon: KeyRound,
        },
        {
            title: 'Apariencia',
            description: 'Tema claro, oscuro o del sistema',
            href: editAppearance(),
            icon: Palette,
        },
    ];

    return (
        <>
            <Head title="Dashboard" />

            <PageContainer>
                <PageHeader
                    title={`Hola, ${firstName}`}
                    description={
                        <>
                            <span className="first-letter:uppercase">
                                {today}
                            </span>{' '}
                            · Bienvenido al sistema de gestión de la clínica.
                        </>
                    }
                />

                <section aria-labelledby="indicadores">
                    <h2 id="indicadores" className="sr-only">
                        Indicadores
                    </h2>
                    <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                        {indicators.map(
                            ({ title, icon: Icon, status, value }) => (
                                <Card
                                    key={title}
                                    className="gap-3 py-5 shadow-card"
                                >
                                    <CardHeader className="flex flex-row items-center justify-between gap-2 px-5">
                                        <CardTitle className="text-sm font-medium text-muted-foreground">
                                            {title}
                                        </CardTitle>
                                        <span className="flex size-9 items-center justify-center rounded-lg bg-secondary text-secondary-foreground">
                                            <Icon
                                                className="size-4"
                                                aria-hidden="true"
                                            />
                                        </span>
                                    </CardHeader>
                                    <CardContent className="space-y-2 px-5">
                                        {value === undefined ? (
                                            <p
                                                className="font-display text-2xl font-bold text-muted-foreground"
                                                aria-hidden="true"
                                            >
                                                —
                                            </p>
                                        ) : (
                                            <p className="font-display text-2xl font-bold">
                                                {value}
                                            </p>
                                        )}
                                        <Badge
                                            variant="outline"
                                            className="font-normal"
                                        >
                                            {status}
                                        </Badge>
                                    </CardContent>
                                </Card>
                            ),
                        )}
                    </div>
                </section>

                <div className="grid gap-6 lg:grid-cols-3">
                    <Card className="shadow-card lg:col-span-2">
                        <CardHeader>
                            <CardTitle className="font-display text-lg">
                                Estado del sistema
                            </CardTitle>
                            <CardDescription>
                                Situación actual de la instalación inicial.
                            </CardDescription>
                        </CardHeader>
                        <CardContent>
                            <ul className="divide-y divide-border">
                                <StatusRow
                                    label="Entorno"
                                    value={
                                        environmentLabels[system.environment] ??
                                        system.environment
                                    }
                                    tone="ok"
                                />
                                <StatusRow
                                    label="Autenticación y sesiones"
                                    value="Activas"
                                    tone="ok"
                                />
                                <StatusRow
                                    label="Configuración regional"
                                    value={`Perú · ${format.regional.locale} · ${format.regional.currency} · ${format.regional.timezone}`}
                                    tone="ok"
                                />
                                <StatusRow
                                    label="Correo electrónico"
                                    value={
                                        system.emailVerified
                                            ? 'Verificado'
                                            : 'Pendiente de verificación'
                                    }
                                    tone={
                                        system.emailVerified
                                            ? 'ok'
                                            : 'attention'
                                    }
                                />
                                <StatusRow
                                    label="Autenticación de dos factores"
                                    value={
                                        system.twoFactorEnabled
                                            ? 'Activada en tu cuenta'
                                            : 'No activada. Te recomendamos activarla en Seguridad.'
                                    }
                                    tone={
                                        system.twoFactorEnabled
                                            ? 'ok'
                                            : 'attention'
                                    }
                                />
                                <StatusRow
                                    label="Configuración general de la clínica"
                                    value={
                                        clinic.configured
                                            ? 'Configurada'
                                            : 'Pendiente de configuración'
                                    }
                                    tone={clinic.configured ? 'ok' : 'pending'}
                                />
                                <StatusRow
                                    label="Sucursales"
                                    value={
                                        branches.total > 0
                                            ? `${branches.active} de ${branches.total} activas · Sede principal: ${branches.main ?? '—'}`
                                            : 'Pendiente de configuración'
                                    }
                                    tone={branches.total > 0 ? 'ok' : 'pending'}
                                />
                            </ul>
                        </CardContent>
                    </Card>

                    <div className="flex flex-col gap-6">
                        <Card className="shadow-card">
                            <CardHeader>
                                <CardTitle className="font-display text-lg">
                                    Accesos rápidos
                                </CardTitle>
                                <CardDescription>
                                    Funciones disponibles en esta versión.
                                </CardDescription>
                            </CardHeader>
                            <CardContent>
                                <ul className="space-y-1">
                                    {quickLinks.map(
                                        ({
                                            title,
                                            description,
                                            href,
                                            icon: Icon,
                                        }) => (
                                            <li key={title}>
                                                <Link
                                                    href={href}
                                                    className="group flex items-center gap-3 rounded-lg p-2 transition-colors hover:bg-accent focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                                                >
                                                    <span className="flex size-9 shrink-0 items-center justify-center rounded-lg bg-secondary text-secondary-foreground">
                                                        <Icon
                                                            className="size-4"
                                                            aria-hidden="true"
                                                        />
                                                    </span>
                                                    <span className="min-w-0 flex-1">
                                                        <span className="block text-sm font-medium">
                                                            {title}
                                                        </span>
                                                        <span className="block truncate text-xs text-muted-foreground">
                                                            {description}
                                                        </span>
                                                    </span>
                                                    <ChevronRight
                                                        className="size-4 text-muted-foreground transition-transform group-hover:translate-x-0.5"
                                                        aria-hidden="true"
                                                    />
                                                </Link>
                                            </li>
                                        ),
                                    )}
                                </ul>
                            </CardContent>
                        </Card>

                        <Card className="border-brand-accent/40 shadow-card">
                            <CardHeader>
                                <CardTitle className="font-display text-lg">
                                    Configuración pendiente
                                </CardTitle>
                                <CardDescription>
                                    Próximos pasos para poner en marcha la
                                    clínica.
                                </CardDescription>
                            </CardHeader>
                            <CardContent>
                                <ol className="list-inside list-decimal space-y-2 text-sm text-muted-foreground marker:font-semibold marker:text-brand-accent-strong">
                                    <li>
                                        Datos generales de la clínica
                                        {clinic.configured
                                            ? ' (completado).'
                                            : '.'}
                                    </li>
                                    <li>
                                        Registro de sucursales
                                        {branches.total > 0
                                            ? ' (completado).'
                                            : '.'}
                                    </li>
                                    <li>Usuarios, roles y permisos.</li>
                                </ol>
                            </CardContent>
                        </Card>
                    </div>
                </div>
            </PageContainer>
        </>
    );
}

Dashboard.layout = {
    breadcrumbs: [
        {
            title: 'Dashboard',
            href: dashboard(),
        },
    ],
};
