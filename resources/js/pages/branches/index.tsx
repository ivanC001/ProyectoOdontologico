import { Head, Link } from '@inertiajs/react';
import { ChevronRight, MapPinned, Plus } from 'lucide-react';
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
import { create, index, show } from '@/routes/branches';
import type { BranchListItem } from '@/types';

type Props = {
    branches: BranchListItem[];
    canCreate: boolean;
};

export default function BranchesIndex({ branches, canCreate }: Props) {
    const newBranchButton = canCreate && (
        <Button asChild>
            <Link href={create()}>
                <Plus aria-hidden="true" />
                Nueva sucursal
            </Link>
        </Button>
    );

    return (
        <>
            <Head title="Sucursales" />

            <PageContainer>
                <PageHeader
                    title="Sucursales"
                    description="Sede principal y sucursales de la clínica. Las sucursales se desactivan, nunca se eliminan."
                    actions={newBranchButton}
                />

                {branches.length === 0 ? (
                    <EmptyState
                        icon={MapPinned}
                        title="Aún no hay sucursales registradas"
                        description={
                            canCreate
                                ? 'La primera sucursal que registres será la sede principal.'
                                : 'Un administrador del sistema debe registrar la sede principal.'
                        }
                        action={newBranchButton}
                    />
                ) : (
                    <Card className="gap-0 py-0 shadow-card">
                        <Table>
                            <TableHeader>
                                <TableRow className="hover:bg-transparent">
                                    <TableHead className="px-4">
                                        Código
                                    </TableHead>
                                    <TableHead>Nombre</TableHead>
                                    <TableHead>Dirección</TableHead>
                                    <TableHead>Teléfono</TableHead>
                                    <TableHead>Horario</TableHead>
                                    <TableHead>Estado</TableHead>
                                    <TableHead className="w-10">
                                        <span className="sr-only">Abrir</span>
                                    </TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {branches.map((branch) => (
                                    <TableRow
                                        key={branch.id}
                                        className={
                                            branch.is_active
                                                ? ''
                                                : 'text-muted-foreground'
                                        }
                                    >
                                        <TableCell className="px-4 font-mono text-xs">
                                            {branch.code}
                                        </TableCell>
                                        <TableCell>
                                            <div className="flex items-center gap-2">
                                                <Link
                                                    href={show(branch.id)}
                                                    className="font-medium hover:underline"
                                                >
                                                    {branch.name}
                                                </Link>
                                                {branch.is_main && (
                                                    <Badge className="bg-brand-accent text-brand-accent-foreground">
                                                        Sede principal
                                                    </Badge>
                                                )}
                                            </div>
                                        </TableCell>
                                        <TableCell className="max-w-64 truncate">
                                            {branch.address}
                                        </TableCell>
                                        <TableCell>
                                            {branch.phone ?? '—'}
                                        </TableCell>
                                        <TableCell>
                                            {branch.uses_clinic_schedule
                                                ? 'General de la clínica'
                                                : 'Propio'}
                                        </TableCell>
                                        <TableCell>
                                            {branch.is_active ? (
                                                <Badge variant="secondary">
                                                    Activa
                                                </Badge>
                                            ) : (
                                                <Badge variant="outline">
                                                    Inactiva
                                                </Badge>
                                            )}
                                        </TableCell>
                                        <TableCell>
                                            <Link
                                                href={show(branch.id)}
                                                aria-label={`Abrir ${branch.name}`}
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

BranchesIndex.layout = {
    breadcrumbs: [{ title: 'Sucursales', href: index() }],
};
