import { Form, Head, router, setLayoutProps } from '@inertiajs/react';
import { Lock, Power, Wrench } from 'lucide-react';
import { useState } from 'react';
import MaintenanceCard from '@/components/resources/maintenance-card';
import ResourceBlocksCard from '@/components/resources/resource-blocks-card';
import InputError from '@/components/input-error';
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
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index, show, store, update } from '@/routes/equipment';
import { store as storeBlock } from '@/routes/equipment/blocks';
import { store as storeMaintenance } from '@/routes/equipment/maintenance';
import { update as updateStatus } from '@/routes/equipment/status';
import type {
    EquipmentDetail,
    KindOption,
    MaintenanceItem,
    ResourceBlockItem,
    ResourceBranchOption,
    RoomOption,
} from '@/types';

const selectClass =
    'min-h-11 w-full rounded-md border border-input bg-background px-3 text-sm focus-visible:ring-2 focus-visible:ring-ring';

type Props = {
    equipment: EquipmentDetail | null;
    /** Branches where equipment can be registered (only when creating). */
    branches: ResourceBranchOption[];
    defaultBranchId: number | null;
    /** Active rooms of the selectable branches. */
    rooms: RoomOption[];
    kinds: KindOption[];
    blocks: ResourceBlockItem[];
    maintenance: MaintenanceItem[];
    blockKinds: KindOption[];
    maintenanceKinds: KindOption[];
    canUpdate: boolean;
};

