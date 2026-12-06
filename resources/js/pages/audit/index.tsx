import { Head, Link } from '@inertiajs/react';
import { ScrollText } from 'lucide-react';
import EmptyState from '@/components/shared/empty-state';
import PageContainer from '@/components/shared/page-container';
import PageHeader from '@/components/shared/page-header';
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
import { index } from '@/routes/audit';
import type {
    AuditActorOption,
    AuditEventOption,
    AuditFilters,
    AuditLogEntry,
    CursorPaginated,
} from '@/types';

/**
 * Minimal page created by the backend (module 04). The views agent adds the
 * filters (from, to, actor_id, event as query parameters of `audit.index`)
 * and the detail of old/new values (ADR 0008).
 */
type Props = {
    entries: CursorPaginated<AuditLogEntry>;
    filters: AuditFilters;
    eventOptions: AuditEventOption[];
    actorOptions: AuditActorOption[];
};

export default function AuditIndex({ entries }: Props) {
    const format = useRegionalFormat();

    return (
        <>
            <Head title="Auditoría" />

            <PageContainer>
                <PageHeader
                    title="Auditoría"
                    description="Registro de los cambios administrativos. Es de solo lectura: nadie puede modificarlo ni borrarlo."
                />

                {entries.data.length === 0 ? (
                    <EmptyState
                        icon={ScrollText}
                        title="Sin registros"
                        description="Aún no hay cambios registrados con estos filtros."
                    />
                ) : (
                    <Card className="gap-0 py-0 shadow-card">
                        <Table>
                            <TableHeader>
                                <TableRow className="hover:bg-transparent">
                                    <TableHead>Fecha</TableHead>
                                    <TableHead>Evento</TableHead>
                                    <TableHead>Usuario</TableHead>
                                    <TableHead>Registro</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {entries.data.map((entry) => (
                                    <TableRow key={entry.id}>
                                        <TableCell>
                                            {format.dateTime(entry.occurred_at)}
                                        </TableCell>
                                        <TableCell>
                                            {entry.event_label}
                                        </TableCell>
                                        <TableCell>
                                            {entry.actor?.name ?? 'Consola'}
                                        </TableCell>
                                        <TableCell>
                                            {entry.subject?.label ?? '—'}
                                        </TableCell>
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                    </Card>
                )}

                <div className="flex justify-end gap-2">
                    {entries.prev_page_url && (
                        <Button variant="outline" asChild>
                            <Link href={entries.prev_page_url} preserveScroll>
                                Más recientes
                            </Link>
                        </Button>
                    )}
                    {entries.next_page_url && (
                        <Button variant="outline" asChild>
                            <Link href={entries.next_page_url} preserveScroll>
                                Anteriores
                            </Link>
                        </Button>
                    )}
                </div>
            </PageContainer>
        </>
    );
}

AuditIndex.layout = {
    breadcrumbs: [{ title: 'Auditoría', href: index() }],
};
