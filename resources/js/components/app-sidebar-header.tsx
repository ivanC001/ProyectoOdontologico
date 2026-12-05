import { Breadcrumbs } from '@/components/breadcrumbs';
import BranchSwitcher from '@/components/shared/branch-switcher';
import ThemeToggle from '@/components/shared/theme-toggle';
import UserMenu from '@/components/shared/user-menu';
import { Separator } from '@/components/ui/separator';
import { SidebarTrigger } from '@/components/ui/sidebar';
import type { BreadcrumbItem as BreadcrumbItemType } from '@/types';

export function AppSidebarHeader({
    breadcrumbs = [],
}: {
    breadcrumbs?: BreadcrumbItemType[];
}) {
    const currentTitle = breadcrumbs.at(-1)?.title;

    return (
        <header className="flex h-16 shrink-0 items-center gap-3 border-b border-border/70 px-4 transition-[width,height] ease-linear md:px-6">
            <SidebarTrigger className="-ml-1 size-9" />
            <Separator orientation="vertical" className="h-5!" />

            <div className="min-w-0 flex-1">
                <div className="hidden sm:block">
                    <Breadcrumbs breadcrumbs={breadcrumbs} />
                </div>
                {currentTitle && (
                    <p className="truncate text-sm font-medium sm:hidden">
                        {currentTitle}
                    </p>
                )}
            </div>

            <div className="flex items-center gap-1 md:gap-2">
                <BranchSwitcher />
                <ThemeToggle />
                <UserMenu />
            </div>
        </header>
    );
}
