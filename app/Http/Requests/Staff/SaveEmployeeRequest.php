<?php

namespace App\Http\Requests\Staff;

use App\Concerns\ContactValidationRules;
use App\Models\Employee;
use App\Models\Specialty;
use App\Models\User;
use App\Services\BranchAccess;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SaveEmployeeRequest extends FormRequest
{
    use ContactValidationRules;

    public function authorize(): bool
    {
        $employee = $this->route('employee');

        return $employee instanceof Employee ? $this->user()->can('update', $employee) : $this->user()->can('create', Employee::class);
    }

    protected function prepareForValidation(): void
    {
        $clean = fn (string $field): ?string => is_string($this->input($field)) ? trim($this->input($field)) : null;
        $this->merge(['name' => $clean('name'), 'job_title' => $clean('job_title'), 'document_number' => mb_strtoupper($clean('document_number') ?? ''), 'cop_number' => $clean('cop_number'), 'email' => mb_strtolower($clean('email') ?? ''), 'phone' => $clean('phone')]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $employee = $this->route('employee');
        $professional = $employee instanceof Employee ? $employee->professional : null;

        return [
            'name' => ['required', 'string', 'max:255'],
            'document_type' => ['required', Rule::in(['dni', 'ce', 'passport'])],
            'document_number' => ['required', 'string', 'max:30', 'regex:/^[A-Z0-9-]+$/', Rule::unique('employees')->where('document_type', $this->input('document_type'))->ignore($employee instanceof Employee ? $employee->id : null)],
            'job_title' => ['required', 'string', 'max:120'],
            'email' => $this->contactEmailRules(), 'phone' => $this->phoneRules(),
            'hired_on' => ['nullable', 'date_format:Y-m-d'],
            'ended_on' => ['nullable', 'date_format:Y-m-d', Rule::when($this->filled('hired_on'), 'after_or_equal:hired_on')],
            'user_id' => ['nullable', 'integer', Rule::exists('users', 'id'), Rule::unique('employees')->ignore($employee instanceof Employee ? $employee->id : null)],
            'branch_ids' => ['required', 'array', 'min:1', 'max:100'],
            'branch_ids.*' => ['required', 'integer', 'distinct', Rule::exists('branches', 'id')],
            'is_professional' => ['required', 'boolean', ...($professional ? ['accepted'] : [])],
            'cop_number' => [Rule::excludeIf(! $this->boolean('is_professional')), 'required', 'string', 'regex:/^[0-9]{1,20}$/', Rule::unique('professionals')->ignore($professional?->id)],
            'specialty_ids' => [Rule::excludeIf(! $this->boolean('is_professional')), 'nullable', 'array', 'max:50'],
            'specialty_ids.*' => ['integer', 'distinct', Rule::exists('specialties', 'id')],
        ];
    }

    /** @return array<int, callable(Validator): void> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }
            $employee = $this->route('employee');
            $requestedUserId = $this->filled('user_id') ? (int) $this->input('user_id') : null;
            if ($this->has('user_id') && $requestedUserId !== ($employee instanceof Employee ? $employee->user_id : null) && ! $this->user()->can('viewAny', User::class)) {
                $validator->errors()->add('user_id', 'Solo quien administra cuentas puede cambiar la cuenta vinculada.');
            }
            $access = app(BranchAccess::class);
            $ids = $access->accessibleBranches($this->user())->modelKeys();
            $existing = $employee instanceof Employee ? $employee->branches()->pluck('branches.id')->all() : [];
            foreach ((array) $this->input('branch_ids', []) as $id) {
                if (! in_array((int) $id, $ids, true) && ! ($this->user()->all_branches && in_array((int) $id, $existing, true))) {
                    $validator->errors()->add('branch_ids', 'Solo puedes asignar sucursales activas a las que tienes acceso.');
                }
            }
            if ($this->input('document_type') === 'dni' && ! preg_match('/^[0-9]{8}$/', $this->string('document_number')->toString())) {
                $validator->errors()->add('document_number', 'El DNI debe tener 8 dígitos.');
            }
            $existingSpecialties = $employee instanceof Employee ? ($employee->professional?->specialties()->pluck('specialties.id')->all() ?? []) : [];
            if (Specialty::query()->whereIn('id', (array) $this->input('specialty_ids', []))->where('is_active', false)->whereNotIn('id', $existingSpecialties)->exists()) {
                $validator->errors()->add('specialty_ids', 'No puedes agregar una especialidad inactiva.');
            }
        }];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [...$this->contactMessages(), 'is_professional.accepted' => 'El perfil odontológico existente se conserva por trazabilidad.', 'document_number.unique' => 'Este documento ya está registrado.', 'cop_number.unique' => 'Este COP ya está registrado.'];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['name' => 'nombre', 'document_type' => 'tipo de documento', 'document_number' => 'número de documento', 'job_title' => 'cargo', 'email' => 'correo electrónico', 'phone' => 'teléfono', 'hired_on' => 'fecha de ingreso', 'ended_on' => 'fecha de cese', 'user_id' => 'cuenta vinculada', 'branch_ids' => 'sucursales', 'branch_ids.*' => 'sucursal', 'is_professional' => 'perfil odontológico', 'cop_number' => 'COP', 'specialty_ids' => 'especialidades', 'specialty_ids.*' => 'especialidad'];
    }
}
