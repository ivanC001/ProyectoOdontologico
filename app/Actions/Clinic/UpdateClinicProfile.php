<?php

namespace App\Actions\Clinic;

use App\Actions\Audit\RecordAuditEvent;
use App\Enums\AuditEvent;
use App\Models\Clinic;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Creates or updates the single clinic record.
 *
 * The logo is stored on the private "local" disk (served by
 * ClinicLogoController); a replaced logo file is deleted only after the
 * transaction commits.
 */
class UpdateClinicProfile
{
    public const LOGO_DIRECTORY = 'clinic';

    /**
     * Attributes recorded in the audit log.
     */
    private const AUDITED_ATTRIBUTES = ['legal_name', 'trade_name', 'ruc', 'fiscal_address', 'ubigeo', 'phone', 'email', 'website'];

    public function __construct(private RecordAuditEvent $recordAuditEvent) {}

    /**
     * @param  array{legal_name: string, trade_name: string, ruc: string, fiscal_address: string, ubigeo: string, phone: string|null, email: string|null, website: string|null}  $data
     */
    public function handle(User $user, array $data, ?UploadedFile $logo = null, bool $removeLogo = false): Clinic
    {
        $disk = Storage::disk('local');
        $newLogoPath = null;

        if ($logo !== null) {
            $stored = $logo->store(self::LOGO_DIRECTORY, 'local');

            if ($stored === false) {
                throw new RuntimeException('No se pudo guardar el logotipo de la clínica.');
            }

            $newLogoPath = $stored;
        }

        try {
            [$clinic, $obsoleteLogo] = DB::transaction(function () use ($user, $data, $newLogoPath, $removeLogo) {
                $clinic = Clinic::query()->lockForUpdate()->first() ?? new Clinic;
                $isNew = ! $clinic->exists;
                $previousLogo = $clinic->logo_path;

                $clinic->fill($data);
                $clinic->updated_by = $user->id;

                if ($newLogoPath !== null) {
                    $clinic->logo_path = $newLogoPath;
                } elseif ($removeLogo) {
                    $clinic->logo_path = null;
                }

                $clinic->save();

                [$old, $new] = $isNew
                    ? [[], $clinic->only(self::AUDITED_ATTRIBUTES)]
                    : RecordAuditEvent::changes($clinic, self::AUDITED_ATTRIBUTES);

                // The file path is internal: only record that the logo changed.
                if ($previousLogo !== $clinic->logo_path) {
                    $new['logo_changed'] = true;
                }

                if ($new !== []) {
                    $this->recordAuditEvent->handle($user, AuditEvent::ClinicUpdated, $clinic, $old, $new);
                }

                $obsolete = $previousLogo !== null && $previousLogo !== $clinic->logo_path ? $previousLogo : null;

                return [$clinic, $obsolete];
            });
        } catch (\Throwable $exception) {
            if ($newLogoPath !== null) {
                $disk->delete($newLogoPath);
            }

            throw $exception;
        }

        if ($obsoleteLogo !== null) {
            $disk->delete($obsoleteLogo);
        }

        return $clinic;
    }
}
