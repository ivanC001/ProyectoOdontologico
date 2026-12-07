<?php

namespace App\Http\Requests\Resources;

use App\Enums\Permission;
use App\Models\Branch;
use App\Models\DentalRoom;
use App\Services\BranchAccess;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Create a consulting room in a branch where the user manages resources, or
 * update one (its branch does not change).
 */
class SaveDentalRoomRequest extends FormRequest
{
    public function authorize(): bool
    {
        $room = $this->room();

        return $room === null
            ? ($this->user()?->can('create', DentalRoom::class) ?? false)
            : ($this->user()?->can('update', $room) ?? false);
    }

    public function room(): ?DentalRoom
    {
        $room = $this->route('room');

        return $room instanceof DentalRoom ? $room : null;
    }

    protected function prepareForValidation(): void
    {
        $clean = fn (string $key): ?string => is_string($this->input($key)) && trim($this->input($key)) !== ''
            ? preg_replace('/\s+/u', ' ', trim($this->input($key)))
            : null;

        $this->merge([
            'code' => ($code = $clean('code')) !== null ? Str::upper(str_replace(' ', '', $code)) : null,
            'name' => $clean('name'),
            'description' => $clean('description'),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $room = $this->room();
        $branchId = $room->branch_id ?? $this->integer('branch_id');

        return [
            'branch_id' => $room === null
                ? ['required', 'integer', Rule::in($this->manageableBranchIds())]
                : ['prohibited'],
            'code' => ['required', 'string', 'max:10', 'regex:/^[A-Z0-9][A-Z0-9-]{0,9}$/', Rule::unique(DentalRoom::class)->where('branch_id', $branchId)->ignore($room?->id)],
            'name' => ['required', 'string', 'max:80', $this->uniqueNameRule($branchId, $room)],
            'description' => ['nullable', 'string', 'max:255'],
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
            'description' => 'descripción',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'branch_id.in' => 'Elige una sucursal activa en la que puedas gestionar consultorios.',
            'code.regex' => 'El código solo puede tener letras mayúsculas, números y guiones (máximo 10 caracteres).',
            'code.unique' => 'Ya existe un consultorio con este código en la sucursal.',
        ];
    }

    public function branch(): Branch
    {
        return $this->room()->branch ?? Branch::query()->findOrFail($this->integer('branch_id'));
    }

    /**
     * @return array{code: string, name: string, description: string|null}
     */
    public function roomData(): array
    {
        return [
            'code' => $this->string('code')->toString(),
            'name' => $this->string('name')->toString(),
            'description' => $this->filled('description') ? $this->string('description')->toString() : null,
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

    private function uniqueNameRule(int $branchId, ?DentalRoom $room): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($branchId, $room): void {
            $exists = DentalRoom::query()
                ->where('branch_id', $branchId)
                ->whereRaw('lower(name) = ?', [Str::lower((string) $value)])
                ->when($room !== null, fn ($query) => $query->whereKeyNot($room->id))
                ->exists();

            if ($exists) {
                $fail('Ya existe un consultorio con este nombre en la sucursal.');
            }
        };
    }
}
