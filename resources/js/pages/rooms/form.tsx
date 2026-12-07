import { Form, Head, Link, router, setLayoutProps } from '@inertiajs/react';
import { DoorOpen, Lock, Power, Wrench } from 'lucide-react';
import { useState } from 'react';
import ChairsCard from '@/components/resources/chairs-card';
import MaintenanceCard from '@/components/resources/maintenance-card';
import ResourceBlocksCard from '@/components/resources/resource-blocks-card';
import ConfirmDialog from '@/components/shared/confirm-dialog';
import FormField from '@/components/shared/form-field';
import PageContainer from '@/components/shared/page-container';
import PageHeader from '@/components/shared/page-header';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { show as showEquipment } from '@/routes/equipment';
import { index, show, store, update } from '@/routes/rooms';
import { store as storeBlock } from '@/routes/rooms/blocks';
import { store as storeMaintenance } from '@/routes/rooms/maintenance';
import { update as updateStatus } from '@/routes/rooms/status';
import type {
    ChairItem,
    KindOption,
    MaintenanceItem,
    ResourceBlockItem,
    ResourceBranchOption,
    RoomDetail,
} from '@/types';

const selectClass =
    'min-h-11 w-full rounded-md border border-input bg-background px-3 text-sm focus-visible:ring-2 focus-visible:ring-ring';

type Props = {
    room: RoomDetail | null;
    /** Branches where a room can be created (only when creating). */
    branches: ResourceBranchOption[];
    defaultBranchId: number | null;
    chairs: ChairItem[];
    blocks: ResourceBlockItem[];
    maintenance: MaintenanceItem[];
    equipment: { id: number; code: string; name: string; is_active: boolean }[];
    blockKinds: KindOption[];
    maintenanceKinds: KindOption[];
    canUpdate: boolean;
};

