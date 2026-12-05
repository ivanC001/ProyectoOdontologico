<?php

namespace App\Http\Requests;

use App\Models\Branch;
use App\Models\User;
use App\Services\BranchAccess;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Select the branch the user works in during the current session.
 */
class SelectCurrentBranchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'branch_id' => ['required', 'integer'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $branch = Branch::query()->find($this->integer('branch_id'));
                $user = $this->user();

                if (! $branch instanceof Branch || ! $user instanceof User || ! app(BranchAccess::class)->canAccess($user, $branch)) {
                    $validator->errors()->add('branch_id', 'No tienes acceso a esa sucursal.');
                }
            },
        ];
    }

    public function branch(): Branch
    {
        return Branch::query()->findOrFail($this->integer('branch_id'));
    }
}
