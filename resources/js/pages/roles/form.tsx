import {
    Form,
    Head,
    Link,
    router,
    setLayoutProps,
    usePage,
} from '@inertiajs/react';
import { Info, Lock, ShieldCheck, Trash2, Users } from 'lucide-react';
import { useState } from 'react';
import ConfirmDialog from '@/components/shared/confirm-dialog';
import FormField from '@/components/shared/form-field';
import InputError from '@/components/input-error';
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
import { Spinner } from '@/components/ui/spinner';
import { destroy, index, show, store, update } from '@/routes/roles';
import { show as showUser } from '@/routes/users';
import type { PermissionCatalogItem, RoleDetail, RoleHolder } from '@/types';

type Props = {
    role: RoleDetail | null;
    permissionCatalog: PermissionCatalogItem[];
    holders: RoleHolder[];
    canUpdate: boolean;
    canDelete: boolean;
};

/** Groups the catalog by module, keeping the catalog order. */
function groupByModule(catalog: PermissionCatalogItem[]) {
    const groups = new Map<string, PermissionCatalogItem[]>();

    for (const permission of catalog) {
        groups.set(permission.module, [
            ...(groups.get(permission.module) ?? []),
            permission,
        ]);
    }

    return [...groups.entries()];
}

export default function RoleForm({
    role,
    permissionCatalog,
    holders,
    canUpdate,
    canDelete,
}: Props) {
    const { auth } = usePage().props;
    const [deleting, setDeleting] = useState(false);
    const title = role?.name ?? 'Nuevo rol';
    const editsTexts = !role?.is_system;

    setLayoutProps({
        breadcrumbs: [
            { title: 'Roles y permisos', href: index() },
            { title, href: role ? show(role.id) : index() },
        ],
    });

    const deleteRole = (close: () => void) => {
        if (!role) {
            return;
        }

        router.delete(destroy.url(role.id), {
            onStart: () => setDeleting(true),
            onFinish: () => {
                setDeleting(false);
                close();
            },
        });
    };

    return (
        <>
            <Head title={title} />

            <PageContainer className="max-w-4xl">
                <PageHeader
                    title={title}
                    description={
                        role ? (
                            <span className="flex flex-wrap items-center gap-2">
                                {role.description && (
                                    <span>{role.description}</span>
                                )}
                                <Badge variant="outline">
                                    {role.is_system
                                        ? 'Predeterminado'
                                        : 'Personalizado'}
                                </Badge>
                            </span>
                        ) : (
                            'Elige un nombre y los permisos que concede.'
                        )
                    }
                    actions={
                        role &&
                        canDelete && (
                            <ConfirmDialog
                                trigger={
                                    <Button variant="outline">
                                        <Trash2 aria-hidden="true" />
                                        Eliminar
                                    </Button>
                                }
                                title={`¿Eliminar el rol ${role.name}?`}
                                description="El rol no está asignado a ninguna cuenta. Esta acción no se puede deshacer."
                                confirmLabel="Eliminar"
                                destructive
                                processing={deleting}
                                onConfirm={deleteRole}
                            />
                        )
                    }
                />

                {role?.is_owner && (
                    <Alert role="status">
                        <Lock aria-hidden="true" />
                        <AlertTitle>Rol protegido</AlertTitle>
                        <AlertDescription>
                            El rol Propietario tiene todos los permisos
                            administrativos y no se puede modificar ni eliminar.
                        </AlertDescription>
                    </Alert>
                )}

                {role && !role.is_owner && !canUpdate && (
                    <Alert role="status">
                        <Lock aria-hidden="true" />
                        <AlertTitle>Solo lectura</AlertTitle>
                        <AlertDescription>
                            No puedes modificar este rol: no tienes permiso para
                            gestionar roles o concede permisos que tú no tienes.
                        </AlertDescription>
                    </Alert>
                )}

                {role?.is_system && canUpdate && (
                    <Alert role="status">
                        <Info aria-hidden="true" />
                        <AlertTitle>Rol predeterminado</AlertTitle>
                        <AlertDescription>
                            Su nombre y su descripción son fijos; puedes cambiar
                            sus permisos.
                        </AlertDescription>
                    </Alert>
                )}

                <Form
                    key={JSON.stringify(role)}
                    {...(role ? update.form(role.id) : store.form())}
                    options={{ preserveScroll: true }}
                    className="grid gap-6"
                >
                    {({ processing, errors }) => (
                        <fieldset
                            disabled={processing || !canUpdate}
                            className="grid gap-6"
                        >
                            <legend className="sr-only">Datos del rol</legend>

                            <Card className="shadow-card">
                                <CardHeader>
                                    <CardTitle className="flex items-center gap-2 font-display text-lg">
                                        <ShieldCheck
                                            className="size-5 text-brand-secondary-strong"
                                            aria-hidden="true"
                                        />
                                        Datos del rol
                                    </CardTitle>
                                </CardHeader>
                                <CardContent className="grid gap-6 md:grid-cols-2">
                                    <FormField
                                        id="name"
                                        label="Nombre"
                                        error={errors.name}
                                    >
                                        {(control) => (
                                            <Input
                                                {...control}
                                                name="name"
                                                defaultValue={role?.name}
                                                required={editsTexts}
                                                readOnly={!editsTexts}
                                                maxLength={80}
                                                autoComplete="off"
                                            />
                                        )}
                                    </FormField>
                                    <FormField
                                        id="description"
                                        label="Descripción"
                                        hint="Opcional. Para qué sirve el rol."
                                        error={errors.description}
                                    >
                                        {(control) => (
                                            <Input
                                                {...control}
                                                name="description"
                                                defaultValue={
                                                    role?.description ?? ''
                                                }
                                                readOnly={!editsTexts}
                                                maxLength={255}
                                                autoComplete="off"
                                            />
                                        )}
                                    </FormField>
                                </CardContent>
                            </Card>

                            <Card className="shadow-card">
                                <CardHeader>
                                    <CardTitle className="font-display text-lg">
                                        Permisos
                                    </CardTitle>
                                    <CardDescription>
                                        Solo puedes conceder permisos que tienes
                                        en todas las sucursales. Los marcados
                                        «Por sucursal» también sirven cuando el
                                        rol se asigna para una sola sucursal.
                                    </CardDescription>
                                </CardHeader>
                                <CardContent className="grid gap-6">
                                    {/* No box checked: no "permissions" key, and SaveRoleRequest treats it as an empty list. */}
                                    {groupByModule(permissionCatalog).map(
                                        ([module, permissions]) => (
                                            <fieldset
                                                key={module}
                                                className="grid gap-3"
                                            >
                                                <legend className="mb-2 text-sm font-semibold">
                                                    {module}
                                                </legend>
                                                {permissions.map(
                                                    (permission) => {
                                                        const checked =
                                                            role?.permissions.includes(
                                                                permission.value,
                                                            ) ?? false;
                                                        const id = `permission-${permission.value}`;

                                                        return (
                                                            <div
                                                                key={
                                                                    permission.value
                                                                }
                                                                className="flex items-start gap-3 rounded-lg border border-border p-3"
                                                            >
                                                                <Checkbox
                                                                    id={id}
                                                                    name="permissions[]"
                                                                    value={
                                                                        permission.value
                                                                    }
                                                                    defaultChecked={
                                                                        checked
                                                                    }
                                                                    disabled={
                                                                        !permission.grantable &&
                                                                        !checked
                                                                    }
                                                                    aria-describedby={`${id}-hint`}
                                                                />
                                                                <div className="grid gap-1">
                                                                    <Label
                                                                        htmlFor={
                                                                            id
                                                                        }
                                                                        className="flex flex-wrap items-center gap-2"
                                                                    >
                                                                        {
                                                                            permission.label
                                                                        }
                                                                        {permission.branchScopable && (
                                                                            <Badge variant="outline">
                                                                                Por
                                                                                sucursal
                                                                            </Badge>
                                                                        )}
                                                                    </Label>
                                                                    <p
                                                                        id={`${id}-hint`}
                                                                        className="text-xs text-muted-foreground"
                                                                    >
                                                                        {
                                                                            permission.description
                                                                        }
                                                                        {!permission.grantable &&
                                                                            ' No puedes concederlo: no lo tienes.'}
                                                                    </p>
                                                                </div>
                                                            </div>
                                                        );
                                                    },
                                                )}
                                            </fieldset>
                                        ),
                                    )}
                                    <InputError
                                        message={
                                            errors.permissions ??
                                            errors['permissions.0']
                                        }
                                    />
                                </CardContent>
                            </Card>

                            {canUpdate && (
                                <div className="flex justify-end">
                                    <Button type="submit" size="lg">
                                        {processing && <Spinner />}
                                        {role ? 'Guardar cambios' : 'Crear rol'}
                                    </Button>
                                </div>
                            )}
                        </fieldset>
                    )}
                </Form>

                {role && (
                    <Card className="shadow-card">
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2 font-display text-lg">
                                <Users
                                    className="size-5 text-brand-secondary-strong"
                                    aria-hidden="true"
                                />
                                Cuentas con este rol
                            </CardTitle>
                            <CardDescription>
                                Los roles se asignan y revocan desde la ficha de
                                cada cuenta, en Usuarios.
                            </CardDescription>
                        </CardHeader>
                        <CardContent>
                            {holders.length === 0 ? (
                                <p className="text-sm text-muted-foreground">
                                    Ninguna cuenta tiene este rol.
                                </p>
                            ) : (
                                <ul className="grid gap-2 text-sm">
                                    {holders.map((holder) => (
                                        <li
                                            key={holder.assignment_id}
                                            className="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-border px-3 py-2"
                                        >
                                            <span className="grid">
                                                {auth.can.manageUsers ? (
                                                    <Link
                                                        href={showUser(
                                                            holder.user.id,
                                                        )}
                                                        className="font-medium hover:underline"
                                                    >
                                                        {holder.user.name}
                                                    </Link>
                                                ) : (
                                                    <span className="font-medium">
                                                        {holder.user.name}
                                                    </span>
                                                )}
                                                <span className="text-xs text-muted-foreground">
                                                    {holder.user.email}
                                                    {!holder.user.is_active &&
                                                        ' · cuenta inactiva'}
                                                </span>
                                            </span>
                                            <Badge variant="outline">
                                                {holder.branch
                                                    ? `Sucursal: ${holder.branch.name}`
                                                    : 'Global'}
                                            </Badge>
                                        </li>
                                    ))}
                                </ul>
                            )}
                        </CardContent>
                    </Card>
                )}
            </PageContainer>
        </>
    );
}
