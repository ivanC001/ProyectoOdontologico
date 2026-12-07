import { Form, router } from '@inertiajs/react';
import { CalendarX2 } from 'lucide-react';
import { useState } from 'react';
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
import { Input } from '@/components/ui/input';
import { useRegionalFormat } from '@/hooks/use-regional-format';
import { cancel } from '@/routes/resource-blocks';
import type { RouteFormDefinition } from '@/wayfinder';
import type { KindOption, ResourceBlockItem } from '@/types';

const selectClass =
    'min-h-11 w-full rounded-md border border-input bg-background px-3 text-sm focus-visible:ring-2 focus-visible:ring-ring';

type Props = {
    blocks: ResourceBlockItem[];
    kinds: KindOption[];
    /** Wayfinder form of the store route (room or equipment). */
    form: RouteFormDefinition<'post'>;
    /** For a room: its chairs, to block one of them instead of the room. */
    chairs?: { id: number; name: string }[];
    canUpdate: boolean;
};

/**
 * Blocks of a room (and its chairs) or of an equipment: list, new block and
 * cancellation. Times are entered in the clinic's time zone.
 */
export default function ResourceBlocksCard({
    blocks,
    kinds,
    form,
    chairs,
    canUpdate,
}: Props) {
    const format = useRegionalFormat();
    const [busy, setBusy] = useState(false);

    const cancelBlock = (block: ResourceBlockItem, close: () => void) => {
        router.patch(
            cancel.url(block.id),
            {},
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
            <CardHeader>
                <CardTitle className="flex items-center gap-2 font-display text-lg">
                    <CalendarX2
                        className="size-5 text-brand-secondary-strong"
                        aria-hidden="true"
                    />
                    Bloqueos
                </CardTitle>
                <CardDescription>
                    Periodos en los que no se puede reservar. Las horas son las
                    de la clínica ({format.regional.timezone}) y el fin no está
                    incluido.
                </CardDescription>
            </CardHeader>
            <CardContent className="grid gap-6">
                {canUpdate && (
                    <Form
                        // Remount when the list changes (a block registered or
                        // cancelled) so a previous overlap error does not linger.
                        key={blocks
                            .map(
                                (block) =>
                                    `${block.id}:${block.cancelled_at ?? ''}`,
                            )
                            .join(',')}
                        {...form}
                        options={{ preserveScroll: true }}
                        resetOnSuccess
                    >
                        {({ processing, errors }) => (
                            <fieldset
                                disabled={processing}
                                className="grid items-start gap-4 [color-scheme:light] sm:grid-cols-2 dark:[color-scheme:dark]"
                            >
                                <legend className="sr-only">
                                    Nuevo bloqueo
                                </legend>
                                {chairs && (
                                    <FormField
                                        id="block-target"
                                        label="Recurso"
                                        error={errors.dental_chair_id}
                                    >
                                        {(control) => (
                                            <select
                                                {...control}
                                                name="dental_chair_id"
                                                defaultValue=""
                                                className={selectClass}
                                            >
                                                <option value="">
                                                    Todo el consultorio
                                                </option>
                                                {chairs.map((chair) => (
                                                    <option
                                                        key={chair.id}
                                                        value={chair.id}
                                                    >
                                                        Sillón: {chair.name}
                                                    </option>
                                                ))}
                                            </select>
                                        )}
                                    </FormField>
                                )}
                                <FormField
                                    id="block-kind"
                                    label="Tipo"
                                    error={errors.kind}
                                >
                                    {(control) => (
                                        <select
                                            {...control}
                                            name="kind"
                                            defaultValue={kinds[0]?.value}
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
                                    id="block-start"
                                    label="Desde"
                                    error={errors.starts_at_local}
                                >
                                    {(control) => (
                                        <Input
                                            {...control}
                                            name="starts_at_local"
                                            type="datetime-local"
                                            required
                                            className="min-h-11"
                                        />
                                    )}
                                </FormField>
                                <FormField
                                    id="block-end"
                                    label="Hasta (no incluido)"
                                    error={errors.ends_at_local}
                                >
                                    {(control) => (
                                        <Input
                                            {...control}
                                            name="ends_at_local"
                                            type="datetime-local"
                                            required
                                            className="min-h-11"
                                        />
                                    )}
                                </FormField>
                                <FormField
                                    id="block-reason"
                                    label="Motivo (opcional)"
                                    error={errors.reason}
                                    className="sm:col-span-2"
                                >
                                    {(control) => (
                                        <Input
                                            {...control}
                                            name="reason"
                                            maxLength={255}
                                            autoComplete="off"
                                            className="min-h-11"
                                        />
                                    )}
                                </FormField>
                                <div className="sm:col-span-2">
                                    <Button type="submit">
                                        Registrar bloqueo
                                    </Button>
                                </div>
                            </fieldset>
                        )}
                    </Form>
                )}

                {blocks.length === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        No hay bloqueos registrados.
                    </p>
                ) : (
                    <ul className="grid gap-2">
                        {blocks.map((block) => (
                            <li
                                key={block.id}
                                className="flex flex-wrap items-start justify-between gap-3 rounded-lg border border-border px-3 py-2 text-sm"
                            >
                                <div className="grid min-w-0 gap-1">
                                    <span className="flex flex-wrap items-center gap-2 font-medium">
                                        {block.kind_label}
                                        <span className="font-normal text-muted-foreground">
                                            · {block.target.label}
                                        </span>
                                        {block.cancelled_at ? (
                                            <Badge variant="outline">
                                                Cancelado
                                            </Badge>
                                        ) : block.is_current ? (
                                            <Badge variant="secondary">
                                                Vigente
                                            </Badge>
                                        ) : (
                                            <Badge variant="outline">
                                                Terminado
                                            </Badge>
                                        )}
                                    </span>
                                    <span className="text-xs text-muted-foreground">
                                        {format.dateTime(block.starts_at)} →{' '}
                                        {format.dateTime(block.ends_at)}
                                        {block.reason && ` · ${block.reason}`}
                                    </span>
                                </div>
                                {canUpdate && block.is_current && (
                                    <ConfirmDialog
                                        trigger={
                                            <Button variant="ghost" size="sm">
                                                Cancelar
                                            </Button>
                                        }
                                        title="¿Cancelar el bloqueo?"
                                        description="El periodo volverá a estar disponible. El bloqueo se conserva en el historial."
                                        confirmLabel="Cancelar bloqueo"
                                        cancelLabel="Mantener bloqueo"
                                        destructive
                                        processing={busy}
                                        onConfirm={(close) =>
                                            cancelBlock(block, close)
                                        }
                                    />
                                )}
                            </li>
                        ))}
                    </ul>
                )}
            </CardContent>
        </Card>
    );
}
