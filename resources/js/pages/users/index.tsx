import { Head, Link } from '@inertiajs/react';
import { ChevronRight, UserPlus, Users } from 'lucide-react';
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
import { useRegionalFormat } from '@/hooks/use-regional-format';
import { create, index, show } from '@/routes/users';
import type { ManagedUserListItem } from '@/types';

function branchAccessLabel(user: ManagedUserListItem): string {
    if (user.all_branches) {
        return 'Todas las sucursales';
    }

    if (user.branches_count === 0) {
        return 'Sin sucursales';
    }

    return user.branches_count === 1
        ? '1 sucursal'
        : `${user.branches_count} sucursales`;
}

export default function UsersIndex({
    users,
}: {
    users: ManagedUserListItem[];
}) {
    const format = useRegionalFormat();

    const newUserButton = (
        <Button asChild>
            <Link href={create()}>
                <UserPlus aria-hidden="true" />
                Nuevo usuario
            </Link>
        </Button>
    );

    return (
        <>
            <Head title="Usuarios" />

            <PageContainer>
                <PageHeader
                    title="Usuarios"
                    description="Cuentas del personal y su acceso a sucursales. Las cuentas se desactivan, nunca se eliminan."
                    actions={newUserButton}
                />

                {users.length === 0 ? (
                    <EmptyState
                        icon={Users}
                        title="Aún no hay usuarios"
                        action={newUserButton}
                    />
                ) : (
                    <Card className="gap-0 py-0 shadow-card">
                        <Table>
                            <TableHeader>
                                <TableRow className="hover:bg-transparent">
                                    <TableHead className="px-4">
                                        Usuario
                                    </TableHead>
                                    <TableHead>Estado</TableHead>
                                    <TableHead>Cuenta</TableHead>
                                    <TableHead>Doble factor</TableHead>
                                    <TableHead>Acceso</TableHead>
                                    <TableHead>Último acceso</TableHead>
                                    <TableHead className="w-10">
                                        <span className="sr-only">Abrir</span>
                                    </TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {users.map((user) => (
                                    <TableRow
                                        key={user.id}
                                        className={
                                            user.is_active
                                                ? ''
                                                : 'text-muted-foreground'
                                        }
                                    >
                                        <TableCell className="px-4">
                                            <Link
                                                href={show(user.id)}
                                                className="font-medium hover:underline"
                                            >
                                                {user.name}
                                            </Link>
                                            <div className="text-xs text-muted-foreground">
                                                {user.email}
                                            </div>
                                        </TableCell>
                                        <TableCell>
                                            {user.is_active ? (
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
                                            {user.pending_invitation
                                                ? 'Invitación pendiente'
                                                : user.email_verified
                                                  ? 'Verificada'
                                                  : 'Correo por verificar'}
                                        </TableCell>
                                        <TableCell>
                                            {user.two_factor_enabled
                                                ? 'Activado'
                                                : 'No activado'}
                                        </TableCell>
                                        <TableCell>
                                            {branchAccessLabel(user)}
                                        </TableCell>
                                        <TableCell>
                                            {user.last_login_at
                                                ? format.dateTime(
                                                      user.last_login_at,
                                                  )
                                                : 'Nunca'}
                                        </TableCell>
                                        <TableCell>
                                            <Link
                                                href={show(user.id)}
                                                aria-label={`Abrir ${user.name}`}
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

UsersIndex.layout = {
    breadcrumbs: [{ title: 'Usuarios', href: index() }],
};
