<?php

namespace App\Http\Requests\Staff;

use App\Models\Employee;
use App\Models\Specialty;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class SaveSpecialtyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Employee::class);
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('name'))) {
            $this->merge(['name' => trim($this->input('name'))]);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['name' => ['required', 'string', 'max:120'], 'is_active' => ['required', 'boolean']];
    }

    /** @return array<int, callable(Validator): void> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $specialty = $this->route('specialty');
            $query = Specialty::query()->whereRaw('lower(name) = ?', [mb_strtolower($this->string('name')->toString())]);
            if ($specialty instanceof Specialty) {
                $query->whereKeyNot($specialty->id);
            }
            if ($query->exists()) {
                $validator->errors()->add('name', 'Esta especialidad ya existe.');
            }
        }];
    }
}
