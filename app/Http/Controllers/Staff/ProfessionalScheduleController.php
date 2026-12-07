<?php

namespace App\Http\Controllers\Staff;

use App\Actions\Staff\SaveProfessionalSchedule;
use App\Http\Controllers\Controller;
use App\Http\Requests\Staff\SaveProfessionalScheduleRequest;
use App\Models\Employee;
use App\Services\StaffAccess;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class ProfessionalScheduleController extends Controller
{
    public function update(SaveProfessionalScheduleRequest $request, Employee $employee, SaveProfessionalSchedule $save, StaffAccess $access): RedirectResponse
    {
        $branch = $access->currentForEmployee($request, $request->employee());
        $save->handle($request->user(), $branch, $request->employee(), $request->intervals());
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Horario actualizado para la sucursal activa.']);

        return back();
    }
}
