import { Link } from '@inertiajs/react';
import { KeyRound, Palette, UserCog } from 'lucide-react';
import type { PropsWithChildren } from 'react';
import PageContainer from '@/components/shared/page-container';
import PageHeader from '@/components/shared/page-header';
import { Button } from '@/components/ui/button';
import { Separator } from '@/components/ui/separator';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { cn, toUrl } from '@/lib/utils';
import { edit as editAppearance } from '@/routes/appearance';
import { edit } from '@/routes/profile';
import { edit as editSecurity } from '@/routes/security';
import type { NavItem } from '@/types';

const sidebarNavItems: NavItem[] = [
    {
        title: 'Perfil',
        href: edit(),
        icon: UserCog,
    },
    {
        title: 'Seguridad',
        href: editSecurity(),
        icon: KeyRound,
    },
    {
        title: 'Apariencia',
        href: editAppearance(),
        icon: Palette,
    },
];

export default function SettingsLayout({ children }: PropsWithChildren) {
    const { isCurrentOrParentUrl } = useCurrentUrl();

    return (
        <PageContainer>
            <PageHeader
                title="Preferencias personales"
                description="Administra tu perfil, la seguridad de tu cuenta y la apariencia del sistema."
            />

            <div className="flex flex-col lg:flex-row lg:space-x-12">
                <aside className="w-full max-w-xl lg:w-52">
                    <nav
                        className="flex flex-col space-y-1 space-x-0"
                        aria-label="Preferencias personales"
                    >
                        {sidebarNavItems.map((item, index) => {
                            const isCurrent = isCurrentOrParentUrl(item.href);

                            return (
                                <Button
                                    key={`${toUrl(item.href)}-${index}`}
                                    size="sm"
                                    variant="ghost"
                                    asChild
                                    className={cn('w-full justify-start', {
                                        'bg-secondary text-secondary-foreground hover:bg-secondary':
                                            isCurrent,
                                    })}
                                >
                                    <Link
                                        href={item.href}
                                        aria-current={
                                            isCurrent ? 'page' : undefined
                                        }
                                    >
                                        {item.icon && (
                                            <item.icon
                                                className="h-4 w-4"
                                                aria-hidden="true"
                                            />
                                        )}
                                        {item.title}
                                    </Link>
                                </Button>
                            );
                        })}
                    </nav>
                </aside>

                <Separator className="my-6 lg:hidden" />

                <div className="flex-1 md:max-w-2xl">
                    <section className="max-w-xl space-y-12">
                        {children}
                    </section>
                </div>
            </div>
        </PageContainer>
    );
}
