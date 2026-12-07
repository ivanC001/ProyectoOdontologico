<?php

namespace App\Actions\Staff;

use App\Actions\Audit\RecordAuditEvent;
use App\Enums\AuditEvent;
use App\Models\Branch;
use App\Models\Employee;
use App\Models\User;
use App\Services\StaffAccess;
use Illuminate\Support\Facades\DB;

class CancelEmployeeAbsence
{
    public function __construct(private StaffAccess $access, private RecordAuditEvent $audit) {}

    public function handle(User $actor, Branch $branch, Employee $employee, int $absenceId): void
    {
        DB::transaction(function () use ($actor, $branch, $employee, $absenceId): void {
            $employee = Employee::query()->lockForUpdate()->findOrFail($employee->id);
            $this->access->authorizeOperation($actor, $branch, $employee);
            $absence = $employee->absences()->findOrFail($absenceId);
            if ($absence->cancelled_at === null) {
                $absence->forceFill(['cancelled_at' => now(), 'cancelled_by' => $actor->id])->save();
                $this->audit->handle($actor, AuditEvent::StaffAbsenceCancelled, $employee, [], ['absence_id' => $absence->id], $branch);
            }
        });
    }
}
