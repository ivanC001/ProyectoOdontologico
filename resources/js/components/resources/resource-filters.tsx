import { Form } from '@inertiajs/react';
import FormField from '@/components/shared/form-field';
import { Button } from '@/components/ui/button';
import type { RouteFormDefinition } from '@/wayfinder';
import type { ResourceBranchOption, ResourceFilters } from '@/types';

const selectClass =
    'min-h-10 w-full rounded-md border border-input bg-background px-3 text-sm focus-visible:ring-2 focus-visible:ring-ring';

/**
 * Branch and status filters of the rooms and equipment lists (query string).
 */
export default function ResourceFiltersForm({
    form,
    branches,
    filters,
}: {
    form: RouteFormDefinition<'get'>;
    branches: ResourceBranchOption[];
    filters: ResourceFilters;
}) {
    return (
        <Form
            {...form}
            options={{ preserveScroll: true }}
            className="grid gap-4 sm:grid-cols-[1fr_1fr_auto] sm:items-end"
        >
            {({ processing, errors }) => (
                <>
                    <FormField
                        id="filter-branch"
                        label="Sucursal"
                        error={errors.branch_id}
                    >
                        {(control) => (
                            <select
                                {...control}
                                name="branch_id"
                                defaultValue={filters.branch_id}
                                className={selectClass}
                            >
                                {branches.map((branch) => (
                                    <option key={branch.id} value={branch.id}>
                                        {branch.code} · {branch.name}
                                    </option>
                                ))}
                            </select>
                        )}
                    </FormField>
                    <FormField
                        id="filter-status"
                        label="Estado"
                        error={errors.status}
                    >
                        {(control) => (
                            <select
                                {...control}
                                name="status"
                                defaultValue={filters.status}
                                className={selectClass}
                            >
                                <option value="all">Todos</option>
                                <option value="active">Activos</option>
                                <option value="inactive">Inactivos</option>
                            </select>
                        )}
                    </FormField>
                    <Button
                        type="submit"
                        variant="outline"
                        disabled={processing}
                        className="min-h-10"
                    >
                        Filtrar
                    </Button>
                </>
            )}
        </Form>
    );
}
