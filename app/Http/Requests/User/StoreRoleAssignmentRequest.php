<?php

namespace App\Http\Requests\User;

use App\Models\Branch;
use App\Models\Role;
use App\Models\RoleAssignment;
use App\Models\User;
use App\Services\BranchAccess;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Assign a role to a staff account, globally (`branch_id` empty) or for one
 * branch. Whether the actor may grant the chosen role (anti-escalation) is
 * checked by the controller with RoleAssignmentPolicy::create once the role
 * is known.
 */
class StoreRoleAssignmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $target = $this->target();

        return $target !== null && ($this->user()?->can('viewAny', [RoleAssignment::class, $target]) ?? false);
    }

    public function target(): ?User
    {
        $user = $this->route('user');

        return $user instanceof User ? $user : null;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'role_id' => ['required', 'integer', Rule::exists(Role::class, 'id')],
            'branch_id' => ['nullable', 'integer', Rule::exists(Branch::class, 'id')->where('is_active', true)],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty() || ($target = $this->target()) === null) {
                    return;
                }

                $branch = $this->branch();

                if ($branch !== null && ! app(BranchAccess::class)->canAccess($target, $branch)) {
                    $validator->errors()->add('branch_id', 'La cuenta no tiene acceso a esa sucursal. Dale acceso antes de asignarle un rol en ella.');

                    return;
                }

                $duplicate = $target->roleAssignments()
                    ->where('role_id', $this->integer('role_id'))
                    ->when(
                        $branch === null,
                        fn ($query) => $query->whereNull('branch_id'),
                        fn ($query) => $query->where('branch_id', $branch?->id),
                    )
                    ->exists();

                if ($duplicate) {
                    $validator->errors()->add('role_id', 'La cuenta ya tiene este rol con ese alcance.');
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
            'role_id' => 'rol',
            'branch_id' => 'sucursal',
        ];
    }

    public function role(): Role
    {
        return Role::query()->findOrFail($this->integer('role_id'));
    }

    public function branch(): ?Branch
    {
        return $this->filled('branch_id') ? Branch::query()->findOrFail($this->integer('branch_id')) : null;
    }
}
