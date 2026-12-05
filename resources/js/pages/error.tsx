import { Head, Link, usePage } from '@inertiajs/react';
import type { LucideIcon } from 'lucide-react';
import {
    ArrowLeft,
    Hourglass,
    SearchX,
    ServerCrash,
    ShieldAlert,
    Wrench,
} from 'lucide-react';
import ClinicLogo from '@/components/shared/clinic-logo';
import { Button } from '@/components/ui/button';
import { dashboard, home } from '@/routes';

type Props = {
    status: number;
};

const messages: Record<
    number,
    { title: string; description: string; icon: LucideIcon }
> = {
    403: {
        title: 'Acceso no autorizado',
        description: 'No tienes permiso para acceder a esta página.',
        icon: ShieldAlert,
    },
    404: {
        title: 'Página no encontrada',
        description: 'La página que buscas no existe o fue movida.',
        icon: SearchX,
    },
    429: {
        title: 'Demasiadas solicitudes',
        description:
            'Realizaste demasiadas solicitudes en poco tiempo. Espera un momento e inténtalo de nuevo.',
        icon: Hourglass,
    },
    500: {
        title: 'Error interno',
        description:
            'Ocurrió un problema inesperado y ya quedó registrado. Inténtalo de nuevo en unos minutos.',
        icon: ServerCrash,
    },
    503: {
        title: 'Servicio no disponible',
        description:
            'El sistema está en mantenimiento. Vuelve a intentarlo en unos minutos.',
        icon: Wrench,
    },
};

/**
 * Standalone error page (no layout) rendered by AppServiceProvider for
 * 403, 404, 429, 500 and 503. It never shows technical details.
 */
export default function ErrorPage({ status }: Props) {
    const { auth, name } = usePage().props;
    const {
        title,
        description,
        icon: Icon,
    } = messages[status] ?? messages[500];

    return (
        <>
            <Head title={title} />

            <main className="flex min-h-svh flex-col items-center justify-center bg-background px-4 py-12">
                <div className="w-full max-w-md text-center">
                    <div className="mx-auto mb-8 flex items-center justify-center gap-2">
                        <ClinicLogo className="size-9" />
                        <span className="font-display font-bold">{name}</span>
                    </div>

                    <div className="mx-auto mb-6 flex size-16 items-center justify-center rounded-full bg-secondary text-secondary-foreground">
                        <Icon className="size-8" aria-hidden="true" />
                    </div>

                    <p className="font-display text-sm font-semibold tracking-wider text-muted-foreground">
                        Error {status}
                    </p>
                    <h1 className="mt-2 font-display text-3xl font-bold tracking-tight">
                        {title}
                    </h1>
                    <p className="mt-3 text-muted-foreground">{description}</p>

                    <div className="mt-8 flex flex-wrap justify-center gap-3">
                        <Button asChild>
                            <Link href={auth.user ? dashboard() : home()}>
                                <ArrowLeft aria-hidden="true" />
                                {auth.user
                                    ? 'Ir al dashboard'
                                    : 'Volver al inicio'}
                            </Link>
                        </Button>
                    </div>
                </div>
            </main>
        </>
    );
}
