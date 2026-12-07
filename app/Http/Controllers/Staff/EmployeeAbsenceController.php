<?php

namespace App\Http\Controllers\Staff;

use App\Actions\Staff\CancelEmployeeAbsence;
use App\Actions\Staff\RecordEmployeeAbsence;
use App\Http\Controllers\Controller;
use App\Http\Requests\Staff\StoreAbsenceRequest;
use App\Models\Employee;
use App\Services\StaffAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class EmployeeAbsenceController extends Controller
{
    public function store(StoreAbsenceRequest $request, Employee $employee, RecordEmployeeAbsence $record, StaffAccess $access): RedirectResponse
    {
        $record->handle($request->user(), $access->currentForEmployee($request, $employee), $employee, $request->validated());
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Ausencia registrada para todas las sucursales de la persona.']);

        return back();
    }

    public function cancel(Request $request, Employee $employee, int $absence, StaffAccess $access, CancelEmployeeAbsence $cancel): RedirectResponse
    {
        Gate::authorize('update', $employee);
        $cancel->handle($request->user(), $access->currentForEmployee($request, $employee), $employee, $absence);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Ausencia cancelada. Se conserva el registro.']);

        return back();
    }
}
