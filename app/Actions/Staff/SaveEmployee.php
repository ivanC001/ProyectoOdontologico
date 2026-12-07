<?php

namespace App\Actions\Staff;

use App\Actions\Audit\RecordAuditEvent;
use App\Enums\AuditEvent;
use App\Models\Branch;
use App\Models\Employee;
use App\Models\Professional;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class SaveEmployee
{
    public function __construct(private RecordAuditEvent $audit) {}

    /** @param array<string, mixed> $data */
    public function handle(User $actor, Branch $branch, ?Employee $employee, array $data): Employee
    {
        try {
            return DB::transaction(function () use ($actor, $branch, $employee, $data): Employee {
                $isNew = $employee === null;
                $employee = $employee ? Employee::query()->lockForUpdate()->findOrFail($employee->id) : new Employee;
                Gate::forUser($actor)->authorize($isNew ? 'create' : 'update', $isNew ? Employee::class : $employee);
                /** @var list<int> $branchIds */
                $branchIds = array_map('intval', (array) $data['branch_ids']);
                if ($employee->exists && $employee->professional?->schedules()->whereIn('branch_id', Branch::query()->where('is_active', true)->select('id'))->whereNotIn('branch_id', $branchIds)->exists()) {
                    throw ValidationException::withMessages(['branch_ids' => 'Primero retira los horarios de las sucursales que deseas desasignar.']);
                }
                $employee->fill(Arr::only($data, ['name', 'document_type', 'document_number', 'job_title', 'email', 'phone', 'hired_on', 'ended_on', 'user_id']));
                if ($isNew) {
                    $employee->forceFill(['is_active' => true, 'created_by' => $actor->id, 'created_branch_id' => $branch->id]);
                }
                // Audit only the NAMES of the changed fields: personal data
                // (document, contact) stays out of the audit log.
                $changedFields = array_values(array_diff(array_keys($employee->getDirty()), ['is_active', 'created_by', 'created_branch_id']));
                $employee->save();
                $employee->branches()->sync($branchIds);
                if ($data['is_professional']) {
                    $professional = $employee->professional ?? new Professional(['employee_id' => $employee->id]);
                    $professional->cop_number = (string) $data['cop_number'];
                    $professional->save();
                    $professional->specialties()->sync((array) ($data['specialty_ids'] ?? []));
                }
                $this->audit->handle($actor, $isNew ? AuditEvent::StaffEmployeeCreated : AuditEvent::StaffEmployeeUpdated, $employee, [], [
                    'fields' => $changedFields,
                    'branch_ids' => $branchIds,
                    'is_professional' => (bool) $data['is_professional'],
                ], $branch);

                return $employee;
            });
        } catch (QueryException $exception) {
            if ($exception->getCode() !== '23505') {
                throw $exception;
            }
            throw ValidationException::withMessages(['document_number' => 'El documento, COP o cuenta de usuario ya pertenece a otra ficha.']);
        }
    }
}
