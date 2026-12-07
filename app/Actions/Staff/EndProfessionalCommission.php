<?php

namespace App\Actions\Staff;

use App\Actions\Audit\RecordAuditEvent;
use App\Enums\AuditEvent;
use App\Models\Branch;
use App\Models\Employee;
use App\Models\User;
use App\Services\StaffAccess;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EndProfessionalCommission
{
    public function __construct(private StaffAccess $access, private RecordAuditEvent $audit) {}

    public function handle(User $actor, Branch $branch, Employee $employee, int $commissionId, string $end): void
    {
        DB::transaction(function () use ($actor, $branch, $employee, $commissionId, $end): void {
            $employee = Employee::query()->lockForUpdate()->findOrFail($employee->id);
            $this->access->authorizeOperation($actor, $branch, $employee, 'manageCommissions');
            $professional = $employee->professional()->firstOrFail();
            $commission = $professional->commissions()->where('branch_id', $branch->id)->findOrFail($commissionId);
            if ($end < $commission->starts_on->toDateString() || ($commission->ends_on && $end > $commission->ends_on->toDateString())) {
                throw ValidationException::withMessages(['ends_on' => 'La fecha debe ser posterior al inicio y no puede ampliar una vigencia ya cerrada.']);
            }
            $commission->ends_on = CarbonImmutable::parse($end);
            $commission->save();
            $this->audit->handle($actor, AuditEvent::StaffCommissionEnded, $employee, [], ['commission_id' => $commission->id], $branch);
        });
    }
}
