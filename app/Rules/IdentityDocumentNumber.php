<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Number of an identity document already normalized (upper case, without
 * spaces, dots or hyphens): DNI 8 digits, carné de extranjería 6–12 letters
 * or digits, passport 4–20 letters or digits. The same formats are enforced
 * by CHECK constraints in PostgreSQL.
 */
class IdentityDocumentNumber implements ValidationRule
{
    public function __construct(private ?string $type) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            $fail('El número de documento no es válido.');

            return;
        }

        $message = match ($this->type) {
            'dni' => preg_match('/^\d{8}$/', $value) === 1 ? null : 'El DNI debe tener 8 dígitos.',
            'ce' => preg_match('/^[A-Z0-9]{6,12}$/', $value) === 1 ? null : 'El carné de extranjería debe tener entre 6 y 12 letras o números.',
            'passport' => preg_match('/^[A-Z0-9]{4,20}$/', $value) === 1 ? null : 'El pasaporte debe tener entre 4 y 20 letras o números.',
            default => null, // The type rule reports an unknown type.
        };

        if ($message !== null) {
            $fail($message);
        }
    }
}
