<?php

namespace App\Http\Requests\Branch;

use App\Models\Branch;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateBranchStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        $branch = $this->route('branch');

        return $branch instanceof Branch && ($this->user()?->can('changeStatus', $branch) ?? false);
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
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $branch = $this->route('branch');

                if ($branch instanceof Branch && $branch->is_main && ! $this->boolean('is_active')) {
                    $validator->errors()->add('is_active', 'No se puede desactivar la sede principal. Primero designa otra sucursal como sede principal.');
                }
            },
        ];
    }
}
