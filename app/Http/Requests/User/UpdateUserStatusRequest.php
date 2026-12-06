<?php

namespace App\Http\Requests\User;

use App\Models\Role;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateUserStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        $model = $this->route('user');

        // The policy also forbids changing your own status.
        return $model instanceof User && ($this->user()?->can('changeStatus', $model) ?? false);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'is_active' => ['required', 'boolean'],
        ];
    }

    /**
     * The last active owner cannot be deactivated (the action checks it
     * again under a lock).
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $model = $this->route('user');

                if ($model instanceof User && ! $this->boolean('is_active') && Role::wouldLeaveNoActiveOwner($model)) {
                    $validator->errors()->add('is_active', 'No se puede desactivar al último propietario activo. Asigna antes el rol Propietario a otra cuenta.');
                }
            },
        ];
    }
}
