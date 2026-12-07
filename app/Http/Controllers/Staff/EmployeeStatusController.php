<?php

namespace App\Http\Controllers\Staff;

use App\Actions\Staff\ChangeEmployeeStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Staff\UpdateEmployeeStatusRequest;
use App\Models\Employee;
use App\Services\StaffAccess;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class EmployeeStatusController extends Controller
{
    public function update(UpdateEmployeeStatusRequest $request, Employee $employee, ChangeEmployeeStatus $change, StaffAccess $access): RedirectResponse
    {
        $change->handle($request->user(), $access->current($request), $request->employee(), $request->boolean('is_active'));
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Estado de la ficha actualizado.']);

        return back();
    }
}
