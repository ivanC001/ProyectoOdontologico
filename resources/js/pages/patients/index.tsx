import { Form, Head, Link } from '@inertiajs/react';
import {
    ChevronLeft,
    ChevronRight,
    Plus,
    Search,
    UserRound,
} from 'lucide-react';
import EmptyState from '@/components/shared/empty-state';
import FormField from '@/components/shared/form-field';
import PageContainer from '@/components/shared/page-container';
import PageHeader from '@/components/shared/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { useRegionalFormat } from '@/hooks/use-regional-format';
import { create, index, show } from '@/routes/patients';
import type { PatientFilters, PatientPagination } from '@/types';

const selectClass =
    'min-h-10 w-full rounded-md border border-input bg-background px-3 text-sm focus-visible:ring-2 focus-visible:ring-ring';

type Props = {
    patients: PatientPagination;
    filters: PatientFilters;
    canCreate: boolean;
};

export default function PatientsIndex({ patients, filters, canCreate }: Props) {
    const format = useRegionalFormat();
    const searching = filters.search !== '';
    const newPatientButton = canCreate && (
        <Button asChild className="min-h-11">
            <Link href={create()}>
                <Plus aria-hidden="true" />
                Nuevo paciente
            </Link>
        </Button>
    );
    const pageLink = (page: number) => index({ query: { ...filters, page } });

    return (
        <>
            <Head title="Pacientes" />

            <PageContainer>
                <PageHeader
                    title="Pacientes"
                    description="Registro único de pacientes de toda la clínica. Busca antes de registrar para no crear duplicados."
                    actions={newPatientButton}
                />

                <Form
                    {...index.form()}
                    options={{ preserveScroll: true }}
                    className="grid gap-4 sm:grid-cols-[1fr_12rem_auto] sm:items-end"
                >
                    {({ processing, errors }) => (
                        <>
                            <FormField
                                id="search"
                                label="Buscar paciente"
                                error={errors.search}
                            >
                                {(control) => (
                                    <Input
                                        {...control}
                                        name="search"
                                        type="search"
                                        defaultValue={filters.search}
                                        placeholder="Código, documento, nombre o teléfono"
                                        maxLength={100}
                                        autoComplete="off"
                                        className="min-h-10"
                                    />
                                )}
                            </FormField>
                            <FormField
                                id="status"
                                label="Registros"
                                error={errors.status}
                            >
                                {(control) => (
                                    <select
                                        {...control}
                                        name="status"
                                        defaultValue={filters.status}
                                        className={selectClass}
                                    >
                                        <option value="active">Vigentes</option>
                                        <option value="merged">
                                            Fusionados
                                        </option>
                                    </select>
                                )}
                            </FormField>
                            <Button
                                type="submit"
                                variant="outline"
                                disabled={processing}
                                className="min-h-10"
                            >
                                <Search aria-hidden="true" />
                                Buscar
                            </Button>
                        </>
                    )}
                </Form>

                {patients.data.length === 0 ? (
                    <EmptyState
                        icon={UserRound}
                        title={
                            searching
                                ? 'Ningún paciente coincide con la búsqueda'
                                : filters.status === 'merged'
                                  ? 'No hay registros fusionados'
                                  : 'Aún no hay pacientes registrados'
                        }
                        description={
                            searching
                                ? 'Prueba con el documento, el código o solo un apellido.'
                                : canCreate && filters.status === 'active'
                                  ? 'Registra al primer paciente de la clínica.'
                                  : undefined
                        }
                        action={filters.status === 'active' && newPatientButton}
                    />
                ) : (
                    <Card className="@container gap-0 py-0 shadow-card">
                        <Table>
                            <TableHeader>
                                <TableRow className="hover:bg-transparent">
                                    <TableHead className="hidden px-4 @xl:table-cell">
                                        Código
                                    </TableHead>
                                    <TableHead className="px-4 @xl:px-2">
                                        Paciente
                                    </TableHead>
                                    <TableHead className="hidden @2xl:table-cell">
                                        Documento
                                    </TableHead>
                                    <TableHead className="hidden @lg:table-cell">
                                        Edad
                                    </TableHead>
                                    <TableHead className="hidden @3xl:table-cell">
                                        Teléfono
                                    </TableHead>
                                    <TableHead className="hidden @4xl:table-cell">
                                        Registrado en
                                    </TableHead>
                                    <TableHead className="w-10">
                                        <span className="sr-only">Abrir</span>
                                    </TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {patients.data.map((patient) => (
                                    <TableRow key={patient.id}>
                                        <TableCell className="hidden px-4 font-mono text-xs @xl:table-cell">
                                            {patient.code}
                                        </TableCell>
                                        <TableCell className="px-4 whitespace-normal @xl:px-2">
                                            <div className="flex flex-wrap items-center gap-2">
                                                <span className="font-mono text-xs text-muted-foreground @xl:hidden">
                                                    {patient.code}
                                                </span>
                                                <Link
                                                    href={show(patient.id)}
                                                    className="font-medium hover:underline"
                                                >
                                                    {patient.name}
                                                </Link>
                                                {patient.is_minor && (
                                                    <Badge variant="outline">
                                                        Menor de edad
                                                    </Badge>
                                                )}
                                                {patient.is_merged && (
                                                    <Badge variant="outline">
                                                        Fusionado
                                                    </Badge>
                                                )}
                                            </div>
                                            <p className="text-xs text-muted-foreground @2xl:hidden">
                                                {patient.document ??
                                                    'Sin documento'}
                                            </p>
                                            <p className="text-xs text-muted-foreground @lg:hidden">
                                                {patient.age}{' '}
                                                {patient.age === 1
                                                    ? 'año'
                                                    : 'años'}{' '}
                                                ·{' '}
                                                {format.civilDate(
                                                    patient.birth_date,
                                                )}
                                            </p>
                                            {patient.phone && (
                                                <p className="text-xs text-muted-foreground @3xl:hidden">
                                                    {patient.phone}
                                                </p>
                                            )}
                                        </TableCell>
                                        <TableCell className="hidden @2xl:table-cell">
                                            {patient.document ?? (
                                                <span className="text-muted-foreground">
                                                    Sin documento
                                                </span>
                                            )}
                                        </TableCell>
                                        <TableCell className="hidden @lg:table-cell">
                                            <span className="block">
                                                {patient.age}{' '}
                                                {patient.age === 1
                                                    ? 'año'
                                                    : 'años'}
                                            </span>
                                            <span className="text-xs text-muted-foreground">
                                                {format.civilDate(
                                                    patient.birth_date,
                                                )}
                                            </span>
                                        </TableCell>
                                        <TableCell className="hidden @3xl:table-cell">
                                            {patient.phone ?? '—'}
                                        </TableCell>
                                        <TableCell className="hidden @4xl:table-cell">
                                            {patient.registered_branch ?? '—'}
                                        </TableCell>
                                        <TableCell>
                                            <Link
                                                href={show(patient.id)}
                                                aria-label={`Abrir ${patient.name}`}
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

                {patients.last_page > 1 && (
                    <nav
                        aria-label="Paginación de pacientes"
                        className="flex flex-wrap items-center justify-between gap-3"
                    >
                        <p className="text-sm text-muted-foreground">
                            Página {patients.current_page} de{' '}
                            {patients.last_page} · {patients.total} pacientes
                        </p>
                        <div className="flex gap-2">
                            {patients.current_page > 1 ? (
                                <Button asChild variant="outline">
                                    <Link
                                        href={pageLink(
                                            patients.current_page - 1,
                                        )}
                                        preserveScroll
                                    >
                                        <ChevronLeft aria-hidden="true" />
                                        Anterior
                                    </Link>
                                </Button>
                            ) : (
                                <Button variant="outline" disabled>
                                    <ChevronLeft aria-hidden="true" />
                                    Anterior
                                </Button>
                            )}
                            {patients.current_page < patients.last_page ? (
                                <Button asChild variant="outline">
                                    <Link
                                        href={pageLink(
                                            patients.current_page + 1,
                                        )}
                                        preserveScroll
                                    >
                                        Siguiente
                                        <ChevronRight aria-hidden="true" />
                                    </Link>
                                </Button>
                            ) : (
                                <Button variant="outline" disabled>
                                    Siguiente
                                    <ChevronRight aria-hidden="true" />
                                </Button>
                            )}
                        </div>
                    </nav>
                )}
            </PageContainer>
        </>
    );
}

PatientsIndex.layout = {
    breadcrumbs: [{ title: 'Pacientes', href: index() }],
};
