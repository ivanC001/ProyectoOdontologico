import {
    Form,
    Head,
    Link,
    router,
    setLayoutProps,
    usePage,
} from '@inertiajs/react';
import { ArrowLeft, Info, MapPin } from 'lucide-react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import AssignmentFields from '@/components/staff/assignment-fields';
import EmployeeFields from '@/components/staff/employee-fields';
import ProfessionalFields from '@/components/staff/professional-fields';
import ProfessionalScheduleFields from '@/components/staff/professional-schedule-fields';
import { StaffStatus } from '@/components/staff/staff-directory';
import StaffStatusAction from '@/components/staff/staff-status-action';
import StaffAbsencesPanel from '@/components/staff/staff-absences-panel';
import StaffDocumentsPanel from '@/components/staff/staff-documents-panel';
import StaffCommissionsPanel from '@/components/staff/staff-commissions-panel';
import FormField from '@/components/shared/form-field';
import PageContainer from '@/components/shared/page-container';
import PageHeader from '@/components/shared/page-header';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { index, show, store, update } from '@/routes/staff';
import { update as updateStatus } from '@/routes/staff/status';
import { update as updateSchedule } from '@/routes/staff/schedule';
import type { StaffPageProps } from '@/types/staff';

export default function StaffForm(props: StaffPageProps) {
    const { employeeData: employee, canUpdate, branches, specialties } = props;
    const { branchContext } = usePage().props;
    const [professional, setProfessional] = useState(!!employee?.professional);
    const [section, setSection] = useState('profile');
    const [busy, setBusy] = useState(false);
    setLayoutProps({
        breadcrumbs: [
            { title: 'Personal', href: index() },
            {
                title: employee?.name ?? 'Registrar personal',
                href: employee ? show(employee.id) : index(),
            },
        ],
    });
    const sections = [
        { id: 'profile', title: 'Ficha laboral' },
        ...(employee
            ? [
                  { id: 'schedule', title: 'Horarios' },
                  { id: 'absences', title: 'Ausencias y vacaciones' },
                  ...(props.canViewDocuments
                      ? [{ id: 'documents', title: 'Documentos' }]
                      : []),
                  ...(employee.professional && props.canViewCommissions
                      ? [{ id: 'commissions', title: 'Comisiones' }]
                      : []),
              ]
            : []),
    ];
    return (
        <>
            <Head title={employee?.name ?? 'Registrar personal'} />
            <PageContainer className="max-w-5xl">
                <Button type="button" variant="ghost" asChild className="w-fit">
                    <Link href={index()}>
                        <ArrowLeft aria-hidden="true" />
                        Volver al personal
                    </Link>
                </Button>
                <PageHeader
                    title={employee?.name ?? 'Registrar personal'}
                    description={
                        employee ? (
                            <span className="flex flex-wrap items-center gap-2">
                                <span>{employee.job_title}</span>
                                <StaffStatus isActive={employee.is_active} />
                            </span>
                        ) : (
                            'Crea la ficha laboral y, cuando corresponda, el perfil odontológico.'
                        )
                    }
                    actions={
                        employee && (
                            <StaffStatusAction
                                name={employee.name}
                                isActive={employee.is_active}
                                canChangeStatus={props.canChangeStatus}
                                processing={busy}
                                onConfirm={(close) =>
                                    router.patch(
                                        updateStatus.url(employee.id),
                                        { is_active: !employee.is_active },
                                        {
                                            preserveScroll: true,
                                            onStart: () => setBusy(true),
                                            onFinish: () => setBusy(false),
                                            onSuccess: () => close(),
                                        },
                                    )
                                }
                            />
                        )
                    }
                />
                <p className="flex items-center gap-2 text-sm text-muted-foreground">
                    <MapPin aria-hidden="true" className="size-4 shrink-0" />
                    Sucursal responsable:{' '}
                    {branchContext?.current?.name ?? 'Sin sucursal activa'}
                </p>
                {!canUpdate && (
                    <Alert role="note">
                        <Info aria-hidden="true" />
                        <AlertTitle>Solo lectura</AlertTitle>
                        <AlertDescription>
                            Puedes consultar la ficha. Las acciones disponibles
                            dependen de tus permisos y acceso a sucursales.
                        </AlertDescription>
                    </Alert>
                )}
                {employee && (
                    <nav
                        aria-label="Secciones de la ficha"
                        className="flex flex-wrap gap-2 border-b border-border pb-4"
                    >
                        {sections.map((item) => (
                            <Button
                                key={item.id}
                                type="button"
                                variant={
                                    section === item.id ? 'default' : 'outline'
                                }
                                aria-pressed={section === item.id}
                                className="min-h-11"
                                onClick={() => setSection(item.id)}
                            >
                                {item.title}
                            </Button>
                        ))}
                    </nav>
                )}
                {section === 'profile' && (
                    <Form
                        key={JSON.stringify(employee)}
                        {...(employee
                            ? update.form(employee.id)
                            : store.form())}
                        options={{ preserveScroll: true }}
                        className="grid gap-6"
                    >
                        {({ processing, errors }) => (
                            <fieldset
                                disabled={processing || !canUpdate}
                                className="grid min-w-0 gap-6"
                            >
                                <legend className="sr-only">
                                    Datos del personal
                                </legend>
                                <EmployeeFields
                                    initial={
                                        employee
                                            ? {
                                                  ...employee,
                                                  email: employee.email ?? '',
                                                  phone: employee.phone ?? '',
                                                  hired_on:
                                                      employee.hired_on ?? '',
                                                  ended_on:
                                                      employee.ended_on ?? '',
                                              }
                                            : {}
                                    }
                                    errors={errors}
                                    disabled={processing || !canUpdate}
                                />
                                {props.canLinkAccount ? (
                                    <FormField
                                        id="staff-user-id"
                                        label="Cuenta de acceso vinculada (opcional)"
                                        error={errors.user_id}
                                        hint="Vincular una cuenta no cambia sus permisos ni sus sucursales."
                                    >
                                        {(control) => (
                                            <select
                                                {...control}
                                                name="user_id"
                                                defaultValue={
                                                    employee?.user_id ?? ''
                                                }
                                                className="min-h-11 w-full rounded-md border border-input bg-background px-3 text-sm focus-visible:ring-2 focus-visible:ring-ring"
                                            >
                                                <option value="">
                                                    Sin cuenta vinculada
                                                </option>
                                                {props.accountChoices.map(
                                                    (user) => (
                                                        <option
                                                            key={user.id}
                                                            value={user.id}
                                                        >
                                                            {user.name} ·{' '}
                                                            {user.email}
                                                        </option>
                                                    ),
                                                )}
                                            </select>
                                        )}
                                    </FormField>
                                ) : (
                                    <input
                                        type="hidden"
                                        name="user_id"
                                        value={employee?.user_id ?? ''}
                                    />
                                )}
                                <AssignmentFields
                                    title="Sucursales de trabajo"
                                    description="Estas asignaciones laborales no otorgan acceso a la cuenta del sistema."
                                    name="branch_ids"
                                    options={branches}
                                    selectedIds={employee?.branch_ids ?? []}
                                    error={
                                        errors.branch_ids ??
                                        Object.entries(errors).find(([key]) =>
                                            key.startsWith('branch_ids.'),
                                        )?.[1]
                                    }
                                    disabled={processing || !canUpdate}
                                    emptyMessage="No hay sucursales activas accesibles. Registra o solicita acceso a una sucursal antes de continuar."
                                />
                                <input
                                    type="hidden"
                                    name="is_professional"
                                    value={professional ? '1' : '0'}
                                />
                                {!employee?.professional && (
                                    <label className="flex min-h-12 cursor-pointer items-center gap-3 rounded-lg border border-border bg-card p-4 text-sm">
                                        <input
                                            type="checkbox"
                                            checked={professional}
                                            onChange={(event) =>
                                                setProfessional(
                                                    event.target.checked,
                                                )
                                            }
                                            className="size-5 accent-primary focus-visible:ring-2 focus-visible:ring-ring"
                                        />
                                        Registrar perfil odontológico
                                    </label>
                                )}
                                <InputError message={errors.is_professional} />
                                {professional && (
                                    <ProfessionalFields
                                        copNumber={
                                            employee?.professional?.cop_number
                                        }
                                        specialties={specialties}
                                        selectedSpecialtyIds={
                                            employee?.professional
                                                ?.specialty_ids ?? []
                                        }
                                        errors={errors}
                                        disabled={processing || !canUpdate}
                                    />
                                )}
                                <InputError message={errors.branch_id} />
                                {canUpdate && (
                                    <div className="flex flex-wrap gap-3 border-t border-border pt-5">
                                        <Button
                                            type="submit"
                                            disabled={
                                                processing ||
                                                !branchContext?.current
                                            }
                                        >
                                            {processing
                                                ? 'Guardando…'
                                                : employee
                                                  ? 'Guardar cambios'
                                                  : 'Registrar personal'}
                                        </Button>
                                        <Button variant="outline" asChild>
                                            <Link href={index()}>Cancelar</Link>
                                        </Button>
                                    </div>
                                )}
                            </fieldset>
                        )}
                    </Form>
                )}
                {section === 'schedule' &&
                    employee &&
                    (employee.professional ? (
                        <Form
                            key={`${employee.id}-${branchContext?.current?.id}-${JSON.stringify(props.schedule)}`}
                            {...updateSchedule.form(employee.id)}
                            options={{ preserveScroll: true }}
                            className="grid gap-4"
                        >
                            {({ processing, errors }) => (
                                <>
                                    <ProfessionalScheduleFields
                                        branchName={
                                            branchContext?.current?.name ??
                                            'la sucursal activa'
                                        }
                                        initial={props.schedule}
                                        errors={errors}
                                        disabled={
                                            processing ||
                                            !props.canManageAvailability
                                        }
                                    />
                                    <InputError message={errors.branch_id} />
                                    {props.canManageAvailability ? (
                                        <Button
                                            className="w-fit"
                                            type="submit"
                                            disabled={processing}
                                        >
                                            {processing
                                                ? 'Guardando…'
                                                : 'Guardar horario de esta sucursal'}
                                        </Button>
                                    ) : (
                                        <p className="text-sm text-muted-foreground">
                                            Para editar, selecciona una sucursal
                                            asignada y solicita permiso de
                                            gestión de esta ficha.
                                        </p>
                                    )}
                                </>
                            )}
                        </Form>
                    ) : (
                        <p className="text-sm text-muted-foreground">
                            Los horarios de atención corresponden a las fichas
                            con perfil odontológico.
                        </p>
                    ))}
                {section === 'absences' && employee && (
                    <StaffAbsencesPanel
                        employeeId={employee.id}
                        absences={props.absences}
                        canManage={props.canManageAvailability}
                    />
                )}
                {section === 'documents' &&
                    employee &&
                    props.canViewDocuments && (
                        <StaffDocumentsPanel
                            employeeId={employee.id}
                            documents={props.documents}
                            canManage={props.canManageDocuments}
                        />
                    )}
                {section === 'commissions' &&
                    employee &&
                    props.canViewCommissions && (
                        <StaffCommissionsPanel
                            employeeId={employee.id}
                            commissions={props.commissions}
                            canManage={props.canManageCommissions}
                            isActive={employee.is_active}
                            branches={branches}
                        />
                    )}
            </PageContainer>
        </>
    );
}
