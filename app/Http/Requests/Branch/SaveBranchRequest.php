<?php

namespace App\Http\Requests\Branch;

use App\Concerns\ContactValidationRules;
use App\Concerns\ValidatesWeeklySchedule;
use App\Models\Branch;
use App\Rules\Ubigeo;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Create or update a branch (and its own schedule when it does not inherit
 * the clinic's general schedule).
 */
class SaveBranchRequest extends FormRequest
{
    use ContactValidationRules, ValidatesWeeklySchedule;

    public function authorize(): bool
    {
        $branch = $this->branch();

        return $branch === null
            ? ($this->user()?->can('create', Branch::class) ?? false)
            : ($this->user()?->can('update', $branch) ?? false);
    }

    public function branch(): ?Branch
    {
        $branch = $this->route('branch');

        return $branch instanceof Branch ? $branch : null;
    }

    protected function prepareForValidation(): void
    {
        $clean = fn (string $key): ?string => is_string($this->input($key)) && trim($this->input($key)) !== ''
            ? preg_replace('/\s+/u', ' ', trim($this->input($key)))
            : null;

        $this->merge([
            'code' => ($code = $clean('code')) !== null ? Str::upper(str_replace(' ', '', $code)) : null,
            'name' => $clean('name'),
            'address' => $clean('address'),
            'ubigeo' => is_string($this->input('ubigeo')) ? trim($this->input('ubigeo')) : null,
            'phone' => $clean('phone'),
            'email' => ($email = $clean('email')) !== null ? Str::lower($email) : null,
            'uses_clinic_schedule' => $this->boolean('uses_clinic_schedule'),
            'is_main' => $this->boolean('is_main'),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $branch = $this->branch();

        return [
            'code' => ['required', 'string', 'max:10', 'regex:/^[A-Z0-9][A-Z0-9-]{0,9}$/', Rule::unique(Branch::class)->ignore($branch?->id)],
            'name' => ['required', 'string', 'max:120', $this->uniqueNameRule($branch)],
            'address' => ['required', 'string', 'max:255'],
            'ubigeo' => ['required', 'string', new Ubigeo],
            'phone' => $this->phoneRules(),
            'email' => $this->contactEmailRules(),
            'uses_clinic_schedule' => ['boolean'],
            'is_main' => ['boolean'],
            ...array_map(
                fn (array $rules): array => ['exclude_if:uses_clinic_schedule,true', ...$rules],
                $this->scheduleRules(),
            ),
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if (! $this->boolean('uses_clinic_schedule')) {
                    $this->validateScheduleIntervals($validator);
                }
            },
            // Designating the main branch demotes the current one: a branch
            // administrator (branch-scoped permission) cannot do it.
            function (Validator $validator): void {
                if ($this->boolean('is_main')
                    && ! ($this->branch()->is_main ?? false)
                    && ! ($this->user()?->can('designateMain', Branch::class) ?? false)) {
                    $validator->errors()->add('is_main', 'No tienes permiso para designar la sede principal.');
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'code' => 'código',
            'name' => 'nombre',
            'address' => 'dirección',
            'ubigeo' => 'ubigeo',
            'phone' => 'teléfono',
            'email' => 'correo electrónico',
            ...$this->scheduleAttributes(),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            ...$this->contactMessages(),
            'code.regex' => 'El código solo puede tener letras mayúsculas, números y guiones (máximo 10 caracteres).',
        ];
    }

    /**
     * @return array{code: string, name: string, address: string, ubigeo: string, phone: string|null, email: string|null, uses_clinic_schedule: bool}
     */
    public function branchData(): array
    {
        $optional = fn (string $key): ?string => $this->filled($key) ? $this->string($key)->toString() : null;

        return [
            'code' => $this->string('code')->toString(),
            'name' => $this->string('name')->toString(),
            'address' => $this->string('address')->toString(),
            'ubigeo' => $this->string('ubigeo')->toString(),
            'phone' => $optional('phone'),
            'email' => $optional('email'),
            'uses_clinic_schedule' => $this->boolean('uses_clinic_schedule'),
        ];
    }

    /**
     * @return list<array{weekday: int, opens_at: string, closes_at: string}>
     */
    public function intervals(): array
    {
        return $this->boolean('uses_clinic_schedule') ? [] : $this->scheduleIntervals();
    }

    /**
     * Branch names are unique regardless of letter case (matches the
     * lower(name) unique index).
     */
    private function uniqueNameRule(?Branch $branch): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($branch): void {
            $exists = Branch::query()
                ->whereRaw('lower(name) = ?', [Str::lower((string) $value)])
                ->when($branch !== null, fn ($query) => $query->whereKeyNot($branch->id))
                ->exists();

            if ($exists) {
                $fail('Ya existe una sucursal con este nombre.');
            }
        };
    }
}
