import { router, usePage } from '@inertiajs/react';
import { Check, ChevronsUpDown, MapPinned, MapPinOff } from 'lucide-react';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { update as selectBranch } from '@/routes/current-branch';

/**
 * Branch the user works in during the session. Only active branches the
 * user has access to are listed; the backend validates the selection.
 */
export default function BranchSwitcher() {
    const { branchContext } = usePage().props;

    if (!branchContext) {
        return null;
    }

    if (branchContext.available.length === 0) {
        return (
            <div
                className="flex items-center gap-2 rounded-full border border-dashed border-border px-3 py-1 text-xs text-muted-foreground"
                title="No tienes sucursales asignadas. Comunícate con la administración."
            >
                <MapPinOff className="size-3.5" aria-hidden="true" />
                <span className="hidden sm:inline">Sin sucursal asignada</span>
                <span className="sr-only sm:hidden">Sin sucursal asignada</span>
            </div>
        );
    }

    const current = branchContext.current;

    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <Button
                    variant="outline"
                    size="sm"
                    className="max-w-56 gap-2"
                    aria-label={`Sucursal de trabajo: ${current?.name ?? 'ninguna'}. Cambiar sucursal`}
                    data-test="branch-switcher"
                >
                    <MapPinned className="size-4 shrink-0" aria-hidden="true" />
                    <span className="hidden truncate sm:inline">
                        {current?.name ?? 'Elegir sucursal'}
                    </span>
                    <ChevronsUpDown
                        className="size-3.5 shrink-0 opacity-60"
                        aria-hidden="true"
                    />
                </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end" className="w-64">
                <DropdownMenuLabel>Sucursal de trabajo</DropdownMenuLabel>
                <DropdownMenuSeparator />
                {branchContext.available.map((branch) => {
                    const selected = branch.id === current?.id;

                    return (
                        <DropdownMenuItem
                            key={branch.id}
                            role="menuitemradio"
                            aria-checked={selected}
                            onSelect={() => {
                                if (!selected) {
                                    router.put(
                                        selectBranch.url(),
                                        { branch_id: branch.id },
                                        { preserveScroll: true },
                                    );
                                }
                            }}
                        >
                            <span className="flex min-w-0 flex-1 flex-col">
                                <span className="truncate">{branch.name}</span>
                                <span className="text-xs text-muted-foreground">
                                    {branch.code}
                                    {branch.is_main && ' · Sede principal'}
                                </span>
                            </span>
                            {selected && (
                                <Check className="size-4" aria-hidden="true" />
                            )}
                        </DropdownMenuItem>
                    );
                })}
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
