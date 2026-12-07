<?php

namespace App\Actions\Patients;

use App\Actions\Audit\RecordAuditEvent;
use App\Enums\AuditEvent;
use App\Models\Branch;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Stores, replaces or removes the optional photo of a patient on the private
 * "patients" disk (random file name, never public). The previous file is
 * deleted only after the transaction commits.
 */
class UpdatePatientPhoto
{
    public const DISK = 'patients';

    public function __construct(private RecordAuditEvent $audit) {}

    /**
     * @param  UploadedFile|null  $photo  null removes the photo
     */
    public function handle(User $actor, Branch $branch, Patient $patient, ?UploadedFile $photo): void
    {
        $disk = Storage::disk(self::DISK);
        $newPath = $photo?->store('photos', self::DISK);

        if ($newPath === false) {
            abort(500, 'No se pudo guardar la foto.');
        }

        try {
            DB::transaction(function () use ($actor, $branch, $patient, $newPath, $disk): void {
                $locked = Patient::query()->whereKey($patient->id)->lockForUpdate()->firstOrFail();
                $oldPath = $locked->photo_path;

                $locked->forceFill(['photo_path' => $newPath, 'updated_by' => $actor->id])->save();
                $patient->setRawAttributes($locked->getAttributes(), true);

                $this->audit->handle($actor, AuditEvent::PatientPhotoChanged, $patient, [], [
                    'action' => $newPath === null ? 'removed' : ($oldPath === null ? 'added' : 'replaced'),
                ], $branch);

                if ($oldPath !== null) {
                    DB::afterCommit(fn () => $disk->delete($oldPath));
                }
            });
        } catch (Throwable $exception) {
            if ($newPath !== null) {
                $disk->delete($newPath);
            }

            throw $exception;
        }
    }
}
