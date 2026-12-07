<?php

namespace App\Http\Controllers\Staff;

use App\Actions\Staff\BuildEmployeePage;
use App\Actions\Staff\SaveEmployee;
use App\Http\Controllers\Controller;
use App\Http\Requests\Staff\FilterStaffRequest;
use App\Http\Requests\Staff\SaveEmployeeRequest;
use App\Models\Employee;
use App\Services\BranchAccess;
use App\Services\StaffAccess;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class EmployeeController extends Controller
{
    public function index(FilterStaffRequest $request, StaffAccess $access, BranchAccess $branches): Response
    {
        $filters = ['search' => $request->string('search')->toString(), 'status' => $request->input('status', 'all') ?? 'all', 'kind' => $request->input('kind', 'all') ?? 'all', 'branchId' => $request->string('branchId')->toString()];
        $query = $access->visible($request->user())->with(['professional.specialties', 'branches' => fn ($query) => $query->when(! $request->user()->all_branches, fn ($query) => $query->whereIn('branches.id', $branches->accessibleBranches($request->user())->modelKeys()))]);
        if ($filters['search'] !== '') {
            $search = '%'.addcslashes($filters['search'], '%_\\').'%';
            $query->where(fn (Builder $query) => $query->where('name', 'ilike', $search)->orWhere('job_title', 'ilike', $search)->orWhereHas('professional', fn (Builder $professional) => $professional->where('cop_number', 'ilike', $search)));
        }
        if ($filters['status'] !== 'all') {
            $query->where('is_active', $filters['status'] === 'active');
        }
        if ($filters['kind'] === 'professional') {
            $query->whereHas('professional');
        }
        if ($filters['kind'] === 'employee') {
            $query->whereDoesntHave('professional');
        }
        if ($filters['branchId'] !== '') {
            $query->whereHas('branches', fn ($query) => $query->where('branches.id', $filters['branchId']));
        }
        $staff = $query->orderBy('name')->orderBy('id')->paginate(20)->withQueryString()->through(fn (Employee $employee) => [
            'id' => $employee->id, 'name' => $employee->name, 'jobTitle' => $employee->job_title, 'isActive' => $employee->is_active,
            'isProfessional' => $employee->professional !== null, 'copNumber' => $employee->professional?->cop_number,
            'specialties' => $employee->professional?->specialties->pluck('name')->all() ?? [], 'branches' => $employee->branches->pluck('name')->all(),
        ]);

        return Inertia::render('staff/index', ['staff' => $staff, 'filters' => $filters, 'branches' => $branches->accessibleBranches($request->user())->map(fn ($branch) => $branch->only(['id', 'name']))->all(), 'canCreate' => $request->user()->can('create', Employee::class)]);
    }

    public function create(Request $request, BuildEmployeePage $page): Response
    {
        Gate::authorize('create', Employee::class);

        return Inertia::render('staff/form', $page->handle($request, null));
    }

    public function show(Request $request, Employee $employee, BuildEmployeePage $page): Response
    {
        Gate::authorize('view', $employee);

        return Inertia::render('staff/form', $page->handle($request, $employee));
    }

    public function store(SaveEmployeeRequest $request, SaveEmployee $save, StaffAccess $access): RedirectResponse
    {
        $employee = $save->handle($request->user(), $access->current($request), null, $request->validated());
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Personal registrado.']);

        return to_route('staff.show', $employee);
    }

    public function update(SaveEmployeeRequest $request, Employee $employee, SaveEmployee $save, StaffAccess $access): RedirectResponse
    {
        $save->handle($request->user(), $access->current($request), $employee, $request->validated());
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Ficha actualizada.']);

        return to_route('staff.show', $employee);
    }
}
