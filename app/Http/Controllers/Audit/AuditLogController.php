<?php

namespace App\Http\Controllers\Audit;

use App\Enums\AuditEvent;
use App\Http\Controllers\Controller;
use App\Http\Requests\Audit\IndexAuditLogRequest;
use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\Clinic;
use App\Models\DentalChair;
use App\Models\DentalRoom;
use App\Models\Employee;
use App\Models\Equipment;
use App\Models\Patient;
use App\Models\Role;
use App\Models\Specialty;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Inertia\Inertia;
use Inertia\Response;

class AuditLogController extends Controller
{
    /**
     * Read-only audit log, newest first, 50 entries per page. Cursor
     * pagination: no COUNT over an append-only table that only grows.
     */
    public function index(IndexAuditLogRequest $request): Response
    {
        $entries = AuditLog::query()
            ->with(['actor:id,name,email', 'branch:id,code,name', 'subject'])
            ->when($request->fromInstant(), fn ($query, $from) => $query->where('occurred_at', '>=', $from))
            ->when($request->toInstant(), fn ($query, $to) => $query->where('occurred_at', '<=', $to))
            ->when($request->filters()['actor_id'], fn ($query, $actorId) => $query->where('actor_id', $actorId))
            ->when($request->filters()['event'], fn ($query, $event) => $query->where('event', $event))
            ->orderByDesc('id')
            ->cursorPaginate(50)
            ->withQueryString()
            ->through(fn (AuditLog $log): array => [
                'id' => $log->id,
                'occurred_at' => $log->occurred_at->toIso8601String(),
                'event' => $log->event->value,
                'event_label' => $log->event->label(),
                'actor' => $log->actor?->only(['id', 'name', 'email']),
                'branch' => $log->branch?->only(['id', 'code', 'name']),
                'subject' => $log->subject_type === null ? null : [
                    'type' => $log->subject_type,
                    'id' => $log->subject_id,
                    'label' => $this->subjectLabel($log->subject),
                ],
                'old_values' => $log->old_values,
                'new_values' => $log->new_values,
                'ip' => $log->ip,
                'user_agent' => $log->user_agent,
                'request_id' => $log->request_id,
            ]);

        return Inertia::render('audit/index', [
            'entries' => $entries,
            'filters' => $request->filters(),
            'eventOptions' => AuditEvent::options(),
            'actorOptions' => User::query()->orderBy('name')->get(['id', 'name', 'email']),
        ]);
    }

    /**
     * Readable name of the audited record (null when it no longer exists,
     * e.g. a deleted role).
     */
    private function subjectLabel(?Model $subject): ?string
    {
        return match (true) {
            $subject instanceof User, $subject instanceof Branch, $subject instanceof Role,
            $subject instanceof Employee, $subject instanceof Specialty,
            $subject instanceof DentalRoom, $subject instanceof DentalChair, $subject instanceof Equipment => $subject->name,
            $subject instanceof Clinic => $subject->trade_name,
            // The code, not the name: the audit viewer is open to roles
            // without patient permissions.
            $subject instanceof Patient => $subject->code,
            default => null,
        };
    }
}
