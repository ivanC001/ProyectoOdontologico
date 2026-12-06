import { Head, Link } from '@inertiajs/react';
import { Plus, ShieldCheck } from 'lucide-react';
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
import { create, index, show } from '@/routes/roles';
import type { RoleListItem } from '@/types';

/**
 * Minimal page created by the backend (module 04) with the final props and
 * routes. The visual design is done by the views agent (ADR 0008).
 */
type Props = {
    roles: RoleListItem[];
    canCreate: boolean;
};

export default function RolesIndex({ roles, canCreate }: Props) {
    const newRoleButton = canCreate && (
        <Button asChild>
            <Link href={create()}>
                <Plus aria-hidden="true" />
                Nuevo rol
            </Link>
        </Button>
    );

    return (
        <>
            <Head title="Roles y permisos" />

            <PageContainer>
                <PageHeader
                    title="Roles y permisos"
                    description="Cada rol agrupa permisos. Se asigna a una cuenta de forma global o para una sucursal."
                    actions={newRoleButton}
                />

                {roles.length === 0 ? (
                    <EmptyState
                        icon={ShieldCheck}
                        title="No hay roles"
                        description="Los roles predeterminados se crean al instalar el sistema."
                        action={newRoleButton}
                    />
                ) : (
                    <Card className="gap-0 py-0 shadow-card">
                        <Table>
                            <TableHeader>
                                <TableRow className="hover:bg-transparent">
                                    <TableHead>Rol</TableHead>
                                    <TableHead>Tipo</TableHead>
                                    <TableHead>Permisos</TableHead>
                                    <TableHead>Usuarios</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {roles.map((role) => (
                                    <TableRow key={role.id}>
                                        <TableCell>
                                            <Link
                                                href={show(role.id)}
                                                className="font-medium hover:underline"
                                            >
                                                {role.name}
                                            </Link>
                                            {role.description && (
                                                <div className="text-xs text-muted-foreground">
                                                    {role.description}
                                                </div>
                                            )}
                                        </TableCell>
                                        <TableCell>
                                            <Badge variant="outline">
                                                {role.is_system
                                                    ? 'Predeterminado'
                                                    : 'Personalizado'}
                                            </Badge>
                                        </TableCell>
                                        <TableCell>
                                            {role.permissions_count === 0
                                                ? 'Sin permisos todavía'
                                                : role.permissions_count}
                                        </TableCell>
                                        <TableCell>
                                            {role.users_count}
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

RolesIndex.layout = {
    breadcrumbs: [{ title: 'Roles y permisos', href: index() }],
};
