<?php

namespace App\Actions\Staff;

use App\Actions\Audit\RecordAuditEvent;
use App\Enums\AuditEvent;
use App\Models\Branch;
use App\Models\Employee;
use App\Models\ProfessionalSchedule;
use App\Models\User;
use App\Services\StaffAccess;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SaveProfessionalSchedule
{
    public function __construct(private RecordAuditEvent $audit) {}

    /** @param list<array{weekday: int, opens_at: string, closes_at: string}> $intervals */
    public function handle(User $actor, Branch $branch, Employee $employee, array $intervals): void
    {
        DB::transaction(function () use ($actor, $branch, $employee, $intervals): void {
            $employee = Employee::query()->lockForUpdate()->findOrFail($employee->id);
            app(StaffAccess::class)->authorizeOperation($actor, $branch, $employee, 'update');
            $professional = $employee->professional;
            if ($professional === null || (! $employee->is_active && $intervals !== [])) {
                throw ValidationException::withMessages(['schedule' => 'Se requiere un profesional activo para registrar horarios.']);
            }
            $hours = $branch->effectiveBusinessHours();
            foreach ($intervals as $i => $interval) {
                $contained = $hours->contains(fn ($hour) => $hour->weekday === $interval['weekday'] && substr($hour->opens_at, 0, 5) <= $interval['opens_at'] && substr($hour->closes_at, 0, 5) >= $interval['closes_at']);
                if (! $contained) {
                    throw ValidationException::withMessages(["schedule.$i.opens_at" => 'El tramo debe estar dentro del horario de la sucursal.']);
                }
                if (ProfessionalSchedule::query()->where('professional_id', $professional->id)->whereIn('branch_id', $employee->branches()->where('branches.is_active', true)->pluck('branches.id'))->where('branch_id', '!=', $branch->id)->where('weekday', $interval['weekday'])->where('opens_at', '<', $interval['closes_at'])->where('closes_at', '>', $interval['opens_at'])->exists()) {
                    throw ValidationException::withMessages(["schedule.$i.opens_at" => 'El profesional ya tiene un horario en otra sucursal durante ese tramo.']);
                }
            }
            $professional->schedules()->where('branch_id', $branch->id)->delete();
            foreach ($intervals as $interval) {
                $professional->schedules()->create([...$interval, 'branch_id' => $branch->id]);
            }
            $this->audit->handle($actor, AuditEvent::StaffScheduleUpdated, $employee, [], [], $branch);
        });
    }
}
