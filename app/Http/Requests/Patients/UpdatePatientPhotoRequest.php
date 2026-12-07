<?php

namespace App\Http\Requests\Patients;

use App\Http\Requests\Patients\Concerns\ResolvesPatientBranch;
use App\Models\Patient;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rules\File;
use Illuminate\Validation\Validator;

/**
 * Upload or replace the optional photo of a patient: JPEG, PNG or WebP up
 * to 2 MB (never SVG).
 */
class UpdatePatientPhotoRequest extends FormRequest
{
    use ResolvesPatientBranch;

    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->patient()) ?? false;
    }

    public function patient(): Patient
    {
        $patient = $this->route('patient');

        return $patient instanceof Patient ? $patient : abort(404);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'photo' => ['required', File::image()->types(['jpg', 'jpeg', 'png', 'webp'])->max(2048)],
        ];
    }

    /**
     * @return array<int, Closure(Validator): void>
     */
    public function after(): array
    {
        return [$this->operationBranchRule()];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['photo' => 'foto'];
    }

    public function photo(): UploadedFile
    {
        $photo = $this->file('photo');

        return $photo instanceof UploadedFile ? $photo : abort(422);
    }
}
