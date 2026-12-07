<?php

namespace App\Actions\Staff;

use App\Actions\Audit\RecordAuditEvent;
use App\Enums\AuditEvent;
use App\Models\Branch;
use App\Models\Specialty;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SaveSpecialty
{
    public function __construct(private RecordAuditEvent $audit) {}

    /** @param array<string,mixed> $data */
    public function handle(User $actor, Branch $branch, ?Specialty $specialty, array $data): void
    {
        try {
            DB::transaction(function () use ($actor, $branch, $specialty, $data): void {
                $specialty = $specialty ? Specialty::query()->lockForUpdate()->findOrFail($specialty->id) : new Specialty;
                $specialty->fill($data)->save();
                $this->audit->handle($actor, AuditEvent::StaffSpecialtySaved, $specialty, [], $specialty->only(['name', 'is_active']), $branch);
            });
        } catch (QueryException $exception) {
            if ($exception->getCode() !== '23505') {
                throw $exception;
            }
            throw ValidationException::withMessages(['name' => 'Esta especialidad ya existe.']);
        }
    }
}
