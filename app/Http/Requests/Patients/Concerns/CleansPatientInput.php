<?php

namespace App\Http\Requests\Patients\Concerns;

use App\Models\PatientIdentifier;

/**
 * Input normalization shared by the patient forms.
 */
trait CleansPatientInput
{
    /**
     * Letters (any language), spaces, apostrophes, dots and hyphens.
     */
    protected const NAME_PATTERN = "/^[\pL\pM'’.\- ]+$/u";

    /**
     * Trimmed text with single spaces; null when empty or not a string.
     */
    protected function cleanText(string $key): ?string
    {
        $value = $this->input($key);

        return is_string($value) && trim($value) !== ''
            ? (string) preg_replace('/\s+/u', ' ', trim($value))
            : null;
    }

    protected function cleanEmail(string $key): ?string
    {
        $email = $this->cleanText($key);

        return $email === null ? null : mb_strtolower($email);
    }

    protected function cleanDocumentNumber(string $key): ?string
    {
        $number = $this->cleanText($key);

        return $number === null ? null : PatientIdentifier::normalizeNumber($number);
    }

    /**
     * @return array<string, string>
     */
    protected function nameMessages(string ...$keys): array
    {
        $messages = [];

        foreach ($keys as $key) {
            $messages[$key.'.regex'] = 'El campo :attribute solo puede tener letras, espacios, apóstrofos, puntos y guiones.';
        }

        return $messages;
    }
}
