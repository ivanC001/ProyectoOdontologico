<?php

namespace App\Http\Controllers\Staff;

use App\Actions\Staff\EndProfessionalCommission;
use App\Actions\Staff\SetProfessionalCommission;
use App\Http\Controllers\Controller;
use App\Http\Requests\Staff\EndCommissionRequest;
use App\Http\Requests\Staff\StoreCommissionRequest;
use App\Models\Employee;
use App\Services\StaffAccess;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class ProfessionalCommissionController extends Controller
{
    public function store(StoreCommissionRequest $request, Employee $employee, SetProfessionalCommission $set, StaffAccess $access): RedirectResponse
    {
        $set->handle($request->user(), $access->currentForEmployee($request, $employee), $employee, $request->validated());
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Comisión registrada con su vigencia.']);

        return back();
    }

    public function end(EndCommissionRequest $request, Employee $employee, int $commission, StaffAccess $access, EndProfessionalCommission $end): RedirectResponse
    {
        $end->handle($request->user(), $access->currentForEmployee($request, $employee), $employee, $commission, $request->string('ends_on')->toString());
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Vigencia cerrada. El porcentaje histórico se conserva.']);

        return back();
    }
}
