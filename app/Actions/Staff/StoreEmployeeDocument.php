<?php

namespace App\Actions\Staff;

use App\Actions\Audit\RecordAuditEvent;
use App\Enums\AuditEvent;
use App\Models\Branch;
use App\Models\Employee;
use App\Models\EmployeeDocument;
use App\Models\User;
use App\Services\StaffAccess;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class StoreEmployeeDocument
{
    public function __construct(private RecordAuditEvent $audit) {}

    public function handle(User $actor, Branch $branch, Employee $employee, string $title, UploadedFile $file): EmployeeDocument
    {
        $path = $file->store('documents', 'staff');
        if ($path === false) {
            throw new \RuntimeException('No se pudo guardar el documento.');
        }
        try {
            return DB::transaction(function () use ($actor, $branch, $employee, $title, $file, $path): EmployeeDocument {
                $employee = Employee::query()->lockForUpdate()->findOrFail($employee->id);
                app(StaffAccess::class)->authorizeOperation($actor, $branch, $employee, 'manageDocuments');
                $document = new EmployeeDocument;
                $document->forceFill(['employee_id' => $employee->id, 'branch_id' => $branch->id, 'title' => $title, 'path' => $path, 'mime_type' => $file->getMimeType(), 'size' => $file->getSize(), 'uploaded_by' => $actor->id])->save();
                $this->audit->handle($actor, AuditEvent::StaffDocumentUploaded, $employee, [], ['document_id' => $document->id], $branch);

                return $document;
            });
        } catch (Throwable $exception) {
            Storage::disk('staff')->delete($path);
            throw $exception;
        }
    }
}
