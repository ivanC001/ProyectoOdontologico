import { Head, Link, usePage } from '@inertiajs/react';
import { ArrowRight, Clock, MapPin, ShieldCheck } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { dashboard, login } from '@/routes';

/**
 * Minimal public home page. Marketing content, treatments, branches and
 * online booking belong to later modules.
 */
export default function Home() {
    const { name, auth } = usePage().props;

    return (
        <>
            <Head title="Inicio" />

            <section
                id="inicio"
                className="relative overflow-hidden border-b border-border"
            >
                <div className="mx-auto grid max-w-6xl gap-10 px-4 py-16 sm:px-6 md:py-24 lg:grid-cols-[1.2fr_1fr] lg:items-center">
                    <div className="space-y-6">
                        <p className="inline-flex items-center gap-2 rounded-full bg-secondary px-3 py-1 text-xs font-semibold text-secondary-foreground">
                            <span
                                className="size-1.5 rounded-full bg-brand-secondary"
                                aria-hidden="true"
                            />
                            Sitio web en preparación
                        </p>
                        <h1 className="font-display text-4xl leading-tight font-bold tracking-tight text-foreground md:text-5xl">
                            {name}
                        </h1>
                        <p className="max-w-xl text-lg text-muted-foreground">
                            Muy pronto encontrarás aquí la información de
                            nuestra clínica, nuestras sedes y los canales de
                            atención.
                        </p>
                        <div className="flex flex-wrap gap-3">
                            <Button asChild size="lg">
                                <Link href={auth.user ? dashboard() : login()}>
                                    {auth.user
                                        ? 'Ir al sistema'
                                        : 'Acceso al sistema'}
                                    <ArrowRight aria-hidden="true" />
                                </Link>
                            </Button>
                        </div>
                    </div>

                    <div
                        aria-hidden="true"
                        className="relative hidden aspect-square max-w-sm justify-self-center lg:block"
                    >
                        <div className="absolute inset-0 rounded-full bg-secondary" />
                        <div className="absolute inset-10 rounded-full border-2 border-brand-accent/60" />
                        <div className="absolute inset-24 rounded-full bg-primary" />
                    </div>
                </div>
            </section>

            <section
                id="clinica"
                className="mx-auto max-w-6xl px-4 py-16 sm:px-6"
            >
                <h2 className="font-display text-2xl font-bold">La clínica</h2>
                <div className="mt-6 grid gap-4 md:grid-cols-3">
                    <article className="rounded-xl border border-border bg-card p-6 shadow-card">
                        <ShieldCheck
                            className="size-6 text-brand-secondary-strong"
                            aria-hidden="true"
                        />
                        <h3 className="mt-4 font-semibold">
                            Atención profesional
                        </h3>
                        <p className="mt-1 text-sm text-muted-foreground">
                            Información en preparación.
                        </p>
                    </article>
                    <article className="rounded-xl border border-border bg-card p-6 shadow-card">
                        <MapPin
                            className="size-6 text-brand-secondary-strong"
                            aria-hidden="true"
                        />
                        <h3 className="mt-4 font-semibold">Sedes</h3>
                        <p className="mt-1 text-sm text-muted-foreground">
                            Las direcciones de nuestras sedes se publicarán
                            próximamente.
                        </p>
                    </article>
                    <article className="rounded-xl border border-border bg-card p-6 shadow-card">
                        <Clock
                            className="size-6 text-brand-secondary-strong"
                            aria-hidden="true"
                        />
                        <h3 className="mt-4 font-semibold">Horarios</h3>
                        <p className="mt-1 text-sm text-muted-foreground">
                            Los horarios de atención se publicarán próximamente.
                        </p>
                    </article>
                </div>
            </section>

            <section
                id="contacto"
                className="border-t border-border bg-card/60"
            >
                <div className="mx-auto max-w-6xl px-4 py-16 sm:px-6">
                    <h2 className="font-display text-2xl font-bold">
                        Contacto
                    </h2>
                    <p className="mt-2 max-w-xl text-muted-foreground">
                        Los datos de contacto estarán disponibles cuando se
                        complete la configuración de la clínica.
                    </p>
                </div>
            </section>
        </>
    );
}