export default function RoomForm({
    room,
    branches,
    defaultBranchId,
    chairs,
    blocks,
    maintenance,
    equipment,
    blockKinds,
    maintenanceKinds,
    canUpdate,
}: Props) {
    const [busy, setBusy] = useState(false);

    setLayoutProps({
        breadcrumbs: [
            { title: 'Consultorios', href: index() },
            room
                ? { title: room.name, href: show(room.id) }
                : { title: 'Nuevo consultorio', href: index() },
        ],
    });

    const changeStatus = (close: () => void) => {
        if (!room) {
            return;
        }

        router.patch(
            updateStatus.url(room.id),
            { is_active: !room.is_active },
            {
                preserveScroll: true,
                onStart: () => setBusy(true),
                onFinish: () => {
                    setBusy(false);
                    close();
                },
            },
        );
    };

    const activeChairs = chairs
        .filter((chair) => chair.is_active)
        .map(({ id, name }) => ({ id, name }));
    const branchDefault =
        branches.find((branch) => branch.id === defaultBranchId)?.id ??
        branches[0]?.id;

    return (
        <>
            <Head title={room ? room.name : 'Nuevo consultorio'} />

            <PageContainer className="max-w-5xl">
                <PageHeader
                    title={room ? room.name : 'Nuevo consultorio'}
                    description={
                        room ? (
                            <span className="flex flex-wrap items-center gap-2">
                                <span className="font-mono text-xs">
                                    {room.code}
                                </span>
                                <span>
                                    {room.branch.code} · {room.branch.name}
                                </span>
                                {room.is_active ? (
                                    <Badge variant="secondary">Activo</Badge>
                                ) : (
                                    <Badge variant="outline">Inactivo</Badge>
                                )}
                                <span>
                                    Capacidad: {room.capacity}{' '}
                                    {room.capacity === 1
                                        ? 'sillón'
                                        : 'sillones'}
                                </span>
                            </span>
                        ) : (
                            'Registra el consultorio; después podrás añadir sus sillones.'
                        )
                    }
                    actions={
                        room &&
                        canUpdate && (
                            <ConfirmDialog
                                trigger={
                                    <Button
                                        variant={
                                            room.is_active
                                                ? 'outline'
                                                : 'default'
                                        }
                                    >
                                        <Power aria-hidden="true" />
                                        {room.is_active
                                            ? 'Desactivar'
                                            : 'Activar'}
                                    </Button>
                                }
                                title={
                                    room.is_active
                                        ? `¿Desactivar ${room.name}?`
                                        : `¿Activar ${room.name}?`
                                }
                                description={
                                    room.is_active
                                        ? 'El consultorio y sus sillones dejarán de estar disponibles para nuevas reservas. Sus datos e historial se conservan.'
                                        : 'El consultorio volverá a estar disponible para nuevas reservas.'
                                }
                                confirmLabel={
                                    room.is_active ? 'Desactivar' : 'Activar'
                                }
                                destructive={room.is_active}
                                processing={busy}
                                onConfirm={changeStatus}
                            />
                        )
                    }
                />

                {!canUpdate && (
                    <Alert role="status">
                        <Lock aria-hidden="true" />
                        <AlertTitle>Solo lectura</AlertTitle>
                        <AlertDescription>
                            Tu rol permite consultar este consultorio, pero no
                            modificarlo.
                        </AlertDescription>
                    </Alert>
                )}

                <Form
                    // Remount with the normalized values returned by the server.
                    key={JSON.stringify(room)}
                    {...(room ? update.form(room.id) : store.form())}
                    options={{ preserveScroll: true }}
                >
                    {({ processing, errors }) => (
                        <fieldset disabled={!canUpdate || processing}>
                            <legend className="sr-only">
                                Datos del consultorio
                            </legend>
                            <Card className="shadow-card">
                                <CardHeader>
                                    <CardTitle className="flex items-center gap-2 font-display text-lg">
                                        <DoorOpen
                                            className="size-5 text-brand-secondary-strong"
                                            aria-hidden="true"
                                        />
                                        Datos del consultorio
                                    </CardTitle>
                                    <CardDescription>
                                        El código y el nombre son únicos en la
                                        sucursal.
                                    </CardDescription>
                                </CardHeader>
                                <CardContent className="grid gap-6">
                                    {!room && (
                                        <FormField
                                            id="branch_id"
                                            label="Sucursal"
                                            error={errors.branch_id}
                                        >
                                            {(control) => (
                                                <select
                                                    {...control}
                                                    name="branch_id"
                                                    defaultValue={branchDefault}
                                                    required
                                                    className={selectClass}
                                                >
                                                    {branches.map((branch) => (
                                                        <option
                                                            key={branch.id}
                                                            value={branch.id}
                                                        >
                                                            {branch.code} ·{' '}
                                                            {branch.name}
                                                        </option>
                                                    ))}
                                                </select>
                                            )}
                                        </FormField>
                                    )}
                                    <div className="grid items-start gap-6 md:grid-cols-[12rem_1fr]">
                                        <FormField
                                            id="code"
                                            label="Código"
                                            hint="Ej.: C1. Mayúsculas, números y guiones."
                                            error={errors.code}
                                        >
                                            {(control) => (
                                                <Input
                                                    {...control}
                                                    name="code"
                                                    defaultValue={room?.code}
                                                    required
                                                    maxLength={10}
                                                    autoComplete="off"
                                                    className="min-h-11 font-mono uppercase"
                                                />
                                            )}
                                        </FormField>
                                        <FormField
                                            id="name"
                                            label="Nombre"
                                            error={errors.name}
                                        >
                                            {(control) => (
                                                <Input
                                                    {...control}
                                                    name="name"
                                                    defaultValue={room?.name}
                                                    required
                                                    maxLength={80}
                                                    autoComplete="off"
                                                    className="min-h-11"
                                                />
                                            )}
                                        </FormField>
                                    </div>
                                    <FormField
                                        id="description"
                                        label="Descripción (opcional)"
                                        error={errors.description}
                                    >
                                        {(control) => (
                                            <Input
                                                {...control}
                                                name="description"
                                                defaultValue={
                                                    room?.description ?? ''
                                                }
                                                maxLength={255}
                                                autoComplete="off"
                                                className="min-h-11"
                                            />
                                        )}
                                    </FormField>
                                    {canUpdate && (
                                        <div>
                                            <Button type="submit">
                                                {room
                                                    ? 'Guardar cambios'
                                                    : 'Registrar consultorio'}
                                            </Button>
                                        </div>
                                    )}
                                </CardContent>
                            </Card>
                        </fieldset>
                    )}
                </Form>

                {room && (
                    <>
                        <ChairsCard
                            roomId={room.id}
                            chairs={chairs}
                            canUpdate={canUpdate}
                        />

                        <ResourceBlocksCard
                            blocks={blocks}
                            kinds={blockKinds}
                            form={storeBlock.form(room.id)}
                            chairs={activeChairs}
                            canUpdate={canUpdate && room.is_active}
                        />

                        <MaintenanceCard
                            records={maintenance}
                            kinds={maintenanceKinds}
                            form={storeMaintenance.form(room.id)}
                            chairs={chairs.map(({ id, name }) => ({
                                id,
                                name,
                            }))}
                            canUpdate={canUpdate}
                        />

                        <Card className="shadow-card">
                            <CardHeader>
                                <CardTitle className="flex items-center gap-2 font-display text-lg">
                                    <Wrench
                                        className="size-5 text-brand-secondary-strong"
                                        aria-hidden="true"
                                    />
                                    Equipos del consultorio
                                </CardTitle>
                                <CardDescription>
                                    Equipos fijos en este consultorio. Se
                                    gestionan desde Equipos.
                                </CardDescription>
                            </CardHeader>
                            <CardContent>
                                {equipment.length === 0 ? (
                                    <p className="text-sm text-muted-foreground">
                                        No hay equipos fijos en este
                                        consultorio.
                                    </p>
                                ) : (
                                    <ul className="grid gap-2">
                                        {equipment.map((item) => (
                                            <li
                                                key={item.id}
                                                className="flex flex-wrap items-center gap-2 text-sm"
                                            >
                                                <span className="font-mono text-xs text-muted-foreground">
                                                    {item.code}
                                                </span>
                                                <Link
                                                    href={showEquipment(
                                                        item.id,
                                                    )}
                                                    className="font-medium hover:underline"
                                                >
                                                    {item.name}
                                                </Link>
                                                {!item.is_active && (
                                                    <Badge variant="outline">
                                                        Inactivo
                                                    </Badge>
                                                )}
                                            </li>
                                        ))}
                                    </ul>
                                )}
                            </CardContent>
                        </Card>
                    </>
                )}
            </PageContainer>
        </>
    );
}
