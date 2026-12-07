import { Link, router, usePage } from '@inertiajs/react';
import { ShieldCheck, Trash2 } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import ConfirmDialog from '@/components/shared/confirm-dialog';
import InputError from '@/components/input-error';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Spinner } from '@/components/ui/spinner';
import { show as showRole } from '@/routes/roles';
import { destroy, store } from '@/routes/users/roles';
import type {
    AssignableRole,
    AssignmentBranch,
    UserRoleAssignment,
} from '@/types';

type Props = {
    userId: number;
    userName: string;
    assignments: UserRoleAssignment[];
    assignableRoles: AssignableRole[];
    assignmentBranches: AssignmentBranch[];
    canAssign: boolean;
};

const GLOBAL_SCOPE = 'global';

/**
 * Roles of a staff account: list with scope and effect, assignment (global
 * or for one branch) and revocation. The backend enforces every rule
 * (anti-escalation, own roles, last owner); this card only shows what the
 * viewer may do.
 */
export default function RoleAssignmentsCard({
    userId,
    userName,
    assignments,
    assignableRoles,
    assignmentBranches,
    canAssign,
}: Props) {
    const { errors, auth } = usePage().props;
    const [roleId, setRoleId] = useState('');
    const [scope, setScope] = useState(GLOBAL_SCOPE);
    const [busy, setBusy] = useState(false);

    const selectedRole = assignableRoles.find(
        (role) => String(role.id) === roleId,
    );
    const branchScopeWithoutEffect =
        selectedRole !== undefined &&
        scope !== GLOBAL_SCOPE &&
        !selectedRole.hasBranchScopablePermissions;

    const assign = (event: FormEvent) => {
        event.preventDefault();

        router.post(
            store.url(userId),
            {
                role_id: roleId,
                branch_id: scope === GLOBAL_SCOPE ? '' : scope,
            },
            {
                preserveScroll: true,
                onStart: () => setBusy(true),
                onFinish: () => setBusy(false),
                onSuccess: () => {
                    setRoleId('');
                    setScope(GLOBAL_SCOPE);
                },
            },
        );
    };

    const revoke = (assignment: UserRoleAssignment, close: () => void) => {
        router.delete(
            destroy.url({ user: userId, roleAssignment: assignment.id }),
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
                    <ShieldCheck
                        className="size-5 text-brand-secondary-strong"
                        aria-hidden="true"
                    />
                    Roles
                </CardTitle>
                <CardDescription>
                    Definen qué puede hacer esta persona. Un rol global vale en
                    todas las sucursales; uno por sucursal, solo en esa.
                </CardDescription>
            </CardHeader>
            <CardContent className="grid gap-6">
                {assignments.length === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        Esta cuenta no tiene roles: no puede usar los módulos
                        protegidos.
                    </p>
                ) : (
                    <ul className="grid gap-2">
                        {assignments.map((assignment) => (
                            <li
                                key={assignment.id}
                                className="flex flex-wrap items-center gap-x-3 gap-y-2 rounded-lg border border-border px-3 py-2"
                            >
                                <div className="grid min-w-0 flex-1 gap-1">
                                    {auth.can.manageRoles ? (
                                        <Link
                                            href={showRole(assignment.role.id)}
                                            className="font-medium hover:underline"
                                        >
                                            {assignment.role.name}
                                        </Link>
                                    ) : (
                                        <span className="font-medium">
                                            {assignment.role.name}
                                        </span>
                                    )}
                                    <div className="flex flex-wrap items-center gap-2 text-xs">
                                        <Badge variant="outline">
                                            {assignment.branch
                                                ? `Sucursal: ${assignment.branch.name}`
                                                : 'Global'}
                                        </Badge>
                                        {!assignment.effective && (
                                            <span className="text-muted-foreground">
                                                Sin efecto: la cuenta está
                                                inactiva o sin verificar, o no
                                                tiene acceso a esa sucursal.
                                            </span>
                                        )}
                                    </div>
                                </div>
                                {assignment.canRevoke && (
                                    <ConfirmDialog
                                        trigger={
                                            <Button
                                                variant="ghost"
                                                size="sm"
                                                aria-label={`Revocar el rol ${assignment.role.name}`}
                                            >
                                                <Trash2 aria-hidden="true" />
                                                Revocar
                                            </Button>
                                        }
                                        title={`¿Revocar el rol ${assignment.role.name}?`}
                                        description={`${userName} perderá los permisos de este rol${assignment.branch ? ` en ${assignment.branch.name}` : ''}.`}
                                        confirmLabel="Revocar"
                                        destructive
                                        processing={busy}
                                        onConfirm={(close) =>
                                            revoke(assignment, close)
                                        }
                                    />
                                )}
                            </li>
                        ))}
                    </ul>
                )}

                <InputError message={errors.role} />

                {canAssign && assignableRoles.length > 0 && (
                    <form
                        onSubmit={assign}
                        className="grid gap-4 border-t border-border pt-4 sm:grid-cols-[1fr_1fr_auto] sm:items-end"
                    >
                        <div className="grid gap-2">
                            <Label htmlFor="assign-role">Rol</Label>
                            <Select value={roleId} onValueChange={setRoleId}>
                                <SelectTrigger
                                    id="assign-role"
                                    className="w-full"
                                    aria-invalid={
                                        errors.role_id ? true : undefined
                                    }
                                >
                                    <SelectValue placeholder="Elige un rol" />
                                </SelectTrigger>
                                <SelectContent>
                                    {assignableRoles.map((role) => (
                                        <SelectItem
                                            key={role.id}
                                            value={String(role.id)}
                                        >
                                            {role.name}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                            <InputError message={errors.role_id} />
                        </div>
                        <div className="grid gap-2">
                            <Label htmlFor="assign-scope">Alcance</Label>
                            <Select value={scope} onValueChange={setScope}>
                                <SelectTrigger
                                    id="assign-scope"
                                    className="w-full"
                                    aria-invalid={
                                        errors.branch_id ? true : undefined
                                    }
                                >
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value={GLOBAL_SCOPE}>
                                        Todas las sucursales (global)
                                    </SelectItem>
                                    {assignmentBranches.map((branch) => (
                                        <SelectItem
                                            key={branch.id}
                                            value={String(branch.id)}
                                        >
                                            {branch.code} · {branch.name}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                            <InputError message={errors.branch_id} />
                        </div>
                        <Button type="submit" disabled={roleId === '' || busy}>
                            {busy && <Spinner />}
                            Asignar rol
                        </Button>

                        {branchScopeWithoutEffect && (
                            <Alert className="sm:col-span-3">
                                <AlertDescription>
                                    Este rol todavía no tiene permisos que se
                                    apliquen por sucursal: la asignación se
                                    guardará, pero no dará acceso hasta que sus
                                    módulos los agreguen.
                                </AlertDescription>
                            </Alert>
                        )}
                    </form>
                )}

                {canAssign && assignableRoles.length === 0 && (
                    <p className="text-sm text-muted-foreground">
                        No hay roles que puedas asignar: solo puedes asignar
                        roles cuyos permisos tienes.
                    </p>
                )}
            </CardContent>
        </Card>
    );
}
