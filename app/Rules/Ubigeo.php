<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * INEI geographic code (ubigeo): 6 digits, department 01–25.
 *
 * Only the format is validated; the full district catalog is pending
 * (see docs/modules/01-clinic-settings.md).
 */
class Ubigeo implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || preg_match('/^(0[1-9]|1\d|2[0-5])\d{4}$/', $value) !== 1) {
            $fail('El :attribute debe ser un código de ubigeo de 6 dígitos válido.');
        }
    }
}
