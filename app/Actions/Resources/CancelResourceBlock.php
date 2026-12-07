<?php

namespace App\Actions\Resources;

use App\Actions\Audit\RecordAuditEvent;
use App\Enums\AuditEvent;
use App\Models\ResourceBlock;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Cancels a block (it is kept for traceability and stops blocking).
 */
class CancelResourceBlock
{
    public function __construct(private RecordAuditEvent $audit) {}

    public function handle(User $actor, ResourceBlock $block): void
    {
        DB::transaction(function () use ($actor, $block): void {
            $block = ResourceBlock::query()->lockForUpdate()->findOrFail($block->id);

            if ($block->cancelled_at !== null) {
                throw new InvalidArgumentException('The block is already cancelled.');
            }

            $block->forceFill(['cancelled_at' => now(), 'cancelled_by' => $actor->id])->save();

            $resource = $block->room ?? $block->chair ?? $block->equipment;

            $this->audit->handle($actor, AuditEvent::ResourceBlockCancelled, $resource, [], ['block_id' => $block->id], $block->branch);
        });
    }
}
