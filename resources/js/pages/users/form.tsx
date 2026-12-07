import { Form, Head, Link, router, setLayoutProps } from '@inertiajs/react';
import {
    Info,
    Lock,
    MailPlus,
    MapPinned,
    Power,
    UserRound,
} from 'lucide-react';
import { useState } from 'react';
import ConfirmDialog from '@/components/shared/confirm-dialog';
import FormField from '@/components/shared/form-field';
import InputError from '@/components/input-error';
import PageContainer from '@/components/shared/page-container';
import PageHeader from '@/components/shared/page-header';
import RoleAssignmentsCard from '@/components/users/role-assignments-card';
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
import { useRegionalFormat } from '@/hooks/use-regional-format';
import { index as branchesIndex } from '@/routes/branches';
import { index, show, store, update } from '@/routes/users';
import { store as resendInvitation } from '@/routes/users/invitation';
import { update as updateStatus } from '@/routes/users/status';
import type {
    AssignableRole,
    AssignmentBranch,
    ManagedUserDetail,
    UserRoleAssignment,
} from '@/types';

type BranchChoice = {
    id: number;
    code: string;
    name: string;
    is_active: boolean;
};

type Props = {
    user: ManagedUserDetail | null;
    branches: BranchChoice[];
    /** False for read-only viewers and for accounts with more permissions. */
    canUpdate: boolean;
    canChangeStatus: boolean;
    canResendInvitation: boolean;
    roleAssignments: UserRoleAssignment[];
    assignableRoles: AssignableRole[];
    assignmentBranches: AssignmentBranch[];
    canAssign: boolean;
};

