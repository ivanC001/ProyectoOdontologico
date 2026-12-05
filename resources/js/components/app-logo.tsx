import { usePage } from '@inertiajs/react';
import ClinicLogo from '@/components/shared/clinic-logo';

/**
 * Brand block for the sidebar: clinic logo + clinic name.
 */
export default function AppLogo() {
    const { name } = usePage().props;

    return (
        <>
            <ClinicLogo className="size-8 bg-sidebar-primary text-sidebar-primary-foreground" />
            <div className="ml-1 grid flex-1 text-left leading-tight">
                <span className="truncate font-display text-sm font-bold">
                    {name}
                </span>
                <span className="truncate text-xs text-sidebar-muted">
                    Sistema de gestión
                </span>
            </div>
        </>
    );
}
