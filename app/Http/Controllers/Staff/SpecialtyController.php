<?php

namespace App\Http\Controllers\Staff;

use App\Actions\Staff\SaveSpecialty;
use App\Http\Controllers\Controller;
use App\Http\Requests\Staff\SaveSpecialtyRequest;
use App\Models\Employee;
use App\Models\Specialty;
use App\Services\StaffAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class SpecialtyController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Employee::class);

        return Inertia::render('staff/specialties', ['specialties' => Specialty::query()->orderBy('name')->get(['id', 'name', 'is_active']), 'canUpdate' => $request->user()->can('create', Employee::class)]);
    }

    public function store(SaveSpecialtyRequest $request, StaffAccess $access, SaveSpecialty $save): RedirectResponse
    {
        $save->handle($request->user(), $access->current($request), null, $request->validated());
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Especialidad guardada.']);

        return back();
    }

    public function update(SaveSpecialtyRequest $request, Specialty $specialty, StaffAccess $access, SaveSpecialty $save): RedirectResponse
    {
        $save->handle($request->user(), $access->current($request), $specialty, $request->validated());
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Especialidad guardada.']);

        return back();
    }
}
