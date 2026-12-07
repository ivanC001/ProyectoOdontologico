<?php

namespace App\Http\Controllers\Staff;

use App\Actions\Audit\RecordAuditEvent;
use App\Actions\Staff\ArchiveEmployeeDocument;
use App\Actions\Staff\StoreEmployeeDocument;
use App\Enums\AuditEvent;
use App\Http\Controllers\Controller;
use App\Http\Requests\Staff\StoreDocumentRequest;
use App\Models\Employee;
use App\Services\StaffAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class EmployeeDocumentController extends Controller
{
    public function store(StoreDocumentRequest $request, Employee $employee, StoreEmployeeDocument $store, StaffAccess $access): RedirectResponse
    {
        $file = $request->file('document');
        abort_unless($file instanceof UploadedFile, 422);
        $store->handle($request->user(), $access->currentForEmployee($request, $request->employee()), $request->employee(), $request->string('title')->toString(), $file);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Documento guardado en almacenamiento privado.']);

        return back();
    }

    public function download(Request $request, Employee $employee, int $document, RecordAuditEvent $audit, StaffAccess $access): BinaryFileResponse
    {
        Gate::authorize('viewDocuments', $employee);
        $record = $employee->documents()->findOrFail($document);
        abort_unless(Storage::disk('staff')->exists($record->path), 404);
        $extensions = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png'];
        $audit->handle($request->user(), AuditEvent::StaffDocumentDownloaded, $employee, [], ['document_id' => $record->id], $access->current($request));

        return response()->download(Storage::disk('staff')->path($record->path), 'documento-'.$record->id.'.'.($extensions[$record->mime_type] ?? 'bin'), ['Content-Type' => $record->mime_type, 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store']);
    }

    public function archive(Request $request, Employee $employee, int $document, ArchiveEmployeeDocument $archive, StaffAccess $access): RedirectResponse
    {
        Gate::authorize('manageDocuments', $employee);
        $archive->handle($request->user(), $access->currentForEmployee($request, $employee), $employee, $document);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Documento archivado. Se conserva el archivo y su historial.']);

        return back();
    }
}
