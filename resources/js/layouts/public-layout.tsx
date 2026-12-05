import { Link, usePage } from '@inertiajs/react';
import { LogIn, Menu } from 'lucide-react';
import type { ReactNode } from 'react';
import ClinicLogo from '@/components/shared/clinic-logo';
import ThemeToggle from '@/components/shared/theme-toggle';
import { Button } from '@/components/ui/button';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetHeader,
    SheetTitle,
    SheetTrigger,
} from '@/components/ui/sheet';
import { dashboard, home, login } from '@/routes';

const sections = [
    { label: 'Inicio', href: '#inicio' },
    { label: 'La clínica', href: '#clinica' },
    { label: 'Contacto', href: '#contacto' },
];

/**
 * Base layout of the public website (minimal for module 00).
 */
export default function PublicLayout({ children }: { children: ReactNode }) {
    const { name, auth } = usePage().props;
    const systemHref = auth.user ? dashboard() : login();
    const systemLabel = auth.user ? 'Ir al sistema' : 'Acceso al sistema';

    return (
        <div className="flex min-h-svh flex-col bg-background">
            <a
                href="#contenido"
                className="sr-only rounded-md bg-primary px-4 py-2 text-primary-foreground focus:not-sr-only focus:absolute focus:top-3 focus:left-3 focus:z-50"
            >
                Saltar al contenido
            </a>

            <header className="sticky top-0 z-40 border-b border-border/70 bg-background/90 backdrop-blur supports-[backdrop-filter]:bg-background/75">
                <div className="mx-auto flex h-16 max-w-6xl items-center gap-4 px-4 sm:px-6">
                    <Link
                        href={home()}
                        className="flex items-center gap-2 rounded-md focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                    >
                        <ClinicLogo className="size-9" />
                        <span className="font-display font-bold">{name}</span>
                    </Link>

                    <nav
                        aria-label="Secciones del sitio"
                        className="ml-auto hidden items-center gap-1 md:flex"
                    >
                        {sections.map((section) => (
                            <a
                                key={section.href}
                                href={section.href}
                                className="rounded-md px-3 py-2 text-sm text-muted-foreground transition-colors hover:bg-accent hover:text-accent-foreground"
                            >
                                {section.label}
                            </a>
                        ))}
                    </nav>

                    <div className="ml-auto flex items-center gap-1 md:ml-2">
                        <ThemeToggle />
                        <Button asChild className="hidden sm:inline-flex">
                            <Link href={systemHref}>
                                <LogIn aria-hidden="true" />
                                {systemLabel}
                            </Link>
                        </Button>

                        <Sheet>
                            <SheetTrigger asChild>
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    className="md:hidden"
                                    aria-label="Abrir menú"
                                >
                                    <Menu className="size-5" />
                                </Button>
                            </SheetTrigger>
                            <SheetContent side="right" className="w-72">
                                <SheetHeader>
                                    <SheetTitle>{name}</SheetTitle>
                                    <SheetDescription>
                                        Navegación del sitio
                                    </SheetDescription>
                                </SheetHeader>
                                <nav
                                    aria-label="Secciones del sitio"
                                    className="flex flex-col gap-1 px-4"
                                >
                                    {sections.map((section) => (
                                        <a
                                            key={section.href}
                                            href={section.href}
                                            className="rounded-md px-3 py-2 text-sm hover:bg-accent hover:text-accent-foreground"
                                        >
                                            {section.label}
                                        </a>
                                    ))}
                                    <Button asChild className="mt-4">
                                        <Link href={systemHref}>
                                            <LogIn aria-hidden="true" />
                                            {systemLabel}
                                        </Link>
                                    </Button>
                                </nav>
                            </SheetContent>
                        </Sheet>
                    </div>
                </div>
            </header>

            <main id="contenido" className="flex-1">
                {children}
            </main>

            <footer className="border-t border-border bg-card">
                <div className="mx-auto flex max-w-6xl flex-col gap-2 px-4 py-8 text-sm text-muted-foreground sm:flex-row sm:items-center sm:justify-between sm:px-6">
                    <p>
                        © {new Date().getFullYear()} {name}. Todos los derechos
                        reservados.
                    </p>
                    <Link
                        href={systemHref}
                        className="font-medium text-foreground underline-offset-4 hover:underline"
                    >
                        {systemLabel}
                    </Link>
                </div>
            </footer>
        </div>
    );
}
