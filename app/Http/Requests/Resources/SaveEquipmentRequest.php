<?php

namespace App\Http\Requests\Resources;

use App\Enums\Permission;
use App\Models\Branch;
use App\Models\DentalRoom;
use App\Models\Equipment;
use App\Services\BranchAccess;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Create equipment in a branch where the user manages resources, or update
 * it (its branch does not change). The room, if any, belongs to that branch.
 */
class SaveEquipmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $equipment = $this->equipment();

        return $equipment === null
            ? ($this->user()?->can('create', Equipment::class) ?? false)
            : ($this->user()?->can('update', $equipment) ?? false);
    }

    public function equipment(): ?Equipment
    {
        $equipment = $this->route('equipment');

        return $equipment instanceof Equipment ? $equipment : null;
    }

    protected function prepareForValidation(): void
    {
        $clean = fn (string $key): ?string => is_string($this->input($key)) && trim($this->input($key)) !== ''
            ? preg_replace('/\s+/u', ' ', trim($this->input($key)))
            : null;

        $this->merge([
            'code' => ($code = $clean('code')) !== null ? Str::upper(str_replace(' ', '', $code)) : null,
            'name' => $clean('name'),
            'serial_number' => $clean('serial_number'),
            'notes' => $clean('notes'),
            'is_reservable' => $this->boolean('is_reservable'),
            'dental_room_id' => $this->filled('dental_room_id') ? $this->input('dental_room_id') : null,
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $equipment = $this->equipment();
        $branchId = $equipment->branch_id ?? $this->integer('branch_id');

        return [
            'branch_id' => $equipment === null
                ? ['required', 'integer', Rule::in($this->manageableBranchIds())]
                : ['prohibited'],
            'code' => ['required', 'string', 'max:10', 'regex:/^[A-Z0-9][A-Z0-9-]{0,9}$/', Rule::unique(Equipment::class)->where('branch_id', $branchId)->ignore($equipment?->id)],
            'name' => ['required', 'string', 'max:80'],
            'kind' => ['required', 'string', Rule::in(array_keys(Equipment::KINDS))],
            'serial_number' => ['nullable', 'string', 'max:60'],
            'is_reservable' => ['boolean'],
            'notes' => ['nullable', 'string', 'max:255'],
            'dental_room_id' => ['nullable', 'integer', Rule::exists(DentalRoom::class, 'id')->where('branch_id', $branchId)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'branch_id' => 'sucursal',
            'code' => 'código',
            'name' => 'nombre',
            'kind' => 'tipo',
            'serial_number' => 'número de serie',
            'notes' => 'notas',
            'dental_room_id' => 'consultorio',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'branch_id.in' => 'Elige una sucursal activa en la que puedas gestionar equipos.',
            'code.regex' => 'El código solo puede tener letras mayúsculas, números y guiones (máximo 10 caracteres).',
            'code.unique' => 'Ya existe un equipo con este código en la sucursal.',
            'dental_room_id.exists' => 'El consultorio debe pertenecer a la sucursal del equipo.',
        ];
    }

    public function branch(): Branch
    {
        return $this->equipment()->branch ?? Branch::query()->findOrFail($this->integer('branch_id'));
    }

    /**
     * @return array{code: string, name: string, kind: string, serial_number: string|null, is_reservable: bool, notes: string|null, dental_room_id: int|null}
     */
    public function equipmentData(): array
    {
        return [
            'code' => $this->string('code')->toString(),
            'name' => $this->string('name')->toString(),
            'kind' => $this->string('kind')->toString(),
            'serial_number' => $this->filled('serial_number') ? $this->string('serial_number')->toString() : null,
            'is_reservable' => $this->boolean('is_reservable'),
            'notes' => $this->filled('notes') ? $this->string('notes')->toString() : null,
            'dental_room_id' => $this->filled('dental_room_id') ? $this->integer('dental_room_id') : null,
        ];
    }

    /**
     * @return list<int>
     */
    private function manageableBranchIds(): array
    {
        $user = $this->user();

        return $user === null ? [] : array_values(array_map('intval', app(BranchAccess::class)
            ->accessibleBranchesWith($user, Permission::ResourcesManage)->modelKeys()));
    }
}