export default function UserForm({
    user,
    branches,
    canUpdate,
    canChangeStatus,
    canResendInvitation,
    roleAssignments,
    assignableRoles,
    assignmentBranches,
    canAssign,
}: Props) {
    const format = useRegionalFormat();
    const [allBranches, setAllBranches] = useState(user?.all_branches ?? false);
    const [busy, setBusy] = useState(false);

    setLayoutProps({
        breadcrumbs: [
            { title: 'Usuarios', href: index() },
            user
                ? { title: user.name, href: show(user.id) }
                : { title: 'Nuevo usuario', href: index() },
        ],
    });

    const changeStatus = (close: () => void) => {
        if (!user) {
            return;
        }

        router.patch(
            updateStatus.url(user.id),
            { is_active: !user.is_active },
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

    const sendInvitationAgain = (close: () => void) => {
        if (!user) {
            return;
        }

        router.post(
            resendInvitation.url(user.id),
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
        <>
            <Head title={user ? user.name : 'Nuevo usuario'} />

            <PageContainer className="max-w-4xl">
                <PageHeader
                    title={user ? user.name : 'Nuevo usuario'}
                    description={
                        user ? (
                            <span className="flex flex-wrap items-center gap-2">
                                <span>{user.email}</span>
                                {user.is_active ? (
                                    <Badge variant="secondary">Activo</Badge>
                                ) : (
                                    <Badge variant="outline">Inactivo</Badge>
                                )}
                                {user.pending_invitation && (
                                    <Badge className="bg-brand-accent text-brand-accent-foreground">
                                        Invitación pendiente
                                    </Badge>
                                )}
                            </span>
                        ) : (
                            'La persona recibirá un correo para crear su propia contraseña.'
                        )
                    }
                    actions={
                        user && (
                            <>
                                {canResendInvitation && (
                                    <ConfirmDialog
                                        trigger={
                                            <Button variant="outline">
                                                <MailPlus aria-hidden="true" />
                                                Reenviar invitación
                                            </Button>
                                        }
                                        title="¿Reenviar la invitación?"
                                        description={`Se enviará un nuevo enlace a ${user.email}. El enlace anterior dejará de funcionar.`}
                                        confirmLabel="Reenviar"
                                        processing={busy}
                                        onConfirm={sendInvitationAgain}
                                    />
                                )}
                                {canChangeStatus && (
                                    <ConfirmDialog
                                        trigger={
                                            <Button
                                                variant={
                                                    user.is_active
                                                        ? 'outline'
                                                        : 'default'
                                                }
                                                data-test="toggle-user-status"
                                            >
                                                <Power aria-hidden="true" />
                                                {user.is_active
                                                    ? 'Desactivar'
                                                    : 'Activar'}
                                            </Button>
                                        }
                                        title={
                                            user.is_active
                                                ? `¿Desactivar la cuenta de ${user.name}?`
                                                : `¿Activar la cuenta de ${user.name}?`
                                        }
                                        description={
                                            user.is_active
                                                ? 'No podrá iniciar sesión y sus sesiones abiertas se cerrarán. Sus datos se conservan y podrás activarla de nuevo.'
                                                : 'Podrá volver a iniciar sesión con su contraseña.'
                                        }
                                        confirmLabel={
                                            user.is_active
                                                ? 'Desactivar'
                                                : 'Activar'
                                        }
                                        destructive={user.is_active}
                                        processing={busy}
                                        onConfirm={changeStatus}
                                    />
                                )}
                            </>
                        )
                    }
                />

                {!user && (
                    <Alert role="status">
                        <Info aria-hidden="true" />
                        <AlertTitle>Alta por invitación</AlertTitle>
                        <AlertDescription>
                            Nunca se te pedirá ni se te mostrará la contraseña
                            de otra persona. El enlace de invitación vence en 48
                            horas y puedes reenviarlo.
                        </AlertDescription>
                    </Alert>
                )}

                {user?.is_self && (
                    <Alert role="status">
                        <Info aria-hidden="true" />
                        <AlertTitle>Esta es tu cuenta</AlertTitle>
                        <AlertDescription>
                            No puedes desactivarla ni cambiar tus propios roles.
                            Tu contraseña y el doble factor se gestionan en
                            Preferencias personales.
                        </AlertDescription>
                    </Alert>
                )}

                {user && !canUpdate && (
                    <Alert role="status">
                        <Lock aria-hidden="true" />
                        <AlertTitle>Solo lectura</AlertTitle>
                        <AlertDescription>
                            No puedes modificar esta cuenta: no tienes permiso
                            para editar cuentas o esta cuenta tiene permisos que
                            tú no tienes.
                        </AlertDescription>
                    </Alert>
                )}

                <Form
                    key={JSON.stringify(user)}
                    {...(user ? update.form(user.id) : store.form())}
                    options={{ preserveScroll: true }}
                    className="grid gap-6"
                >
                    {({ processing, errors }) => (
                        <fieldset
                            disabled={processing || !canUpdate}
                            className="grid gap-6"
                        >
                            <legend className="sr-only">
                                Datos del usuario
                            </legend>

                            <Card className="shadow-card">
                                <CardHeader>
                                    <CardTitle className="flex items-center gap-2 font-display text-lg">
                                        <UserRound
                                            className="size-5 text-brand-secondary-strong"
                                            aria-hidden="true"
                                        />
                                        Datos de la cuenta
                                    </CardTitle>
                                </CardHeader>
                                <CardContent className="grid gap-6 md:grid-cols-2">
                                    <FormField
                                        id="name"
                                        label="Nombre completo"
                                        error={errors.name}
                                    >
                                        {(control) => (
                                            <Input
                                                {...control}
                                                name="name"
                                                defaultValue={user?.name}
                                                required
                                                maxLength={255}
                                                autoComplete="off"
                                            />
                                        )}
                                    </FormField>
                                    <FormField
                                        id="email"
                                        label="Correo electrónico"
                                        hint={
                                            user
                                                ? 'Si lo cambias, la persona deberá confirmar el nuevo correo.'
                                                : 'Aquí llegará la invitación.'
                                        }
                                        error={errors.email}
                                    >
                                        {(control) => (
                                            <Input
                                                {...control}
                                                name="email"
                                                type="email"
                                                defaultValue={user?.email}
                                                required
                                                maxLength={255}
                                                autoComplete="off"
                                            />
                                        )}
                                    </FormField>
                                </CardContent>
                            </Card>

                            <Card className="shadow-card">
                                <CardHeader>
                                    <CardTitle className="flex items-center gap-2 font-display text-lg">
                                        <MapPinned
                                            className="size-5 text-brand-secondary-strong"
                                            aria-hidden="true"
                                        />
                                        Acceso a sucursales
                                    </CardTitle>
                                    <CardDescription>
                                        Define en qué sucursales puede trabajar
                                        esta persona.
                                    </CardDescription>
                                </CardHeader>
                                <CardContent className="grid gap-4">
                                    <input
                                        type="hidden"
                                        name="branch_access"
                                        value={allBranches ? 'all' : 'selected'}
                                    />
                                    <fieldset className="grid gap-3">
                                        <legend className="sr-only">
                                            Tipo de acceso
                                        </legend>
                                        {[
                                            {
                                                value: true,
                                                label: 'Todas las sucursales activas',
                                            },
                                            {
                                                value: false,
                                                label: 'Sucursales específicas',
                                            },
                                        ].map((option) => (
                                            <label
                                                key={String(option.value)}
                                                className="flex cursor-pointer items-center gap-3 rounded-lg border border-border p-3 has-checked:border-brand-secondary has-checked:bg-secondary"
                                            >
                                                <input
                                                    type="radio"
                                                    name="access_type"
                                                    checked={
                                                        allBranches ===
                                                        option.value
                                                    }
                                                    onChange={() =>
                                                        setAllBranches(
                                                            option.value,
                                                        )
                                                    }
                                                    className="size-4 accent-[var(--brand-secondary-strong)]"
                                                />
                                                <span className="text-sm font-medium">
                                                    {option.label}
                                                </span>
                                            </label>
                                        ))}
                                    </fieldset>

                                    {!allBranches &&
                                        (branches.length === 0 ? (
                                            <p className="text-sm text-muted-foreground">
                                                Aún no hay sucursales.{' '}
                                                <Link
                                                    href={branchesIndex()}
                                                    className="font-medium text-brand-secondary-strong underline underline-offset-4"
                                                >
                                                    Registra la primera
                                                </Link>
                                                .
                                            </p>
                                        ) : (
                                            <fieldset className="grid gap-2 sm:grid-cols-2">
                                                <legend className="mb-2 text-sm font-medium">
                                                    Sucursales asignadas
                                                </legend>
                                                {branches.map((branch) => (
                                                    <div
                                                        key={branch.id}
                                                        className="flex items-center gap-3 rounded-md p-2"
                                                    >
                                                        <Checkbox
                                                            id={`branch-${branch.id}`}
                                                            name="branch_ids[]"
                                                            value={String(
                                                                branch.id,
                                                            )}
                                                            defaultChecked={
                                                                user?.branch_ids.includes(
                                                                    branch.id,
                                                                ) ?? false
                                                            }
                                                            disabled={
                                                                !branch.is_active
                                                            }
                                                        />
                                                        <Label
                                                            htmlFor={`branch-${branch.id}`}
                                                            className="font-normal"
                                                        >
                                                            {branch.name}
                                                            <span className="text-xs text-muted-foreground">
                                                                {' '}
                                                                {branch.code}
                                                                {!branch.is_active &&
                                                                    ' · inactiva, se quitará al guardar'}
                                                            </span>
                                                        </Label>
                                                    </div>
                                                ))}
                                                <InputError
                                                    className="sm:col-span-2"
                                                    message={
                                                        errors.branch_ids ??
                                                        errors['branch_ids.0']
                                                    }
                                                />
                                            </fieldset>
                                        ))}
                                </CardContent>
                            </Card>

                            {user && (
                                <Card className="shadow-card">
                                    <CardHeader>
                                        <CardTitle className="font-display text-lg">
                                            Información de la cuenta
                                        </CardTitle>
                                    </CardHeader>
                                    <CardContent>
                                        <dl className="grid gap-4 text-sm sm:grid-cols-2 lg:grid-cols-4">
                                            {[
                                                [
                                                    'Correo',
                                                    user.email_verified
                                                        ? 'Verificado'
                                                        : 'Por verificar',
                                                ],
                                                [
                                                    'Doble factor',
                                                    user.two_factor_enabled
                                                        ? 'Activado'
                                                        : 'No activado',
                                                ],
                                                [
                                                    'Último acceso',
                                                    user.last_login_at
                                                        ? format.dateTime(
                                                              user.last_login_at,
                                                          )
                                                        : 'Nunca',
                                                ],
                                                [
                                                    'Creada',
                                                    user.created_at
                                                        ? format.date(
                                                              user.created_at,
                                                          )
                                                        : '—',
                                                ],
                                            ].map(([label, value]) => (
                                                <div
                                                    key={label}
                                                    className="rounded-lg bg-muted px-4 py-3"
                                                >
                                                    <dt className="text-muted-foreground">
                                                        {label}
                                                    </dt>
                                                    <dd className="mt-1 font-medium">
                                                        {value}
                                                    </dd>
                                                </div>
                                            ))}
                                        </dl>
                                    </CardContent>
                                </Card>
                            )}

                            {canUpdate && (
                                <div className="flex justify-end">
                                    <Button
                                        type="submit"
                                        size="lg"
                                        data-test="save-user-button"
                                    >
                                        {processing && <Spinner />}
                                        {user
                                            ? 'Guardar cambios'
                                            : 'Enviar invitación'}
                                    </Button>
                                </div>
                            )}
                        </fieldset>
                    )}
                </Form>

                {user && (
                    <RoleAssignmentsCard
                        userId={user.id}
                        userName={user.name}
                        assignments={roleAssignments}
                        assignableRoles={assignableRoles}
                        assignmentBranches={assignmentBranches}
                        canAssign={canAssign}
                    />
                )}
            </PageContainer>
        </>
    );
}
