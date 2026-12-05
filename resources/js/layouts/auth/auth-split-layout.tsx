import { Link, usePage } from '@inertiajs/react';
import { ArrowLeft, ShieldCheck } from 'lucide-react';
import ClinicLogo from '@/components/shared/clinic-logo';
import { home } from '@/routes';
import type { AuthLayoutProps } from '@/types';

/**
 * Authentication layout: brand panel on large screens, centered form on
 * every screen size. No external images are used.
 */
export default function AuthSplitLayout({
    children,
    title,
    description,
}: AuthLayoutProps) {
    const { name } = usePage().props;

    return (
        <div className="grid min-h-svh lg:grid-cols-[minmax(0,1.05fr)_minmax(0,1fr)]">
            <aside className="relative hidden overflow-hidden bg-sidebar p-10 text-sidebar-foreground lg:flex lg:flex-col lg:justify-between">
                <svg
                    aria-hidden="true"
                    className="pointer-events-none absolute -right-32 -bottom-32 size-[34rem] text-sidebar-primary/15"
                    viewBox="0 0 200 200"
                    fill="none"
                >
                    <circle
                        cx="100"
                        cy="100"
                        r="96"
                        stroke="currentColor"
                        strokeWidth="1.5"
                    />
                    <circle
                        cx="100"
                        cy="100"
                        r="72"
                        stroke="currentColor"
                        strokeWidth="1.5"
                    />
                    <circle
                        cx="100"
                        cy="100"
                        r="48"
                        stroke="currentColor"
                        strokeWidth="1.5"
                    />
                </svg>

                <Link
                    href={home()}
                    className="relative flex items-center gap-3 rounded-md focus-visible:ring-2 focus-visible:ring-sidebar-ring focus-visible:outline-none"
                >
                    <ClinicLogo className="size-11 rounded-xl bg-sidebar-primary text-sidebar-primary-foreground" />
                    <span className="font-display text-lg font-bold">
                        {name}
                    </span>
                </Link>

                <div className="relative max-w-md space-y-4">
                    <p className="font-display text-3xl leading-tight font-bold">
                        Gestión clínica odontológica con orden, precisión y
                        seguridad.
                    </p>
                    <p className="text-sidebar-muted">
                        Plataforma de uso interno para el equipo de la clínica.
                    </p>
                </div>

                <p className="relative flex items-center gap-2 text-sm text-sidebar-muted">
                    <ShieldCheck className="size-4" aria-hidden="true" />
                    Acceso exclusivo para personal autorizado.
                </p>
            </aside>

            <main className="flex flex-col bg-background px-4 py-8 sm:px-8">
                <div className="flex items-center justify-between">
                    <Link
                        href={home()}
                        className="flex items-center gap-2 rounded-md text-sm text-muted-foreground hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                    >
                        <ArrowLeft className="size-4" aria-hidden="true" />
                        Volver al sitio
                    </Link>
                    <span className="flex items-center gap-2 lg:hidden">
                        <ClinicLogo className="size-8" />
                        <span className="font-display text-sm font-bold">
                            {name}
                        </span>
                    </span>
                </div>

                <div className="flex flex-1 items-center justify-center py-10">
                    <div className="w-full max-w-sm space-y-8">
                        <div className="space-y-2">
                            <h1 className="font-display text-2xl font-bold tracking-tight">
                                {title}
                            </h1>
                            {description && (
                                <p className="text-sm text-muted-foreground">
                                    {description}
                                </p>
                            )}
                        </div>
                        {children}
                    </div>
                </div>
            </main>
        </div>
    );
}
