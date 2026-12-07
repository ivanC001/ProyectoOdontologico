import { Head, Link } from '@inertiajs/react';
import { ChevronRight, DoorOpen, Plus } from 'lucide-react';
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
import { create, index, show } from '@/routes/rooms';
import type {
    ResourceBranchOption,
    ResourceFilters,
    RoomListItem,
} from '@/types';

/** "1 de 2 sillones": active chairs out of all chairs. */
function capacityLabel(room: RoomListItem): string {
    return `${room.capacity} de ${room.chairs_count} ${room.chairs_count === 1 ? 'sillón' : 'sillones'}`;
}

type Props = {
    rooms: RoomListItem[];
    branches: ResourceBranchOption[];
    filters: ResourceFilters;
    canCreate: boolean;
};

export default function RoomsIndex({
    rooms,
    branches,
    filters,
    canCreate,
}: Props) {
    const newRoomButton = canCreate && (
        <Button asChild className="min-h-11">
            <Link href={create()}>
                <Plus aria-hidden="true" />
                Nuevo consultorio
            </Link>
        </Button>
    );

    return (
        <>
            <Head title="Consultorios" />

            <PageContainer>
                <PageHeader
                    title="Consultorios"
                    description="Consultorios y sillones de cada sucursal. La capacidad es el número de sillones activos."
                    actions={newRoomButton}
                />

                <ResourceFiltersForm
                    form={index.form()}
                    branches={branches}
                    filters={filters}
                />

                {rooms.length === 0 ? (
                    <EmptyState
                        icon={DoorOpen}
                        title="No hay consultorios con estos filtros"
                        description={
                            canCreate
                                ? 'Registra el primer consultorio de la sucursal y luego sus sillones.'
                                : 'Un administrador de la sucursal debe registrar los consultorios.'
                        }
                        action={newRoomButton}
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
                                    <TableHead className="hidden @lg:table-cell">
                                        Capacidad
                                    </TableHead>
                                    <TableHead className="hidden @2xl:table-cell">
                                        Bloqueos vigentes
                                    </TableHead>
                                    <TableHead>Estado</TableHead>
                                    <TableHead className="w-10">
                                        <span className="sr-only">Abrir</span>
                                    </TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {rooms.map((room) => (
                                    <TableRow
                                        key={room.id}
                                        className={
                                            room.is_active
                                                ? ''
                                                : 'text-muted-foreground'
                                        }
                                    >
                                        <TableCell className="hidden px-4 font-mono text-xs @xl:table-cell">
                                            {room.code}
                                        </TableCell>
                                        <TableCell className="px-4 @xl:px-2">
                                            <span className="mr-2 font-mono text-xs text-muted-foreground @xl:hidden">
                                                {room.code}
                                            </span>
                                            <Link
                                                href={show(room.id)}
                                                className="font-medium hover:underline"
                                            >
                                                {room.name}
                                            </Link>
                                            {room.description && (
                                                <p className="max-w-72 truncate text-xs text-muted-foreground">
                                                    {room.description}
                                                </p>
                                            )}
                                            <p className="text-xs text-muted-foreground @lg:hidden">
                                                {capacityLabel(room)}
                                            </p>
                                            {room.current_blocks_count > 0 && (
                                                <p className="text-xs text-muted-foreground @2xl:hidden">
                                                    {room.current_blocks_count ===
                                                    1
                                                        ? '1 bloqueo vigente'
                                                        : `${room.current_blocks_count} bloqueos vigentes`}
                                                </p>
                                            )}
                                        </TableCell>
                                        <TableCell className="hidden @lg:table-cell">
                                            {capacityLabel(room)}
                                        </TableCell>
                                        <TableCell className="hidden @2xl:table-cell">
                                            {room.current_blocks_count > 0 ? (
                                                <Badge variant="outline">
                                                    {room.current_blocks_count}
                                                </Badge>
                                            ) : (
                                                '—'
                                            )}
                                        </TableCell>
                                        <TableCell>
                                            {room.is_active ? (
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
                                                href={show(room.id)}
                                                aria-label={`Abrir ${room.name}`}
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

RoomsIndex.layout = {
    breadcrumbs: [{ title: 'Consultorios', href: index() }],
};
