import { Link, usePage } from '@inertiajs/react';
import { ChevronRight } from 'lucide-react';
import {
    Collapsible,
    CollapsibleContent,
    CollapsibleTrigger,
} from '@/components/ui/collapsible';
import {
    SidebarGroup,
    SidebarGroupContent,
    SidebarGroupLabel,
    SidebarMenu,
    SidebarMenuBadge,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { useCurrentUrl } from '@/hooks/use-current-url';
import type { ModuleNavItem, NavGroup } from '@/types';

const groupLabelClass =
    'text-[11px] font-semibold tracking-wider text-sidebar-muted uppercase';

function ModuleItem({ item }: { item: ModuleNavItem }) {
    const { isCurrentUrl } = useCurrentUrl();
    const Icon = item.icon;

    if (!item.href) {
        // Not implemented yet: focusable and announced as disabled, never a link.
        return (
            <SidebarMenuItem>
                <SidebarMenuButton
                    aria-disabled="true"
                    tooltip={{ children: `${item.title} (próximamente)` }}
                    className="cursor-not-allowed text-sidebar-foreground/55 hover:bg-transparent hover:text-sidebar-foreground/55"
                >
                    <Icon aria-hidden="true" />
                    <span>{item.title}</span>
                </SidebarMenuButton>
                <SidebarMenuBadge className="text-[10px] font-medium tracking-wide text-sidebar-muted uppercase">
                    Pronto
                </SidebarMenuBadge>
            </SidebarMenuItem>
        );
    }

    return (
        <SidebarMenuItem>
            <SidebarMenuButton
                asChild
                isActive={isCurrentUrl(item.href)}
                tooltip={{ children: item.title }}
                className="data-[active=true]:shadow-[inset_3px_0_0_var(--sidebar-primary)]"
            >
                <Link href={item.href} prefetch>
                    <Icon aria-hidden="true" />
                    <span>{item.title}</span>
                </Link>
            </SidebarMenuButton>
        </SidebarMenuItem>
    );
}

/**
 * Grouped module navigation. Groups with available modules are always
 * expanded; groups made only of future modules start collapsed.
 */
export function NavMain({ groups }: { groups: NavGroup[] }) {
    const { auth } = usePage().props;

    return (
        <>
            {groups.map((group) => {
                // Hide entries that require an ability the user lacks.
                const items = group.items.filter(
                    (item) => item.can === undefined || auth.can[item.can],
                );
                const hasAvailableModules = items.some(
                    (item) => item.href !== undefined,
                );

                const menu = (
                    <SidebarGroupContent>
                        <SidebarMenu>
                            {items.map((item) => (
                                <ModuleItem key={item.title} item={item} />
                            ))}
                        </SidebarMenu>
                    </SidebarGroupContent>
                );

                if (hasAvailableModules) {
                    return (
                        <SidebarGroup key={group.label} className="py-1">
                            <SidebarGroupLabel className={groupLabelClass}>
                                {group.label}
                            </SidebarGroupLabel>
                            {menu}
                        </SidebarGroup>
                    );
                }

                return (
                    <Collapsible
                        key={group.label}
                        className="group/collapsible"
                    >
                        <SidebarGroup className="py-1">
                            <SidebarGroupLabel
                                asChild
                                className={`${groupLabelClass} hover:bg-sidebar-accent hover:text-sidebar-accent-foreground`}
                            >
                                <CollapsibleTrigger>
                                    {group.label}
                                    <ChevronRight
                                        aria-hidden="true"
                                        className="ml-auto transition-transform group-data-[state=open]/collapsible:rotate-90"
                                    />
                                </CollapsibleTrigger>
                            </SidebarGroupLabel>
                            <CollapsibleContent>{menu}</CollapsibleContent>
                        </SidebarGroup>
                    </Collapsible>
                );
            })}
        </>
    );
}
