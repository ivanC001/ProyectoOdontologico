<?php

namespace App\Http\Requests\Audit;

use App\Enums\AuditEvent;
use App\Models\AuditLog;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Filters of the audit viewer. Dates are civil dates in the clinic's time
 * zone (America/Lima) and are converted to UTC bounds for the query.
 */
class IndexAuditLogRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('viewAny', AuditLog::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'actor_id' => ['nullable', 'integer', Rule::exists(User::class, 'id')],
            'event' => ['nullable', 'string', Rule::enum(AuditEvent::class)],
            'cursor' => ['nullable', 'string', 'max:512'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'from' => 'desde',
            'to' => 'hasta',
            'actor_id' => 'usuario',
            'event' => 'evento',
        ];
    }

    /**
     * Start of the "from" day in UTC.
     */
    public function fromInstant(): ?CarbonImmutable
    {
        return $this->filled('from')
            ? CarbonImmutable::createFromFormat('Y-m-d', $this->string('from')->toString(), $this->timezone())?->startOfDay()->utc()
            : null;
    }

    /**
     * End of the "to" day in UTC.
     */
    public function toInstant(): ?CarbonImmutable
    {
        return $this->filled('to')
            ? CarbonImmutable::createFromFormat('Y-m-d', $this->string('to')->toString(), $this->timezone())?->endOfDay()->utc()
            : null;
    }

    /**
     * @return array{from: string|null, to: string|null, actor_id: int|null, event: string|null}
     */
    public function filters(): array
    {
        return [
            'from' => $this->filled('from') ? $this->string('from')->toString() : null,
            'to' => $this->filled('to') ? $this->string('to')->toString() : null,
            'actor_id' => $this->filled('actor_id') ? $this->integer('actor_id') : null,
            'event' => $this->filled('event') ? $this->string('event')->toString() : null,
        ];
    }

    private function timezone(): string
    {
        return (string) config('regional.display_timezone', 'America/Lima');
    }
}
