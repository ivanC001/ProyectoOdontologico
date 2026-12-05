<?php

namespace App\Http\Requests\Clinic;

use App\Models\Clinic;
use App\Rules\Ruc;
use App\Rules\Ubigeo;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;

class UpdateClinicRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', Clinic::class) ?? false;
    }

    /**
     * Normalize the input before validating it.
     */
    protected function prepareForValidation(): void
    {
        $trim = fn (string $key): ?string => is_string($this->input($key)) && trim($this->input($key)) !== ''
            ? preg_replace('/\s+/u', ' ', trim($this->input($key)))
            : null;

        $this->merge([
            'legal_name' => $trim('legal_name'),
            'trade_name' => $trim('trade_name'),
            'ruc' => is_string($this->input('ruc')) ? preg_replace('/\D/', '', $this->input('ruc')) : null,
            'fiscal_address' => $trim('fiscal_address'),
            'ubigeo' => is_string($this->input('ubigeo')) ? trim($this->input('ubigeo')) : null,
            'phone' => $trim('phone'),
            'email' => ($email = $trim('email')) !== null ? Str::lower($email) : null,
            'website' => $trim('website'),
            'remove_logo' => $this->boolean('remove_logo'),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $clinic = Clinic::current();

        return [
            'legal_name' => ['required', 'string', 'max:200'],
            'trade_name' => ['required', 'string', 'max:120'],
            'ruc' => ['required', 'string', new Ruc, Rule::unique(Clinic::class)->ignore($clinic?->id)],
            'fiscal_address' => ['required', 'string', 'max:255'],
            'ubigeo' => ['required', 'string', new Ubigeo],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+()\-\s]{6,30}$/'],
            'email' => ['nullable', 'string', 'email', 'max:255'],
            'website' => ['nullable', 'string', 'max:255', 'url:http,https'],
            'logo' => [
                'nullable',
                // File::image() rejects SVG (it can embed scripts).
                File::image()
                    ->types(['png', 'jpg', 'jpeg', 'webp'])
                    ->max(1024)
                    ->dimensions(Rule::dimensions()->maxWidth(2048)->maxHeight(2048)),
            ],
            'remove_logo' => ['boolean'],
        ];
    }

    /**
     * The validated clinic data (without the logo fields).
     *
     * @return array{legal_name: string, trade_name: string, ruc: string, fiscal_address: string, ubigeo: string, phone: string|null, email: string|null, website: string|null}
     */
    public function clinicData(): array
    {
        $optional = fn (string $key): ?string => $this->filled($key) ? $this->string($key)->toString() : null;

        return [
            'legal_name' => $this->string('legal_name')->toString(),
            'trade_name' => $this->string('trade_name')->toString(),
            'ruc' => $this->string('ruc')->toString(),
            'fiscal_address' => $this->string('fiscal_address')->toString(),
            'ubigeo' => $this->string('ubigeo')->toString(),
            'phone' => $optional('phone'),
            'email' => $optional('email'),
            'website' => $optional('website'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'legal_name' => 'razón social',
            'trade_name' => 'nombre comercial',
            'ruc' => 'RUC',
            'fiscal_address' => 'dirección fiscal',
            'ubigeo' => 'ubigeo',
            'phone' => 'teléfono',
            'email' => 'correo electrónico',
            'website' => 'sitio web',
            'logo' => 'logotipo',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'phone.regex' => 'El teléfono solo puede contener números, espacios y los símbolos + ( ) -.',
        ];
    }
}
