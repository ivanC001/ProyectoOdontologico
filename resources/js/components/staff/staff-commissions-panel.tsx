import { Form, usePage } from '@inertiajs/react';
import { Percent } from 'lucide-react';
import { useRef, useState } from 'react';
import InputError from '@/components/input-error';
import ConfirmDialog from '@/components/shared/confirm-dialog';
import EmptyState from '@/components/shared/empty-state';
import FormField from '@/components/shared/form-field';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { useRegionalFormat } from '@/hooks/use-regional-format';
import { end, store } from '@/routes/staff/commissions';
import type { StaffCommission } from '@/types/staff';
import type { StaffAssignmentOption } from './assignment-fields';
type Props = {
    employeeId: number;
    commissions: StaffCommission[];
    canManage: boolean;
    isActive: boolean;
    branches: StaffAssignmentOption[];
};
export default function StaffCommissionsPanel({
    employeeId,
    commissions,
    canManage,
    isActive,
    branches,
}: Props) {
    const format = useRegionalFormat();
    const { branchContext } = usePage().props;
    return (
        <section className="grid gap-6" aria-label="Comisiones del profesional">
            <p className="max-w-prose text-sm text-muted-foreground">
                Porcentajes acordados por sucursal y periodo. Este registro no
                calcula producción, pagos ni liquidaciones. Los porcentajes
                históricos se conservan.
            </p>
            {canManage && isActive && (
                <Card>
                    <CardHeader>
                        <CardTitle>
                            Registrar comisión en {branchContext?.current?.name}
                        </CardTitle>
                        <CardDescription>
                            La vigencia inicia hoy o después. Cierra el periodo
                            anterior antes de registrar uno que se cruce.
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <Form
                            {...store.form(employeeId)}
                            options={{ preserveScroll: true }}
                            resetOnSuccess
                        >
                            {({ processing, errors }) => (
                                <fieldset
                                    disabled={processing}
                                    className="grid items-start gap-5 [color-scheme:light] sm:grid-cols-3 dark:[color-scheme:dark]"
                                >
                                    <legend className="sr-only">
                                        Nueva comisión
                                    </legend>
                                    <FormField
                                        id="commission-percentage"
                                        label="Porcentaje (%)"
                                        error={errors.percentage}
                                        className="content-start"
                                    >
                                        {(control) => (
                                            <Input
                                                {...control}
                                                type="number"
                                                name="percentage"
                                                min="0"
                                                max="100"
                                                step="0.01"
                                                required
                                                className="min-h-11"
                                            />
                                        )}
                                    </FormField>
                                    <FormField
                                        id="commission-start"
                                        label="Inicio de vigencia"
                                        error={errors.starts_on}
                                        className="content-start"
                                    >
                                        {(control) => (
                                            <Input
                                                {...control}
                                                type="date"
                                                name="starts_on"
                                                required
                                                className="min-h-11"
                                            />
                                        )}
                                    </FormField>
                                    <FormField
                                        id="commission-end"
                                        label="Fin (opcional)"
                                        error={errors.ends_on}
                                        className="content-start"
                                    >
                                        {(control) => (
                                            <Input
                                                {...control}
                                                type="date"
                                                name="ends_on"
                                                className="min-h-11"
                                            />
                                        )}
                                    </FormField>
                                    <InputError message={errors.branch_id} />
                                    <Button
                                        type="submit"
                                        disabled={processing}
                                        className="min-h-11 w-fit sm:col-span-3"
                                    >
                                        {processing
                                            ? 'Registrando…'
                                            : 'Registrar vigencia'}
                                    </Button>
                                </fieldset>
                            )}
                        </Form>
                    </CardContent>
                </Card>
            )}
            {commissions.length === 0 ? (
                <EmptyState
                    icon={Percent}
                    title="Sin comisiones registradas"
                    description="Las vigencias se registran por sucursal, sin alterar periodos anteriores."
                />
            ) : (
                <div className="divide-y divide-border rounded-xl border border-border bg-card">
                    {commissions.map((commission) => (
                        <article key={commission.id} className="grid gap-4 p-4">
                            <div>
                                <h2 className="font-semibold">
                                    {commission.percentage}% ·{' '}
                                    {branches.find(
                                        (branch) =>
                                            branch.id === commission.branch_id,
                                    )?.name ?? 'Sucursal'}
                                </h2>
                                <p className="text-sm text-muted-foreground">
                                    Desde{' '}
                                    {format.civilDate(commission.starts_on)}{' '}
                                    hasta{' '}
                                    {commission.ends_on
                                        ? format.civilDate(commission.ends_on)
                                        : 'sin fecha de cierre'}
                                </p>
                            </div>
                            {canManage &&
                                commission.branch_id ===
                                    branchContext?.current?.id &&
                                !commission.ends_on && (
                                    <CloseCommissionForm
                                        employeeId={employeeId}
                                        commission={commission}
                                    />
                                )}
                        </article>
                    ))}
                </div>
            )}
        </section>
    );
}
function CloseCommissionForm({
    employeeId,
    commission,
}: {
    employeeId: number;
    commission: StaffCommission;
}) {
    const format = useRegionalFormat();
    const [endDate, setEndDate] = useState('');
    const confirmed = useRef(false);
    const closeDialog = useRef<(() => void) | undefined>(undefined);
    return (
        <Form
            {...end.form({ employee: employeeId, commission: commission.id })}
            options={{ preserveScroll: true }}
            onBefore={() => confirmed.current}
            onSuccess={() => closeDialog.current?.()}
            onError={() => closeDialog.current?.()}
            onFinish={() => {
                confirmed.current = false;
            }}
        >
            {({ processing, errors, submit }) => (
                <fieldset
                    disabled={processing}
                    className="flex flex-wrap items-end gap-3 [color-scheme:light] dark:[color-scheme:dark]"
                >
                    <legend className="sr-only">
                        Cerrar vigencia de {commission.percentage}%
                    </legend>
                    <FormField
                        id={`close-commission-${commission.id}`}
                        label="Último día de vigencia"
                        error={errors.ends_on}
                    >
                        {(control) => (
                            <Input
                                {...control}
                                type="date"
                                name="ends_on"
                                value={endDate}
                                onChange={(event) =>
                                    setEndDate(event.target.value)
                                }
                                required
                                className="min-h-11"
                            />
                        )}
                    </FormField>
                    <ConfirmDialog
                        trigger={
                            <Button
                                type="button"
                                variant="outline"
                                disabled={processing || !endDate}
                                className="min-h-11"
                            >
                                Cerrar vigencia
                            </Button>
                        }
                        title="¿Cerrar esta vigencia?"
                        description={`El porcentaje de ${commission.percentage}% se aplicará hasta el ${format.civilDate(endDate)} inclusive. Se conservará en el historial y no se podrá ampliar este periodo.`}
                        confirmLabel="Confirmar cierre"
                        processing={processing}
                        onConfirm={(close) => {
                            closeDialog.current = close;
                            confirmed.current = true;
                            submit();
                        }}
                    />
                    <InputError message={errors.branch_id} />
                </fieldset>
            )}
        </Form>
    );
}
