<?php

namespace App\Concerns;

/**
 * Optional phone and e-mail rules shared by the clinic and branch forms.
 */
trait ContactValidationRules
{
    /**
     * @return array<int, string>
     */
    protected function phoneRules(): array
    {
        return ['nullable', 'string', 'max:30', 'regex:/^[0-9+()\-\s]{6,30}$/'];
    }

    /**
     * @return array<int, string>
     */
    protected function contactEmailRules(): array
    {
        return ['nullable', 'string', 'email', 'max:255'];
    }

    /**
     * @return array<string, string>
     */
    protected function contactMessages(): array
    {
        return [
            'phone.regex' => 'El teléfono solo puede contener números, espacios y los símbolos + ( ) -.',
        ];
    }
}
