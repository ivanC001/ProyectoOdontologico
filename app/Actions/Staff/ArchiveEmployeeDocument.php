<?php

namespace App\Actions\Staff;

use App\Actions\Audit\RecordAuditEvent;
use App\Enums\AuditEvent;
use App\Models\Branch;
use App\Models\Employee;
use App\Models\User;
use App\Services\StaffAccess;
use Illuminate\Support\Facades\DB;

class ArchiveEmployeeDocument
{
    public function __construct(private StaffAccess $access, private RecordAuditEvent $audit) {}

    public function handle(User $actor, Branch $branch, Employee $employee, int $documentId): void
    {
        DB::transaction(function () use ($actor, $branch, $employee, $documentId): void {
            $employee = Employee::query()->lockForUpdate()->findOrFail($employee->id);
            $this->access->authorizeOperation($actor, $branch, $employee, 'manageDocuments');
            $document = $employee->documents()->findOrFail($documentId);
            if ($document->archived_at === null) {
                $document->forceFill(['archived_at' => now()])->save();
                $this->audit->handle($actor, AuditEvent::StaffDocumentArchived, $employee, [], ['document_id' => $document->id], $branch);
            }
        });
    }
}
