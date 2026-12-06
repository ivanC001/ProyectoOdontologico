<?php

namespace App\Http\Requests\User;

use App\Models\Role;
use App\Models\RoleAssignment;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Revoke a role assignment. The route resolves the assignment through the
 * user's own assignments (scoped bindings), so another user's assignment
 * id returns 404.
 */
class DestroyRoleAssignmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $assignment = $this->assignment();

        return $assignment !== null && ($this->user()?->can('delete', $assignment) ?? false);
    }

    public function assignment(): ?RoleAssignment
    {
        $assignment = $this->route('roleAssignment');

        return $assignment instanceof RoleAssignment ? $assignment : null;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [];
    }

    /**
     * The last active owner keeps the role (the action checks it again
     * under a lock).
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $assignment = $this->assignment();

                if ($assignment !== null && Role::wouldLeaveNoActiveOwner($assignment->user, $assignment)) {
                    $validator->errors()->add('role', 'No se puede revocar el rol al último propietario activo. Asigna antes el rol Propietario a otra cuenta.');
                }
            },
        ];
    }
}
