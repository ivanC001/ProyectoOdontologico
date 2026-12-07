<?php

namespace App\Actions\Staff;

use App\Actions\Audit\RecordAuditEvent;
use App\Enums\AuditEvent;
use App\Models\Branch;
use App\Models\Employee;
use App\Models\ProfessionalCommission;
use App\Models\User;
use App\Services\StaffAccess;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SetProfessionalCommission
{
    public function __construct(private RecordAuditEvent $audit) {}

    /** @param array<string, mixed> $data */
    public function handle(User $actor, Branch $branch, Employee $employee, array $data): ProfessionalCommission
    {
        return DB::transaction(function () use ($actor, $branch, $employee, $data): ProfessionalCommission {
            $employee = Employee::query()->lockForUpdate()->findOrFail($employee->id);
            app(StaffAccess::class)->authorizeOperation($actor, $branch, $employee, 'manageCommissions');
            $professional = $employee->professional;
            if ($professional === null || ! $employee->is_active) {
                throw ValidationException::withMessages(['percentage' => 'Se requiere un profesional activo.']);
            }
            $overlap = $professional->commissions()->where('branch_id', $branch->id)
                ->where(fn ($query) => $query->whereNull('ends_on')->orWhere('ends_on', '>=', $data['starts_on']));
            if (! empty($data['ends_on'])) {
                $overlap->where('starts_on', '<=', $data['ends_on']);
            }
            if ($overlap->exists()) {
                throw ValidationException::withMessages(['starts_on' => 'La vigencia se cruza con otra comisión de esta sucursal. Cierra su vigencia antes de registrar otra.']);
            }
            $commission = new ProfessionalCommission;
            $commission->forceFill(['professional_id' => $professional->id, 'branch_id' => $branch->id, 'percentage' => $data['percentage'], 'starts_on' => $data['starts_on'], 'ends_on' => $data['ends_on'] ?? null, 'created_by' => $actor->id])->save();
            $this->audit->handle($actor, AuditEvent::StaffCommissionSet, $employee, [], ['commission_id' => $commission->id], $branch);

            return $commission;
        });
    }
}
