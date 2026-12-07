import { Form, router } from '@inertiajs/react';
import { Armchair, Pencil, Plus, Power } from 'lucide-react';
import { useState } from 'react';
import type { ReactNode } from 'react';
import ConfirmDialog from '@/components/shared/confirm-dialog';
import FormField from '@/components/shared/form-field';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { useRegionalFormat } from '@/hooks/use-regional-format';
import { store, update } from '@/routes/rooms/chairs';
import { update as updateStatus } from '@/routes/rooms/chairs/status';
import type { ChairItem } from '@/types';

/**
 * Create or edit a chair of the room in a dialog.
 */
function ChairDialog({
    roomId,
    chair,
    trigger,
}: {
    roomId: number;
    chair: ChairItem | null;
    trigger: ReactNode;
}) {
    const [open, setOpen] = useState(false);

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>{trigger}</DialogTrigger>
            <DialogContent>
                <DialogTitle>
                    {chair ? `Editar ${chair.name}` : 'Nuevo sillón'}
                </DialogTitle>
                <DialogDescription>
                    El código es único dentro del consultorio.
                </DialogDescription>
                <Form
                    {...(chair
                        ? update.form({ room: roomId, chair: chair.id })
                        : store.form(roomId))}
                    options={{ preserveScroll: true }}
                    onSuccess={() => setOpen(false)}
                    className="grid gap-4"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid items-start gap-4 sm:grid-cols-[9rem_1fr]">
                                <FormField
                                    id="chair-code"
                                    label="Código"
                                    hint="Ej.: S1"
                                    error={errors.code}
                                >
                                    {(control) => (
                                        <Input
                                            {...control}
                                            name="code"
                                            defaultValue={chair?.code}
                                            required
                                            maxLength={10}
                                            autoComplete="off"
                                            className="min-h-11 font-mono uppercase"
                                        />
                                    )}
                                </FormField>
                                <FormField
                                    id="chair-name"
                                    label="Nombre"
                                    error={errors.name}
                                >
                                    {(control) => (
                                        <Input
                                            {...control}
                                            name="name"
                                            defaultValue={chair?.name}
                                            required
                                            maxLength={80}
                                            autoComplete="off"
                                            className="min-h-11"
                                        />
                                    )}
                                </FormField>
                            </div>
                            <FormField
                                id="chair-notes"
                                label="Notas (opcional)"
                                error={errors.notes}
                            >
                                {(control) => (
                                    <Input
                                        {...control}
                                        name="notes"
                                        defaultValue={chair?.notes ?? ''}
                                        maxLength={255}
                                        autoComplete="off"
                                        className="min-h-11"
                                    />
                                )}
                            </FormField>
                            <DialogFooter>
                                <Button type="submit" disabled={processing}>
                                    {chair
                                        ? 'Guardar cambios'
                                        : 'Registrar sillón'}
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}

/**
 * Chairs of a room: list, create, edit and activate/deactivate.
 */
export default function ChairsCard({
    roomId,
    chairs,
    canUpdate,
}: {
    roomId: number;
    chairs: ChairItem[];
    canUpdate: boolean;
}) {
    const format = useRegionalFormat();
    const [busy, setBusy] = useState(false);

    const toggle = (chair: ChairItem, close: () => void) => {
        router.patch(
            updateStatus.url({ room: roomId, chair: chair.id }),
            { is_active: !chair.is_active },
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

    return (
        <Card className="shadow-card">
            <CardHeader className="flex flex-row flex-wrap items-start justify-between gap-3">
                <div className="grid gap-1.5">
                    <CardTitle className="flex items-center gap-2 font-display text-lg">
                        <Armchair
                            className="size-5 text-brand-secondary-strong"
                            aria-hidden="true"
                        />
                        Sillones
                    </CardTitle>
                    <CardDescription>
                        Solo los sillones activos cuentan para la capacidad.
                    </CardDescription>
                </div>
                {canUpdate && (
                    <ChairDialog
                        roomId={roomId}
                        chair={null}
                        trigger={
                            <Button variant="outline">
                                <Plus aria-hidden="true" />
                                Nuevo sillón
                            </Button>
                        }
                    />
                )}
            </CardHeader>
            <CardContent>
                {chairs.length === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        Este consultorio aún no tiene sillones.
                    </p>
                ) : (
                    <ul className="grid gap-2">
                        {chairs.map((chair) => (
                            <li
                                key={chair.id}
                                className="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-border px-3 py-2 text-sm"
                            >
                                <div className="grid min-w-0 gap-1">
                                    <span className="flex flex-wrap items-center gap-2 font-medium">
                                        <span className="font-mono text-xs text-muted-foreground">
                                            {chair.code}
                                        </span>
                                        {chair.name}
                                        {chair.is_active ? (
                                            <Badge variant="secondary">
                                                Activo
                                            </Badge>
                                        ) : (
                                            <Badge variant="outline">
                                                Inactivo
                                            </Badge>
                                        )}
                                    </span>
                                    {(chair.notes || chair.next_due_on) && (
                                        <span className="text-xs text-muted-foreground">
                                            {[
                                                chair.notes,
                                                chair.next_due_on
                                                    ? `Próximo mantenimiento: ${format.civilDate(chair.next_due_on)}`
                                                    : null,
                                            ]
                                                .filter(Boolean)
                                                .join(' · ')}
                                        </span>
                                    )}
                                </div>
                                {canUpdate && (
                                    <div className="flex gap-1">
                                        <ChairDialog
                                            roomId={roomId}
                                            chair={chair}
                                            trigger={
                                                <Button
                                                    variant="ghost"
                                                    size="sm"
                                                    aria-label={`Editar ${chair.name}`}
                                                >
                                                    <Pencil aria-hidden="true" />
                                                </Button>
                                            }
                                        />
                                        <ConfirmDialog
                                            trigger={
                                                <Button
                                                    variant="ghost"
                                                    size="sm"
                                                    aria-label={
                                                        chair.is_active
                                                            ? `Desactivar ${chair.name}`
                                                            : `Activar ${chair.name}`
                                                    }
                                                >
                                                    <Power aria-hidden="true" />
                                                </Button>
                                            }
                                            title={
                                                chair.is_active
                                                    ? `¿Desactivar ${chair.name}?`
                                                    : `¿Activar ${chair.name}?`
                                            }
                                            description={
                                                chair.is_active
                                                    ? 'El sillón dejará de contar para la capacidad y no podrá reservarse. Su historial se conserva.'
                                                    : 'El sillón volverá a contar para la capacidad del consultorio.'
                                            }
                                            confirmLabel={
                                                chair.is_active
                                                    ? 'Desactivar'
                                                    : 'Activar'
                                            }
                                            destructive={chair.is_active}
                                            processing={busy}
                                            onConfirm={(close) =>
                                                toggle(chair, close)
                                            }
                                        />
                                    </div>
                                )}
                            </li>
                        ))}
                    </ul>
                )}
            </CardContent>
        </Card>
    );
}
