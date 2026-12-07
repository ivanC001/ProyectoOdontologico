import { Form, Head, Link } from '@inertiajs/react';
import { ScrollText } from 'lucide-react';
import { useState } from 'react';
import EmptyState from '@/components/shared/empty-state';
import FormField from '@/components/shared/form-field';
import PageContainer from '@/components/shared/page-container';
import PageHeader from '@/components/shared/page-header';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { useRegionalFormat } from '@/hooks/use-regional-format';
import { index } from '@/routes/audit';
import type {
    AuditActorOption,
    AuditEventOption,
    AuditFilters,
    AuditLogEntry,
    CursorPaginated,
} from '@/types';

type Props = {
    entries: CursorPaginated<AuditLogEntry>;
    filters: AuditFilters;
    eventOptions: AuditEventOption[];
    actorOptions: AuditActorOption[];
};

const ALL = 'all';

const SUBJECT_LABELS: Record<string, string> = {
    user: 'Cuenta',
    branch: 'Sucursal',
    role: 'Rol',
    clinic: 'Clínica',
    employee: 'Personal',
    specialty: 'Especialidad',
    dental_room: 'Consultorio',
    dental_chair: 'Sillón',
    equipment: 'Equipo',
    patient: 'Paciente',
};

/** Readable value of an audited attribute. */
function formatValue(value: unknown): string {
    if (value === null || value === undefined || value === '') {
        return '—';
    }

    if (typeof value === 'boolean') {
        return value ? 'Sí' : 'No';
    }

    if (Array.isArray(value)) {
        if (value.length === 0) {
            return 'ninguno';
        }

        return value
            .map((item) =>
                typeof item === 'object' && item !== null
                    ? Object.values(item).join(' ')
                    : String(item),
            )
            .join(', ');
    }

    if (typeof value === 'string' || typeof value === 'number') {
        return String(value);
    }

    return JSON.stringify(value);
}

function ChangeDetail({ entry }: { entry: AuditLogEntry }) {
    const keys = [
        ...new Set([
            ...Object.keys(entry.old_values ?? {}),
            ...Object.keys(entry.new_values ?? {}),
        ]),
    ];

    return (
        <div className="grid gap-3 text-xs">
            {keys.length > 0 && (
                <dl className="grid gap-2">
                    {keys.map((key) => (
                        <div
                            key={key}
                            className="grid gap-1 rounded-md bg-muted px-3 py-2"
                        >
                            <dt className="font-medium">{key}</dt>
                            <dd className="break-words text-muted-foreground">
                                {entry.old_values && key in entry.old_values ? (
                                    <>
                                        {formatValue(entry.old_values[key])}
                                        {' → '}
                                    </>
                                ) : null}
                                <span className="text-foreground">
                                    {entry.new_values && key in entry.new_values
                                        ? formatValue(entry.new_values[key])
                                        : '(eliminado)'}
                                </span>
                            </dd>
                        </div>
                    ))}
                </dl>
            )}
            <p className="break-all text-muted-foreground">
                IP: {entry.ip ?? '—'} · Solicitud: {entry.request_id ?? '—'}
                {entry.user_agent && ` · ${entry.user_agent}`}
            </p>
        </div>
    );
}

