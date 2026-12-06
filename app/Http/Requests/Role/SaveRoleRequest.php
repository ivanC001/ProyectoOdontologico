<?php

namespace App\Http\Requests\Role;

use App\Enums\Permission;
use App\Models\Role;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Create a custom role or update a role.
 *
 * Predefined roles keep their name and description (only their
 * permissions change), so those fields are only validated for custom
 * roles. Anti-escalation: every selected permission must be held globally
 * by the actor.
 */
class SaveRoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        $role = $this->role();

        return $role === null
            ? ($this->user()?->can('create', Role::class) ?? false)
            : ($this->user()?->can('update', $role) ?? false);
    }

    public function role(): ?Role
    {
        $role = $this->route('role');

        return $role instanceof Role ? $role : null;
    }

    protected function prepareForValidation(): void
    {
        $clean = fn (string $key): ?string => is_string($this->input($key)) && trim($this->input($key)) !== ''
            ? preg_replace('/\s+/u', ' ', trim($this->input($key)))
            : null;

        $this->merge([
            'name' => $clean('name'),
            'description' => $clean('description'),
            'permissions' => is_array($this->input('permissions')) ? array_values($this->input('permissions')) : [],
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $role = $this->role();
        $editsTexts = ! ($role?->isSystem() ?? false);

        return [
            'name' => $editsTexts ? ['required', 'string', 'max:80', $this->uniqueNameRule($role)] : ['nullable'],
            'description' => $editsTexts ? ['nullable', 'string', 'max:255'] : ['nullable'],
            'permissions' => ['array'],
            'permissions.*' => ['required', 'string', 'distinct', Rule::enum(Permission::class)],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->has('permissions.*')) {
                    return;
                }

                $notHeld = array_filter(
                    $this->permissions(),
                    fn (Permission $permission): bool => ! ($this->user()?->hasGlobalPermissions([$permission]) ?? false),
                );

                if ($notHeld !== []) {
                    $labels = implode(', ', array_map(fn (Permission $permission): string => $permission->label(), $notHeld));

                    $validator->errors()->add('permissions', "Solo puedes conceder permisos que tienes de forma global. No tienes: {$labels}.");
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
            'name' => 'nombre',
            'description' => 'descripción',
            'permissions' => 'permisos',
            'permissions.*' => 'permiso',
        ];
    }

    /**
     * @return array{name: string, description: string|null}
     */
    public function roleData(): array
    {
        return [
            'name' => $this->string('name')->toString(),
            'description' => $this->filled('description') ? $this->string('description')->toString() : null,
        ];
    }

    /**
     * @return list<Permission>
     */
    public function permissions(): array
    {
        /** @var list<string> $values */
        $values = array_filter((array) $this->input('permissions', []), 'is_string');

        return Permission::fromValues($values);
    }

    /**
     * Role names are unique regardless of letter case (matches the
     * lower(name) unique index).
     */
    private function uniqueNameRule(?Role $role): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($role): void {
            $exists = Role::query()
                ->whereRaw('lower(name) = ?', [Str::lower((string) $value)])
                ->when($role !== null, fn ($query) => $query->whereKeyNot($role->id))
                ->exists();

            if ($exists) {
                $fail('Ya existe un rol con este nombre.');
            }
        };
    }
}
