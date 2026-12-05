import type { InertiaLinkProps } from '@inertiajs/react';
import type { LucideIcon } from 'lucide-react';
import type { Abilities } from '@/types/auth';

export type BreadcrumbItem = {
    title: string;
    href: NonNullable<InertiaLinkProps['href']>;
};

export type NavItem = {
    title: string;
    href: NonNullable<InertiaLinkProps['href']>;
    icon?: LucideIcon | null;
    isActive?: boolean;
};

/**
 * A module entry of the administrative sidebar. Modules that are not built
 * yet have no `href`: they are rendered disabled and never produce a 404.
 */
export type ModuleNavItem = {
    title: string;
    icon: LucideIcon;
    href?: NonNullable<InertiaLinkProps['href']>;
    /**
     * Ability required to see the entry. It only hides the link; the
     * backend always enforces the authorization (403).
     */
    can?: keyof Abilities;
};

export type NavGroup = {
    label: string;
    items: ModuleNavItem[];
};
