import { Head, Link } from '@inertiajs/react';
import { ChevronRight, Plus, Wrench } from 'lucide-react';
import ResourceFiltersForm from '@/components/resources/resource-filters';
import EmptyState from '@/components/shared/empty-state';
import PageContainer from '@/components/shared/page-container';
import PageHeader from '@/components/shared/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { useRegionalFormat } from '@/hooks/use-regional-format';
import { create, index, show } from '@/routes/equipment';
import type {
    EquipmentListItem,
    ResourceBranchOption,
    ResourceFilters,
} from '@/types';

type Props = {
    equipment: EquipmentListItem[];
    branches: ResourceBranchOption[];
    filters: ResourceFilters;
    canCreate: boolean;
};

export default function EquipmentIndex({
    equipment,
    branches,
    filters,
    canCreate,
}: Props) {
    const format = useRegionalFormat();
    const newEquipmentButton = canCreate && (
        <Button asChild className="min-h-11">
            <Link href={create()}>
                <Plus aria-hidden="true" />
                Nuevo equipo
            </Link>
        </Button>
    );

    return (
        <>
            <Head title="Equipos" />

            <PageContainer>
                <PageHeader
                    title="Equipos"
                    description="Equipos de imagen, esterilización y otros de cada sucursal, con su mantenimiento."
                    actions={newEquipmentButton}
                />

                <ResourceFiltersForm
                    form={index.form()}
                    branches={branches}
                    filters={filters}
                />

                {equipment.length === 0 ? (
                    <EmptyState
                        icon={Wrench}
                        title="No hay equipos con estos filtros"
                        description={
                            canCreate
                                ? 'Registra los equipos de la sucursal para llevar su mantenimiento y sus bloqueos.'
                                : 'Un administrador de la sucursal debe registrar los equipos.'
                        }
                        action={newEquipmentButton}
                    />
                ) : (
                    <Card className="@container gap-0 py-0 shadow-card">
                        <Table>
                            <TableHeader>
                                <TableRow className="hover:bg-transparent">
                                    <TableHead className="hidden px-4 @xl:table-cell">
                                        Código
                                    </TableHead>
                                    <TableHead className="px-4 @xl:px-2">
                                        Nombre
                                    </TableHead>
                                    <TableHead className="hidden @2xl:table-cell">
                                        Tipo
                                    </TableHead>
                                    <TableHead className="hidden @2xl:table-cell">
                                        Ubicación
                                    </TableHead>
                                    <TableHead className="hidden @3xl:table-cell">
                                        Próximo mantenimiento
                                    </TableHead>
                                    <TableHead>Estado</TableHead>
                                    <TableHead className="w-10">
                                        <span className="sr-only">Abrir</span>
                                    </TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {equipment.map((item) => (
                                    <TableRow
                                        key={item.id}
                                        className={
                                            item.is_active
                                                ? ''
                                                : 'text-muted-foreground'
                                        }
                                    >
                                        <TableCell className="hidden px-4 font-mono text-xs @xl:table-cell">
                                            {item.code}
                                        </TableCell>
                                        <TableCell className="px-4 @xl:px-2">
                                            <div className="flex flex-wrap items-center gap-2">
                                                <span className="font-mono text-xs text-muted-foreground @xl:hidden">
                                                    {item.code}
                                                </span>
                                                <Link
                                                    href={show(item.id)}
                                                    className="font-medium hover:underline"
                                                >
                                                    {item.name}
                                                </Link>
                                                {item.is_reservable && (
                                                    <Badge variant="outline">
                                                        Reservable
                                                    </Badge>
                                                )}
                                            </div>
                                            {item.serial_number && (
                                                <p className="text-xs text-muted-foreground">
                                                    Serie: {item.serial_number}
                                                </p>
                                            )}
                                            <p className="text-xs text-muted-foreground @2xl:hidden">
                                                {item.kind_label} ·{' '}
                                                {item.room ?? 'Portátil'}
                                            </p>
                                            {item.next_due_on && (
                                                <p className="text-xs text-muted-foreground @3xl:hidden">
                                                    Próximo mantenimiento:{' '}
                                                    {format.civilDate(
                                                        item.next_due_on,
                                                    )}
                                                </p>
                                            )}
                                        </TableCell>
                                        <TableCell className="hidden @2xl:table-cell">
                                            {item.kind_label}
                                        </TableCell>
                                        <TableCell className="hidden @2xl:table-cell">
                                            {item.room ?? 'Portátil'}
                                        </TableCell>
                                        <TableCell className="hidden @3xl:table-cell">
                                            {item.next_due_on
                                                ? format.civilDate(
                                                      item.next_due_on,
                                                  )
                                                : '—'}
                                        </TableCell>
                                        <TableCell>
                                            {item.is_active ? (
                                                <Badge variant="secondary">
                                                    Activo
                                                </Badge>
                                            ) : (
                                                <Badge variant="outline">
                                                    Inactivo
                                                </Badge>
                                            )}
                                        </TableCell>
                                        <TableCell>
                                            <Link
                                                href={show(item.id)}
                                                aria-label={`Abrir ${item.name}`}
                                                className="flex size-8 items-center justify-center rounded-md hover:bg-accent"
                                            >
                                                <ChevronRight
                                                    className="size-4"
                                                    aria-hidden="true"
                                                />
                                            </Link>
                                        </TableCell>
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                    </Card>
                )}
            </PageContainer>
        </>
    );
}

EquipmentIndex.layout = {
    breadcrumbs: [{ title: 'Equipos', href: index() }],
};
