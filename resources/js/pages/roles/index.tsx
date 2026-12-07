import { Head, Link } from '@inertiajs/react';
import { ChevronRight, Lock, Plus, ShieldCheck } from 'lucide-react';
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

type Props = {
    roles: RoleListItem[];
    canCreate: boolean;
};

function permissionsLabel(role: RoleListItem): string {
    if (role.permissions_count === 0) {
        return 'Sin permisos todavía';
    }

    return role.permissions_count === 1
        ? '1 permiso'
        : `${role.permissions_count} permisos`;
}

function usersLabel(role: RoleListItem): string {
    return role.users_count === 1 ? '1 cuenta' : `${role.users_count} cuentas`;
}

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
                    description="Cada rol agrupa permisos. Se asigna desde la ficha de cada cuenta, para todas las sucursales o para una sola."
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
                    // Columns adapt to the card width (container queries).
                    <Card className="@container gap-0 py-0 shadow-card">
                        <Table>
                            <TableHeader>
                                <TableRow className="hover:bg-transparent">
                                    <TableHead className="pl-6">Rol</TableHead>
                                    <TableHead className="hidden @xl:table-cell">
                                        Tipo
                                    </TableHead>
                                    <TableHead className="hidden @2xl:table-cell">
                                        Permisos
                                    </TableHead>
                                    <TableHead>Cuentas</TableHead>
                                    <TableHead className="w-10">
                                        <span className="sr-only">Abrir</span>
                                    </TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {roles.map((role) => (
                                    <TableRow
                                        key={role.id}
                                        className="relative"
                                    >
                                        <TableCell className="pl-6 whitespace-normal">
                                            <Link
                                                href={show(role.id)}
                                                className="flex items-center gap-2 font-medium after:absolute after:inset-0 hover:underline"
                                            >
                                                {role.name}
                                                {role.is_owner && (
                                                    <Lock
                                                        className="size-3.5 text-muted-foreground"
                                                        aria-label="Protegido"
                                                    />
                                                )}
                                            </Link>
                                            {role.description && (
                                                <div className="text-xs text-muted-foreground">
                                                    {role.description}
                                                </div>
                                            )}
                                            <div className="mt-1 text-xs text-muted-foreground @2xl:hidden">
                                                {permissionsLabel(role)}
                                                <span className="@xl:hidden">
                                                    {' · '}
                                                    {role.is_system
                                                        ? 'Predeterminado'
                                                        : 'Personalizado'}
                                                </span>
                                            </div>
                                        </TableCell>
                                        <TableCell className="hidden @xl:table-cell">
                                            <Badge variant="outline">
                                                {role.is_system
                                                    ? 'Predeterminado'
                                                    : 'Personalizado'}
                                            </Badge>
                                        </TableCell>
                                        <TableCell className="hidden @2xl:table-cell">
                                            {permissionsLabel(role)}
                                        </TableCell>
                                        <TableCell>
                                            {usersLabel(role)}
                                        </TableCell>
                                        <TableCell>
                                            <ChevronRight
                                                className="size-4 text-muted-foreground"
                                                aria-hidden="true"
                                            />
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
