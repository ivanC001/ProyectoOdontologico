import { Link } from '@inertiajs/react';
import AppLogo from '@/components/app-logo';
import { NavMain } from '@/components/nav-main';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { adminNavigation } from '@/lib/navigation';
import { dashboard } from '@/routes';

export function AppSidebar() {
    return (
        <Sidebar
            collapsible="icon"
            variant="inset"
            aria-label="Navegación principal"
        >
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton
                            size="lg"
                            asChild
                            className="hover:bg-sidebar-accent"
                        >
                            <Link href={dashboard()} prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                <NavMain groups={adminNavigation} />
            </SidebarContent>

            <SidebarFooter className="group-data-[collapsible=icon]:hidden">
                <p className="px-2 pb-1 text-[11px] leading-snug text-sidebar-muted">
                    Los módulos marcados como «Pronto» se habilitarán en
                    próximas versiones.
                </p>
            </SidebarFooter>
        </Sidebar>
    );
}
