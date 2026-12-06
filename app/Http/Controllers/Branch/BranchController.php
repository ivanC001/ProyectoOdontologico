<?php

namespace App\Http\Controllers\Branch;

use App\Actions\Branch\SaveBranch;
use App\Http\Controllers\Controller;
use App\Http\Requests\Branch\SaveBranchRequest;
use App\Models\Branch;
use App\Models\BusinessHour;
use App\Support\WeeklySchedule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class BranchController extends Controller
{
    /**
     * List of branches: main branch first, then active ones, by name.
     */
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Branch::class);

        $branches = Branch::query()
            ->orderByDesc('is_main')
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get(['id', 'code', 'name', 'is_main', 'is_active', 'address', 'ubigeo', 'phone', 'uses_clinic_schedule']);

        return Inertia::render('branches/index', [
            'branches' => $branches,
            'canCreate' => $request->user()->can('create', Branch::class),
        ]);
    }

    public function create(Request $request): Response
    {
        Gate::authorize('create', Branch::class);

        return Inertia::render('branches/form', [
            'branch' => null,
            'schedule' => [],
            'clinicSchedule' => WeeklySchedule::toArray(BusinessHour::query()->clinicGeneral()->get()),
            'otherBranches' => [],
            'canUpdate' => true,
            'canChangeStatus' => false,
            'canDesignateMain' => $request->user()->can('designateMain', Branch::class),
            'isFirstBranch' => ! Branch::query()->exists(),
        ]);
    }

    public function store(SaveBranchRequest $request, SaveBranch $saveBranch): RedirectResponse
    {
        $branch = $saveBranch->handle($request->user(), null, $request->branchData(), $request->boolean('is_main'), $request->intervals());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Sucursal registrada.']);

        return to_route('branches.show', $branch);
    }

    /**
     * Branch detail: editable for administrators, read-only otherwise.
     */
    public function show(Request $request, Branch $branch): Response
    {
        Gate::authorize('view', $branch);

        return Inertia::render('branches/form', [
            'branch' => $branch->only([
                'id', 'code', 'name', 'is_main', 'is_active', 'address', 'ubigeo', 'phone', 'email', 'uses_clinic_schedule',
            ]),
            'schedule' => WeeklySchedule::toArray($branch->businessHours()->get()),
            'clinicSchedule' => WeeklySchedule::toArray(BusinessHour::query()->clinicGeneral()->get()),
            'otherBranches' => Branch::query()
                ->whereKeyNot($branch->id)
                ->orderBy('name')
                ->get(['id', 'code', 'name']),
            'canUpdate' => $request->user()->can('update', $branch),
            'canChangeStatus' => $request->user()->can('changeStatus', $branch),
            'canDesignateMain' => $request->user()->can('designateMain', Branch::class),
            'isFirstBranch' => false,
        ]);
    }

    public function update(SaveBranchRequest $request, Branch $branch, SaveBranch $saveBranch): RedirectResponse
    {
        $saveBranch->handle($request->user(), $branch, $request->branchData(), $request->boolean('is_main'), $request->intervals());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Sucursal actualizada.']);

        return to_route('branches.show', $branch);
    }
}