export default function EquipmentForm({
    equipment,
    branches,
    defaultBranchId,
    rooms,
    kinds,
    blocks,
    maintenance,
    blockKinds,
    maintenanceKinds,
    canUpdate,
}: Props) {
    const [busy, setBusy] = useState(false);
    const [branchId, setBranchId] = useState<number | undefined>(
        equipment?.branch.id ??
            branches.find((branch) => branch.id === defaultBranchId)?.id ??
            branches[0]?.id,
    );

    setLayoutProps({
        breadcrumbs: [
            { title: 'Equipos', href: index() },
            equipment
                ? { title: equipment.name, href: show(equipment.id) }
                : { title: 'Nuevo equipo', href: index() },
        ],
    });

    const changeStatus = (close: () => void) => {
        if (!equipment) {
            return;
        }

        router.patch(
            updateStatus.url(equipment.id),
            { is_active: !equipment.is_active },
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

    const branchRooms = rooms.filter((room) => room.branch_id === branchId);

    return (
        <>
            <Head title={equipment ? equipment.name : 'Nuevo equipo'} />

            <PageContainer className="max-w-5xl">
                <PageHeader
                    title={equipment ? equipment.name : 'Nuevo equipo'}
                    description={
                        equipment ? (
                            <span className="flex flex-wrap items-center gap-2">
                                <span className="font-mono text-xs">
                                    {equipment.code}
                                </span>
                                <span>
                                    {equipment.branch.code} ·{' '}
                                    {equipment.branch.name}
                                </span>
                                <span>{equipment.kind_label}</span>
                                {equipment.is_active ? (
                                    <Badge variant="secondary">Activo</Badge>
                                ) : (
                                    <Badge variant="outline">Inactivo</Badge>
                                )}
                            </span>
                        ) : (
                            'Registra el equipo y, si está fijo, el consultorio donde se encuentra.'
                        )
                    }
                    actions={
                        equipment &&
                        canUpdate && (
                            <ConfirmDialog
                                trigger={
                                    <Button
                                        variant={
                                            equipment.is_active
                                                ? 'outline'
                                                : 'default'
                                        }
                                    >
                                        <Power aria-hidden="true" />
                                        {equipment.is_active
                                            ? 'Desactivar'
                                            : 'Activar'}
                                    </Button>
                                }
                                title={
                                    equipment.is_active
                                        ? `¿Desactivar ${equipment.name}?`
                                        : `¿Activar ${equipment.name}?`
                                }
                                description={
                                    equipment.is_active
                                        ? 'El equipo dejará de estar disponible. Sus datos e historial se conservan.'
                                        : 'El equipo volverá a estar disponible.'
                                }
                                confirmLabel={
                                    equipment.is_active
                                        ? 'Desactivar'
                                        : 'Activar'
                                }
                                destructive={equipment.is_active}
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
                            Tu rol permite consultar este equipo, pero no
                            modificarlo.
                        </AlertDescription>
                    </Alert>
                )}

                <Form
                    // Remount with the normalized values returned by the server.
                    key={JSON.stringify(equipment)}
                    {...(equipment ? update.form(equipment.id) : store.form())}
                    options={{ preserveScroll: true }}
                >
                    {({ processing, errors }) => (
                        <fieldset disabled={!canUpdate || processing}>
                            <legend className="sr-only">
                                Datos del equipo
                            </legend>
                            <Card className="shadow-card">
                                <CardHeader>
                                    <CardTitle className="flex items-center gap-2 font-display text-lg">
                                        <Wrench
                                            className="size-5 text-brand-secondary-strong"
                                            aria-hidden="true"
                                        />
                                        Datos del equipo
                                    </CardTitle>
                                    <CardDescription>
                                        El código es único en la sucursal.
                                    </CardDescription>
                                </CardHeader>
                                <CardContent className="grid gap-6">
                                    {!equipment && (
                                        <FormField
                                            id="branch_id"
                                            label="Sucursal"
                                            error={errors.branch_id}
                                        >
                                            {(control) => (
                                                <select
                                                    {...control}
                                                    name="branch_id"
                                                    value={branchId}
                                                    onChange={(event) =>
                                                        setBranchId(
                                                            Number(
                                                                event.target
                                                                    .value,
                                                            ),
                                                        )
                                                    }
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
                                            hint="Ej.: RX-01. Mayúsculas, números y guiones."
                                            error={errors.code}
                                        >
                                            {(control) => (
                                                <Input
                                                    {...control}
                                                    name="code"
                                                    defaultValue={
                                                        equipment?.code
                                                    }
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
                                                    defaultValue={
                                                        equipment?.name
                                                    }
                                                    required
                                                    maxLength={80}
                                                    autoComplete="off"
                                                    className="min-h-11"
                                                />
                                            )}
                                        </FormField>
                                    </div>
                                    <div className="grid items-start gap-6 md:grid-cols-3">
                                        <FormField
                                            id="kind"
                                            label="Tipo"
                                            error={errors.kind}
                                        >
                                            {(control) => (
                                                <select
                                                    {...control}
                                                    name="kind"
                                                    defaultValue={
                                                        equipment?.kind ??
                                                        kinds[0]?.value
                                                    }
                                                    className={selectClass}
                                                >
                                                    {kinds.map((kind) => (
                                                        <option
                                                            key={kind.value}
                                                            value={kind.value}
                                                        >
                                                            {kind.label}
                                                        </option>
                                                    ))}
                                                </select>
                                            )}
                                        </FormField>
                                        <FormField
                                            id="dental_room_id"
                                            label="Ubicación"
                                            error={errors.dental_room_id}
                                        >
                                            {(control) => (
                                                <select
                                                    {...control}
                                                    // Remount when the branch changes so the
                                                    // previous room is not kept.
                                                    key={branchId}
                                                    name="dental_room_id"
                                                    defaultValue={
                                                        equipment?.dental_room_id ??
                                                        ''
                                                    }
                                                    className={selectClass}
                                                >
                                                    <option value="">
                                                        Portátil (sin
                                                        consultorio)
                                                    </option>
                                                    {branchRooms.map((room) => (
                                                        <option
                                                            key={room.id}
                                                            value={room.id}
                                                        >
                                                            {room.code} ·{' '}
                                                            {room.name}
                                                        </option>
                                                    ))}
                                                </select>
                                            )}
                                        </FormField>
                                        <FormField
                                            id="serial_number"
                                            label="N.º de serie (opcional)"
                                            error={errors.serial_number}
                                        >
                                            {(control) => (
                                                <Input
                                                    {...control}
                                                    name="serial_number"
                                                    defaultValue={
                                                        equipment?.serial_number ??
                                                        ''
                                                    }
                                                    maxLength={60}
                                                    autoComplete="off"
                                                    className="min-h-11"
                                                />
                                            )}
                                        </FormField>
                                    </div>
                                    <FormField
                                        id="notes"
                                        label="Notas (opcional)"
                                        error={errors.notes}
                                    >
                                        {(control) => (
                                            <Input
                                                {...control}
                                                name="notes"
                                                defaultValue={
                                                    equipment?.notes ?? ''
                                                }
                                                maxLength={255}
                                                autoComplete="off"
                                                className="min-h-11"
                                            />
                                        )}
                                    </FormField>
                                    <div className="flex items-start gap-3">
                                        <Checkbox
                                            id="is_reservable"
                                            name="is_reservable"
                                            value="1"
                                            defaultChecked={
                                                equipment?.is_reservable ??
                                                false
                                            }
                                            aria-describedby="is_reservable-hint"
                                            aria-invalid={
                                                errors.is_reservable
                                                    ? true
                                                    : undefined
                                            }
                                        />
                                        <div className="grid gap-1">
                                            <Label htmlFor="is_reservable">
                                                Se reserva en la agenda
                                            </Label>
                                            <p
                                                id="is_reservable-hint"
                                                className="text-xs text-muted-foreground"
                                            >
                                                Márcalo si una cita puede
                                                necesitar este equipo (por
                                                ejemplo, un equipo de rayos X
                                                compartido).
                                            </p>
                                            <InputError
                                                message={errors.is_reservable}
                                            />
                                        </div>
                                    </div>
                                    {canUpdate && (
                                        <div>
                                            <Button type="submit">
                                                {equipment
                                                    ? 'Guardar cambios'
                                                    : 'Registrar equipo'}
                                            </Button>
                                        </div>
                                    )}
                                </CardContent>
                            </Card>
                        </fieldset>
                    )}
                </Form>

                {equipment && (
                    <>
                        <ResourceBlocksCard
                            blocks={blocks}
                            kinds={blockKinds}
                            form={storeBlock.form(equipment.id)}
                            canUpdate={canUpdate && equipment.is_active}
                        />

                        <MaintenanceCard
                            records={maintenance}
                            kinds={maintenanceKinds}
                            form={storeMaintenance.form(equipment.id)}
                            canUpdate={canUpdate}
                        />
                    </>
                )}
            </PageContainer>
        </>
    );
}
