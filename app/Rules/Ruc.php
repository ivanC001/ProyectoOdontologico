<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Peruvian RUC (Registro Único de Contribuyentes): 11 digits, a valid
 * taxpayer-type prefix and a correct modulo-11 check digit.
 *
 * It validates the format only; it does not query SUNAT.
 */
class Ruc implements ValidationRule
{
    private const PREFIXES = ['10', '15', '16', '17', '20'];

    private const WEIGHTS = [5, 4, 3, 2, 7, 6, 5, 4, 3, 2];

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! self::isValid($value)) {
            $fail('El :attribute no es válido: debe tener 11 dígitos, un prefijo permitido y un dígito verificador correcto.');
        }
    }

    public static function isValid(string $ruc): bool
    {
        if (preg_match('/^\d{11}$/', $ruc) !== 1 || ! in_array(substr($ruc, 0, 2), self::PREFIXES, true)) {
            return false;
        }

        return (int) $ruc[10] === self::checkDigit(substr($ruc, 0, 10));
    }

    /**
     * Check digit for the first 10 digits of a RUC.
     */
    public static function checkDigit(string $firstTenDigits): int
    {
        $sum = 0;

        foreach (self::WEIGHTS as $index => $weight) {
            $sum += (int) $firstTenDigits[$index] * $weight;
        }

        $digit = 11 - ($sum % 11);

        return match ($digit) {
            10 => 0,
            11 => 1,
            default => $digit,
        };
    }
}