export default function AuditIndex({
    entries,
    filters,
    eventOptions,
    actorOptions,
}: Props) {
    const format = useRegionalFormat();
    const [actor, setActor] = useState(
        filters.actor_id ? String(filters.actor_id) : ALL,
    );
    const [event, setEvent] = useState(filters.event ?? ALL);
    const filtered =
        filters.from !== null ||
        filters.to !== null ||
        filters.actor_id !== null ||
        filters.event !== null;

    return (
        <>
            <Head title="Auditoría" />

            <PageContainer>
                <PageHeader
                    title="Auditoría"
                    description="Registro de los cambios administrativos. Es de solo lectura: nadie puede modificarlo ni borrarlo."
                />

                <Card className="shadow-card">
                    <CardContent>
                        <Form
                            {...index.form()}
                            options={{ preserveScroll: true }}
                            className="grid gap-4 sm:grid-cols-2 lg:grid-cols-[1fr_1fr_1.4fr_1.4fr_auto] lg:items-end"
                        >
                            {({ processing, errors }) => (
                                <>
                                    <FormField
                                        id="from"
                                        label="Desde"
                                        error={errors.from}
                                    >
                                        {(control) => (
                                            <Input
                                                {...control}
                                                type="date"
                                                name="from"
                                                defaultValue={
                                                    filters.from ?? ''
                                                }
                                            />
                                        )}
                                    </FormField>
                                    <FormField
                                        id="to"
                                        label="Hasta"
                                        error={errors.to}
                                    >
                                        {(control) => (
                                            <Input
                                                {...control}
                                                type="date"
                                                name="to"
                                                defaultValue={filters.to ?? ''}
                                            />
                                        )}
                                    </FormField>
                                    <FormField
                                        id="actor"
                                        label="Usuario"
                                        error={errors.actor_id}
                                    >
                                        {(control) => (
                                            <>
                                                <input
                                                    type="hidden"
                                                    name="actor_id"
                                                    value={
                                                        actor === ALL
                                                            ? ''
                                                            : actor
                                                    }
                                                />
                                                <Select
                                                    value={actor}
                                                    onValueChange={setActor}
                                                >
                                                    <SelectTrigger
                                                        id={control.id}
                                                        aria-invalid={
                                                            control[
                                                                'aria-invalid'
                                                            ]
                                                        }
                                                        className="w-full"
                                                    >
                                                        <SelectValue />
                                                    </SelectTrigger>
                                                    <SelectContent>
                                                        <SelectItem value={ALL}>
                                                            Todos
                                                        </SelectItem>
                                                        {actorOptions.map(
                                                            (option) => (
                                                                <SelectItem
                                                                    key={
                                                                        option.id
                                                                    }
                                                                    value={String(
                                                                        option.id,
                                                                    )}
                                                                >
                                                                    {
                                                                        option.name
                                                                    }
                                                                </SelectItem>
                                                            ),
                                                        )}
                                                    </SelectContent>
                                                </Select>
                                            </>
                                        )}
                                    </FormField>
                                    <FormField
                                        id="event"
                                        label="Evento"
                                        error={errors.event}
                                    >
                                        {(control) => (
                                            <>
                                                <input
                                                    type="hidden"
                                                    name="event"
                                                    value={
                                                        event === ALL
                                                            ? ''
                                                            : event
                                                    }
                                                />
                                                <Select
                                                    value={event}
                                                    onValueChange={setEvent}
                                                >
                                                    <SelectTrigger
                                                        id={control.id}
                                                        aria-invalid={
                                                            control[
                                                                'aria-invalid'
                                                            ]
                                                        }
                                                        className="w-full"
                                                    >
                                                        <SelectValue />
                                                    </SelectTrigger>
                                                    <SelectContent>
                                                        <SelectItem value={ALL}>
                                                            Todos
                                                        </SelectItem>
                                                        {eventOptions.map(
                                                            (option) => (
                                                                <SelectItem
                                                                    key={
                                                                        option.value
                                                                    }
                                                                    value={
                                                                        option.value
                                                                    }
                                                                >
                                                                    {
                                                                        option.label
                                                                    }
                                                                </SelectItem>
                                                            ),
                                                        )}
                                                    </SelectContent>
                                                </Select>
                                            </>
                                        )}
                                    </FormField>
                                    <div className="flex gap-2 sm:col-span-2 lg:col-span-1">
                                        <Button
                                            type="submit"
                                            disabled={processing}
                                        >
                                            Filtrar
                                        </Button>
                                        {filtered && (
                                            <Button variant="ghost" asChild>
                                                <Link href={index()}>
                                                    Limpiar
                                                </Link>
                                            </Button>
                                        )}
                                    </div>
                                </>
                            )}
                        </Form>
                    </CardContent>
                </Card>

                {entries.data.length === 0 ? (
                    <EmptyState
                        icon={ScrollText}
                        title="Sin registros"
                        description={
                            filtered
                                ? 'No hay cambios registrados con estos filtros.'
                                : 'Aún no hay cambios registrados.'
                        }
                    />
                ) : (
                    <Card className="@container gap-0 py-0 shadow-card">
                        <Table>
                            <TableHeader>
                                <TableRow className="hover:bg-transparent">
                                    <TableHead className="pl-6">
                                        Cambio
                                    </TableHead>
                                    <TableHead className="hidden @2xl:table-cell">
                                        Usuario
                                    </TableHead>
                                    <TableHead className="hidden @3xl:table-cell">
                                        Sucursal
                                    </TableHead>
                                    <TableHead className="hidden @xl:table-cell">
                                        Fecha
                                    </TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {entries.data.map((entry) => (
                                    <TableRow
                                        key={entry.id}
                                        className="align-top"
                                    >
                                        <TableCell className="pl-6 whitespace-normal">
                                            <details className="group">
                                                <summary className="cursor-pointer list-none rounded-sm focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none">
                                                    <span className="font-medium">
                                                        {entry.event_label}
                                                    </span>
                                                    {entry.subject && (
                                                        <span className="text-muted-foreground">
                                                            {' · '}
                                                            {SUBJECT_LABELS[
                                                                entry.subject
                                                                    .type
                                                            ] ??
                                                                entry.subject
                                                                    .type}
                                                            {': '}
                                                            {entry.subject
                                                                .label ??
                                                                `#${entry.subject.id} (ya no existe)`}
                                                        </span>
                                                    )}
                                                    <span className="block text-xs text-muted-foreground @xl:hidden">
                                                        {format.dateTime(
                                                            entry.occurred_at,
                                                        )}
                                                    </span>
                                                    <span className="block text-xs text-muted-foreground @2xl:hidden">
                                                        {entry.actor?.name ??
                                                            'Consola del servidor'}
                                                    </span>
                                                    <span className="mt-1 block text-xs text-brand-secondary-strong group-open:hidden">
                                                        Ver detalle
                                                    </span>
                                                </summary>
                                                <div className="mt-3">
                                                    <ChangeDetail
                                                        entry={entry}
                                                    />
                                                </div>
                                            </details>
                                        </TableCell>
                                        <TableCell className="hidden whitespace-normal @2xl:table-cell">
                                            {entry.actor ? (
                                                <>
                                                    {entry.actor.name}
                                                    <div className="text-xs text-muted-foreground">
                                                        {entry.actor.email}
                                                    </div>
                                                </>
                                            ) : (
                                                'Consola del servidor'
                                            )}
                                        </TableCell>
                                        <TableCell className="hidden @3xl:table-cell">
                                            {entry.branch?.name ?? '—'}
                                        </TableCell>
                                        <TableCell className="hidden @xl:table-cell">
                                            {format.dateTime(entry.occurred_at)}
                                        </TableCell>
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                    </Card>
                )}

                {(entries.prev_page_url || entries.next_page_url) && (
                    <nav
                        aria-label="Paginación de la auditoría"
                        className="flex justify-end gap-2"
                    >
                        {entries.prev_page_url && (
                            <Button variant="outline" asChild>
                                <Link
                                    href={entries.prev_page_url}
                                    preserveScroll
                                >
                                    Más recientes
                                </Link>
                            </Button>
                        )}
                        {entries.next_page_url && (
                            <Button variant="outline" asChild>
                                <Link
                                    href={entries.next_page_url}
                                    preserveScroll
                                >
                                    Anteriores
                                </Link>
                            </Button>
                        )}
                    </nav>
                )}
            </PageContainer>
        </>
    );
}

AuditIndex.layout = {
    breadcrumbs: [{ title: 'Auditoría', href: index() }],
};
