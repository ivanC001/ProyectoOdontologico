<?php

namespace App\Http\Requests\Resources;

use App\Models\DentalChair;
use App\Models\DentalRoom;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Create or update a chair of a room (requires managing the room).
 */
class SaveDentalChairRequest extends FormRequest
{
    public function authorize(): bool
    {
        $room = $this->route('room');

        return $room instanceof DentalRoom && ($this->user()?->can('update', $room) ?? false);
    }

    protected function prepareForValidation(): void
    {
        $clean = fn (string $key): ?string => is_string($this->input($key)) && trim($this->input($key)) !== ''
            ? preg_replace('/\s+/u', ' ', trim($this->input($key)))
            : null;

        $this->merge([
            'code' => ($code = $clean('code')) !== null ? Str::upper(str_replace(' ', '', $code)) : null,
            'name' => $clean('name'),
            'notes' => $clean('notes'),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var DentalRoom $room */
        $room = $this->route('room');
        $chair = $this->route('chair');

        return [
            'code' => ['required', 'string', 'max:10', 'regex:/^[A-Z0-9][A-Z0-9-]{0,9}$/', Rule::unique(DentalChair::class)->where('dental_room_id', $room->id)->ignore($chair instanceof DentalChair ? $chair->id : null)],
            'name' => ['required', 'string', 'max:80'],
            'notes' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'code' => 'código',
            'name' => 'nombre',
            'notes' => 'notas',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.regex' => 'El código solo puede tener letras mayúsculas, números y guiones (máximo 10 caracteres).',
            'code.unique' => 'Ya existe un sillón con este código en el consultorio.',
        ];
    }

    /**
     * @return array{code: string, name: string, notes: string|null}
     */
    public function chairData(): array
    {
        return [
            'code' => $this->string('code')->toString(),
            'name' => $this->string('name')->toString(),
            'notes' => $this->filled('notes') ? $this->string('notes')->toString() : null,
        ];
    }
}
