<?php

namespace App\Actions\Staff;

use App\Actions\Audit\RecordAuditEvent;
use App\Enums\AuditEvent;
use App\Models\Branch;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class ChangeEmployeeStatus
{
    public function __construct(private RecordAuditEvent $audit) {}

    public function handle(User $actor, Branch $branch, Employee $employee, bool $active): void
    {
        DB::transaction(function () use ($actor, $branch, $employee, $active): void {
            $employee = Employee::query()->lockForUpdate()->findOrFail($employee->id);
            Gate::forUser($actor)->authorize('changeStatus', $employee);
            $employee->forceFill(['is_active' => $active])->save();
            $this->audit->handle($actor, AuditEvent::StaffEmployeeStatusChanged, $employee, ['is_active' => ! $active], ['is_active' => $active], $branch);
        });
    }
}
