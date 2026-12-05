<?php

namespace App\Http\Requests\User;

use App\Concerns\ProfileValidationRules;
use App\Models\Branch;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Create (invite) or update a staff account and its branch access.
 */
class SaveUserRequest extends FormRequest
{
    use ProfileValidationRules;

    public function authorize(): bool
    {
        $model = $this->managedUser();

        return $model === null
            ? ($this->user()?->can('create', User::class) ?? false)
            : ($this->user()?->can('update', $model) ?? false);
    }

    public function managedUser(): ?User
    {
        $user = $this->route('user');

        return $user instanceof User ? $user : null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => is_string($this->input('name')) ? preg_replace('/\s+/u', ' ', trim($this->input('name'))) : null,
            'email' => is_string($this->input('email')) ? Str::lower(trim($this->input('email'))) : null,
            'branch_ids' => array_values(array_filter((array) $this->input('branch_ids', []), 'is_numeric')),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => $this->nameRules(),
            'email' => $this->emailRules($this->managedUser()?->id),
            'branch_access' => ['required', Rule::in(['all', 'selected'])],
            'branch_ids' => ['exclude_if:branch_access,all', 'array'],
            'branch_ids.*' => ['integer', Rule::exists(Branch::class, 'id')->where('is_active', true)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'nombre',
            'email' => 'correo electrónico',
            'branch_access' => 'acceso a sucursales',
            'branch_ids' => 'sucursales',
            'branch_ids.*' => 'sucursal',
        ];
    }

    /**
     * @return array{name: string, email: string}
     */
    public function accountData(): array
    {
        return [
            'name' => $this->string('name')->toString(),
            'email' => $this->string('email')->toString(),
        ];
    }

    public function allBranches(): bool
    {
        return $this->input('branch_access') === 'all';
    }

    /**
     * @return list<int>
     */
    public function branchIds(): array
    {
        return $this->allBranches()
            ? []
            : array_values(array_map('intval', (array) $this->validated('branch_ids', [])));
    }
}
