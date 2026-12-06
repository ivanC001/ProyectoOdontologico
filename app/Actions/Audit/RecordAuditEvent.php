<?php

namespace App\Actions\Audit;

use App\Enums\AuditEvent;
use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Str;

/**
 * Writes an entry to the append-only audit log (ADR 0010).
 *
 * - Call it inside the transaction of the change it records, so a failed
 *   change leaves no entry.
 * - $actor is null for console operations.
 * - $branch is the branch the event AFFECTS (not the actor's session
 *   branch); operational modules will pass BranchAccess::current().
 * - $old/$new must only contain whitelisted attributes (see changes()):
 *   never passwords, tokens or secrets.
 * - IP, user agent and request id come from Laravel's Context (set by the
 *   AssignRequestId middleware); they are null outside HTTP requests.
 */
class RecordAuditEvent
{
    /**
     * @param  array<string, mixed>  $old
     * @param  array<string, mixed>  $new
     */
    public function handle(
        ?User $actor,
        AuditEvent $event,
        ?Model $subject = null,
        array $old = [],
        array $new = [],
        ?Branch $branch = null,
    ): AuditLog {
        $userAgent = Context::getHidden('user_agent');

        $log = new AuditLog;
        $log->forceFill([
            'occurred_at' => now(),
            'actor_id' => $actor?->id,
            'branch_id' => $branch?->id,
            'event' => $event,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'old_values' => $old === [] ? null : $old,
            'new_values' => $new === [] ? null : $new,
            'ip' => Context::getHidden('ip'),
            'user_agent' => is_string($userAgent) ? Str::limit($userAgent, 252) : null,
            'request_id' => Context::get('request_id'),
        ])->save();

        return $log;
    }

    /**
     * Old and new values of the whitelisted attributes changed by the last
     * save() of an existing model.
     *
     * @param  list<string>  $attributes
     * @return array{0: array<string, mixed>, 1: array<string, mixed>}
     */
    public static function changes(Model $model, array $attributes): array
    {
        $new = array_intersect_key($model->getChanges(), array_flip($attributes));
        $old = array_intersect_key($model->getPrevious(), $new);

        return [$old, $new];
    }
}
