import { Head, setLayoutProps } from '@inertiajs/react';
import PageContainer from '@/components/shared/page-container';
import PageHeader from '@/components/shared/page-header';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { index, show } from '@/routes/roles';
import type { PermissionCatalogItem, RoleDetail, RoleHolder } from '@/types';

/**
 * Minimal page created by the backend (module 04): it shows the props in
 * read-only form. The views agent builds the editor (name, description and
 * permission checkboxes grouped by module, disabled when not `grantable`),
 * using `roles.store` / `roles.update` (SaveRoleRequest: name, description,
 * permissions[]) and `roles.destroy` with ConfirmDialog (ADR 0008).
 */
type Props = {
    role: RoleDetail | null;
    permissionCatalog: PermissionCatalogItem[];
    holders: RoleHolder[];
    canUpdate: boolean;
    canDelete: boolean;
};

export default function RoleForm({ role, permissionCatalog, holders }: Props) {
    const title = role?.name ?? 'Nuevo rol';

    setLayoutProps({
        breadcrumbs: [
            { title: 'Roles y permisos', href: index() },
            { title, href: role ? show(role.id) : index() },
        ],
    });

    const granted = permissionCatalog.filter((permission) =>
        role?.permissions.includes(permission.value),
    );

    return (
        <>
            <Head title={title} />

            <PageContainer>
                <PageHeader
                    title={title}
                    description={role?.description ?? undefined}
                />

                <Card className="shadow-card">
                    <CardHeader>
                        <CardTitle>Permisos</CardTitle>
                    </CardHeader>
                    <CardContent>
                        {granted.length === 0 ? (
                            <p className="text-sm text-muted-foreground">
                                Este rol no tiene permisos todavía.
                            </p>
                        ) : (
                            <ul className="grid gap-2 text-sm">
                                {granted.map((permission) => (
                                    <li key={permission.value}>
                                        <span className="font-medium">
                                            {permission.module}:
                                        </span>{' '}
                                        {permission.label}
                                        {permission.branchScopable && (
                                            <Badge
                                                variant="outline"
                                                className="ml-2"
                                            >
                                                Por sucursal
                                            </Badge>
                                        )}
                                    </li>
                                ))}
                            </ul>
                        )}
                    </CardContent>
                </Card>

                <Card className="shadow-card">
                    <CardHeader>
                        <CardTitle>Cuentas con este rol</CardTitle>
                    </CardHeader>
                    <CardContent>
                        {holders.length === 0 ? (
                            <p className="text-sm text-muted-foreground">
                                Ninguna cuenta tiene este rol.
                            </p>
                        ) : (
                            <ul className="grid gap-2 text-sm">
                                {holders.map((holder) => (
                                    <li key={holder.assignment_id}>
                                        {holder.user.name} —{' '}
                                        {holder.branch?.name ?? 'Global'}
                                    </li>
                                ))}
                            </ul>
                        )}
                    </CardContent>
                </Card>
            </PageContainer>
        </>
    );
}
