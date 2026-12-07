import {
    CheckCircle2,
    ChevronRight,
    Search,
    Stethoscope,
    UserRound,
    Users,
    XCircle,
} from 'lucide-react';
import type { ReactNode } from 'react';
import EmptyState from '@/components/shared/empty-state';
import FormField from '@/components/shared/form-field';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';

import type { StaffDirectoryEntry, StaffDirectoryFilters } from '@/types/staff';
export type { StaffDirectoryEntry, StaffDirectoryFilters } from '@/types/staff';

type Props = {
    entries: StaffDirectoryEntry[];
    branches: { id: number; name: string }[];
    filters: StaffDirectoryFilters;
    total: number;
    processing?: boolean;
    pagination?: ReactNode;
    onFilterChange: (filters: StaffDirectoryFilters) => void;
    onOpen: (entry: StaffDirectoryEntry) => void;
};

export const emptyStaffFilters: StaffDirectoryFilters = {
    search: '',
    status: 'all',
    kind: 'all',
    branchId: '',
};

export default function StaffDirectory({
    entries,
    branches,
    filters,
    total,
    processing = false,
    pagination,
    onFilterChange,
    onOpen,
}: Props) {
    const hasFilters =
        filters.search.trim() !== '' ||
        filters.status !== 'all' ||
        filters.kind !== 'all' ||
        filters.branchId !== '';

    return (
        <section
            aria-label="Directorio del personal"
            aria-busy={processing}
            className="grid min-w-0 gap-4"
        >
            <form
                className="grid items-start gap-4 sm:grid-cols-2 xl:grid-cols-[2fr_1fr_1fr_1fr]"
                onSubmit={(event) => event.preventDefault()}
                role="search"
                aria-label="Filtrar personal"
            >
                <FormField
                    id="staff-search"
                    label="Buscar personal"
                    className="content-start"
                >
                    {(control) => (
                        <div className="relative">
                            <Search
                                aria-hidden="true"
                                className="pointer-events-none absolute top-3 left-3 size-4 text-muted-foreground"
                            />
                            <Input
                                {...control}
                                type="search"
                                maxLength={120}
                                autoComplete="off"
                                placeholder="Nombre, cargo o COP"
                                value={filters.search}
                                onChange={(event) =>
                                    onFilterChange({
                                        ...filters,
                                        search: event.target.value,
                                    })
                                }
                                className="min-h-11 pl-9"
                            />
                        </div>
                    )}
                </FormField>
                <FormField
                    id="staff-kind"
                    label="Tipo de personal"
                    className="content-start"
                >
                    {(control) => (
                        <select
                            {...control}
                            value={filters.kind}
                            onChange={(event) =>
                                onFilterChange({
                                    ...filters,
                                    kind: event.target
                                        .value as StaffDirectoryFilters['kind'],
                                })
                            }
                            className="min-h-11 w-full min-w-0 rounded-md border border-input bg-background px-3 text-sm focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                        >
                            <option value="all">Todo el personal</option>
                            <option value="professional">Odontólogos</option>
                            <option value="employee">Otro personal</option>
                        </select>
                    )}
                </FormField>
                <FormField
                    id="staff-branch"
                    label="Sucursal"
                    className="content-start"
                >
                    {(control) => (
                        <select
                            {...control}
                            value={filters.branchId}
                            onChange={(event) =>
                                onFilterChange({
                                    ...filters,
                                    branchId: event.target.value,
                                })
                            }
                            className="min-h-11 w-full min-w-0 rounded-md border border-input bg-background px-3 text-sm focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                        >
                            <option value="">Todas las accesibles</option>
                            {branches.map((branch) => (
                                <option
                                    key={branch.id}
                                    value={String(branch.id)}
                                >
                                    {branch.name}
                                </option>
                            ))}
                        </select>
                    )}
                </FormField>
                <FormField
                    id="staff-status"
                    label="Estado"
                    className="content-start"
                >
                    {(control) => (
                        <select
                            {...control}
                            value={filters.status}
                            onChange={(event) =>
                                onFilterChange({
                                    ...filters,
                                    status: event.target
                                        .value as StaffDirectoryFilters['status'],
                                })
                            }
                            className="min-h-11 w-full min-w-0 rounded-md border border-input bg-background px-3 text-sm focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                        >
                            <option value="all">Todos los estados</option>
                            <option value="active">Activo</option>
                            <option value="inactive">Inactivo</option>
                        </select>
                    )}
                </FormField>
            </form>

            <div className="flex flex-wrap items-center justify-between gap-2">
                <p
                    role="status"
                    aria-live="polite"
                    aria-atomic="true"
                    className="text-sm text-muted-foreground"
                >
                    {processing
                        ? 'Actualizando personal…'
                        : `${total} ${total === 1 ? 'persona encontrada' : 'personas encontradas'}`}
                </p>
                {hasFilters && (
                    <Button
                        type="button"
                        variant="ghost"
                        className="min-h-11"
                        onClick={() => onFilterChange({ ...emptyStaffFilters })}
                    >
                        Limpiar filtros
                    </Button>
                )}
            </div>

            {entries.length === 0 ? (
                <EmptyState
                    icon={Users}
                    title={
                        hasFilters
                            ? 'No hay coincidencias'
                            : 'Aún no hay personal registrado'
                    }
                    description={
                        hasFilters
                            ? 'Prueba con otro nombre, sucursal o estado.'
                            : 'Registra una ficha para organizar el equipo de la clínica.'
                    }
                />
            ) : (
                <Card className="@container min-w-0 overflow-hidden py-0">
                    <Table className="table-fixed">
                        <caption className="sr-only">
                            Personal de la clínica, especialidades, sucursales y
                            estado.
                        </caption>
                        <TableHeader>
                            <TableRow>
                                <TableHead className="w-auto px-4 py-3">
                                    Persona
                                </TableHead>
                                <TableHead className="hidden w-1/4 @2xl:table-cell">
                                    Sucursales
                                </TableHead>
                                <TableHead className="hidden w-28 @xl:table-cell">
                                    Estado
                                </TableHead>
                                <TableHead className="w-14">
                                    <span className="sr-only">Abrir ficha</span>
                                </TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {entries.map((entry) => (
                                <TableRow
                                    key={entry.id}
                                    className={
                                        processing ? 'opacity-60' : undefined
                                    }
                                >
                                    <TableCell className="px-4 py-4 whitespace-normal">
                                        <div className="flex min-w-0 gap-3">
                                            <span className="hidden size-10 shrink-0 items-center justify-center rounded-full bg-secondary text-secondary-foreground @sm:flex">
                                                {entry.isProfessional ? (
                                                    <Stethoscope
                                                        className="size-5"
                                                        aria-hidden="true"
                                                    />
                                                ) : (
                                                    <UserRound
                                                        className="size-5"
                                                        aria-hidden="true"
                                                    />
                                                )}
                                            </span>
                                            <div className="min-w-0 space-y-1">
                                                <button
                                                    type="button"
                                                    onClick={() =>
                                                        onOpen(entry)
                                                    }
                                                    disabled={processing}
                                                    className="min-h-11 max-w-full text-left font-semibold break-words text-foreground underline-offset-4 hover:underline focus-visible:rounded-sm focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                                                >
                                                    {entry.name}
                                                </button>
                                                <p className="[overflow-wrap:anywhere] text-muted-foreground">
                                                    {entry.jobTitle}
                                                </p>
                                                {entry.isProfessional && (
                                                    <p className="text-xs [overflow-wrap:anywhere] text-muted-foreground">
                                                        {entry.copNumber
                                                            ? `COP ${entry.copNumber}`
                                                            : 'COP no registrado'}
                                                        {entry.specialties
                                                            .length > 0 &&
                                                            ` · ${entry.specialties.join(', ')}`}
                                                    </p>
                                                )}
                                                <p className="text-xs break-words text-muted-foreground @2xl:hidden">
                                                    {entry.branches.length > 0
                                                        ? entry.branches.join(
                                                              ', ',
                                                          )
                                                        : 'Sin sucursal asignada'}
                                                </p>
                                                <div className="pt-1 @xl:hidden">
                                                    <StaffStatus
                                                        isActive={
                                                            entry.isActive
                                                        }
                                                    />
                                                </div>
                                            </div>
                                        </div>
                                    </TableCell>
                                    <TableCell className="hidden whitespace-normal @2xl:table-cell">
                                        <span className="break-words">
                                            {entry.branches.length > 0
                                                ? entry.branches.join(', ')
                                                : 'Sin sucursal asignada'}
                                        </span>
                                    </TableCell>
                                    <TableCell className="hidden @xl:table-cell">
                                        <StaffStatus
                                            isActive={entry.isActive}
                                        />
                                    </TableCell>
                                    <TableCell className="pr-3">
                                        <Button
                                            type="button"
                                            size="icon"
                                            variant="ghost"
                                            className="size-11"
                                            aria-label={`Ver ficha de ${entry.name}`}
                                            disabled={processing}
                                            onClick={() => onOpen(entry)}
                                        >
                                            <ChevronRight aria-hidden="true" />
                                        </Button>
                                    </TableCell>
                                </TableRow>
                            ))}
                        </TableBody>
                    </Table>
                </Card>
            )}
            {pagination}
        </section>
    );
}

export function StaffStatus({ isActive }: { isActive: boolean }) {
    const Icon = isActive ? CheckCircle2 : XCircle;
    return (
        <Badge
            variant="outline"
            className={
                isActive
                    ? 'gap-1 border-transparent bg-success-soft text-success'
                    : 'gap-1 text-muted-foreground'
            }
        >
            <Icon aria-hidden="true" className="size-3.5" />
            {isActive ? 'Activo' : 'Inactivo'}
        </Badge>
    );
}
