import { Head, Link, router } from '@inertiajs/react';
import { ChevronLeft, ChevronRight, Plus, Tags } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import StaffDirectory from '@/components/staff/staff-directory';
import type { StaffDirectoryFilters } from '@/components/staff/staff-directory';
import PageContainer from '@/components/shared/page-container';
import PageHeader from '@/components/shared/page-header';
import { Button } from '@/components/ui/button';
import { create, index, show } from '@/routes/staff';
import { index as specialtiesIndex } from '@/routes/staff/specialties';
import type { StaffIndexProps } from '@/types/staff';

export default function StaffIndex({
    staff,
    filters,
    branches,
    canCreate,
}: StaffIndexProps) {
    const [draft, setDraft] = useState(filters);
    const [processing, setProcessing] = useState(false);
    const pending = useRef<ReturnType<typeof setTimeout> | undefined>(
        undefined,
    );
    useEffect(() => () => clearTimeout(pending.current), []);
    useEffect(() => {
        setDraft(filters);
    }, [filters]);
    const visit = (next: StaffDirectoryFilters, page = 1) =>
        router.get(
            index.url(),
            { ...next, page },
            {
                preserveState: true,
                preserveScroll: true,
                replace: true,
                onStart: () => setProcessing(true),
                onFinish: () => setProcessing(false),
            },
        );
    const changeFilters = (next: StaffDirectoryFilters) => {
        clearTimeout(pending.current);
        setDraft(next);
        pending.current = setTimeout(
            () => visit(next),
            next.search !== draft.search ? 300 : 0,
        );
    };
    return (
        <>
            <Head title="Personal y odontólogos" />
            <PageContainer>
                <PageHeader
                    title="Personal y odontólogos"
                    description="Fichas del equipo, especialidades y sucursales de trabajo."
                    actions={
                        <>
                            <Button
                                variant="outline"
                                asChild
                                className="min-h-11"
                            >
                                <Link href={specialtiesIndex()}>
                                    <Tags aria-hidden="true" />
                                    Especialidades
                                </Link>
                            </Button>
                            {canCreate && (
                                <Button asChild className="min-h-11">
                                    <Link href={create()}>
                                        <Plus aria-hidden="true" />
                                        Registrar personal
                                    </Link>
                                </Button>
                            )}
                        </>
                    }
                />
                <StaffDirectory
                    entries={staff.data}
                    total={staff.total}
                    branches={branches}
                    filters={draft}
                    onFilterChange={changeFilters}
                    processing={processing}
                    onOpen={(entry) => router.visit(show(entry.id))}
                    pagination={
                        staff.last_page > 1 && (
                            <nav
                                aria-label="Paginación del personal"
                                className="flex flex-wrap items-center justify-between gap-3"
                            >
                                <p className="text-sm text-muted-foreground">
                                    Página {staff.current_page} de{' '}
                                    {staff.last_page}
                                </p>
                                <div className="flex gap-2">
                                    <Button
                                        type="button"
                                        variant="outline"
                                        disabled={
                                            processing ||
                                            staff.current_page <= 1
                                        }
                                        onClick={() =>
                                            visit(draft, staff.current_page - 1)
                                        }
                                    >
                                        <ChevronLeft aria-hidden="true" />
                                        Anterior
                                    </Button>
                                    <Button
                                        type="button"
                                        variant="outline"
                                        disabled={
                                            processing ||
                                            staff.current_page >=
                                                staff.last_page
                                        }
                                        onClick={() =>
                                            visit(draft, staff.current_page + 1)
                                        }
                                    >
                                        Siguiente
                                        <ChevronRight aria-hidden="true" />
                                    </Button>
                                </div>
                            </nav>
                        )
                    }
                />
            </PageContainer>
        </>
    );
}
StaffIndex.layout = { breadcrumbs: [{ title: 'Personal', href: index() }] };
