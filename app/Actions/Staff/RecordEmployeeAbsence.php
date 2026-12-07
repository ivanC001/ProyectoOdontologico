<?php

namespace App\Actions\Staff;

use App\Actions\Audit\RecordAuditEvent;
use App\Enums\AuditEvent;
use App\Models\Branch;
use App\Models\Employee;
use App\Models\EmployeeAbsence;
use App\Models\User;
use App\Services\StaffAccess;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RecordEmployeeAbsence
{
    public function __construct(private RecordAuditEvent $audit) {}

    /** @param array<string, mixed> $data */
    public function handle(User $actor, Branch $branch, Employee $employee, array $data): EmployeeAbsence
    {
        return DB::transaction(function () use ($actor, $branch, $employee, $data): EmployeeAbsence {
            $employee = Employee::query()->lockForUpdate()->findOrFail($employee->id);
            app(StaffAccess::class)->authorizeOperation($actor, $branch, $employee, 'update');
            $timezone = (string) config('regional.display_timezone');
            $start = CarbonImmutable::parse((string) $data['starts_at_local'], $timezone)->utc();
            $end = CarbonImmutable::parse((string) $data['ends_at_local'], $timezone)->utc();
            if ($employee->absences()->whereNull('cancelled_at')->where('starts_at', '<', $end)->where('ends_at', '>', $start)->exists()) {
                throw ValidationException::withMessages(['starts_at_local' => 'El periodo se cruza con una ausencia vigente de esta persona.']);
            }
            $absence = new EmployeeAbsence;
            $absence->forceFill(['employee_id' => $employee->id, 'branch_id' => $branch->id, 'kind' => $data['kind'], 'starts_at' => $start, 'ends_at' => $end, 'reason' => $data['reason'] ?? null, 'created_by' => $actor->id])->save();
            $this->audit->handle($actor, AuditEvent::StaffAbsenceRecorded, $employee, [], ['absence_id' => $absence->id, 'kind' => $absence->kind], $branch);

            return $absence;
        });
    }
}
