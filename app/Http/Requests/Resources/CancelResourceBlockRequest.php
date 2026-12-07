<?php

namespace App\Http\Requests\Resources;

use App\Models\ResourceBlock;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Cancel a block. Authorized through its room (for room and chair blocks)
 * or its equipment.
 */
class CancelResourceBlockRequest extends FormRequest
{
    public function authorize(): bool
    {
        $block = $this->route('block');

        if (! $block instanceof ResourceBlock) {
            return false;
        }

        $target = $block->equipment ?? $block->room ?? $block->chair?->room;

        return $target !== null && ($this->user()?->can('update', $target) ?? false);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $block = $this->route('block');

                if ($block instanceof ResourceBlock && $block->cancelled_at !== null) {
                    $validator->errors()->add('block', 'El bloqueo ya estaba cancelado.');
                }
            },
        ];
    }
}
