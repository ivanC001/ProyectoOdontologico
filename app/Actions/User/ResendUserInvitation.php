<?php

namespace App\Actions\User;

use App\Actions\Audit\RecordAuditEvent;
use App\Enums\AuditEvent;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Re-sends the invitation of a pending account (the previous link stops
 * working) and records it.
 */
class ResendUserInvitation
{
    public function __construct(
        private SendUserInvitation $sendUserInvitation,
        private RecordAuditEvent $recordAuditEvent,
    ) {}

    public function handle(User $admin, User $user): void
    {
        DB::transaction(fn () => $this->recordAuditEvent->handle($admin, AuditEvent::UserInvitationResent, $user));

        $this->sendUserInvitation->handle($user);
    }
}
