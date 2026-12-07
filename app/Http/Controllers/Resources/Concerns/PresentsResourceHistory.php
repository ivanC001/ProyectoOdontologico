<?php

namespace App\Http\Controllers\Resources\Concerns;

use App\Models\MaintenanceRecord;
use App\Models\ResourceBlock;
use Illuminate\Support\Collection;

/**
 * Shapes blocks and maintenance records for the rooms and equipment pages.
 */
trait PresentsResourceHistory
{
    /**
     * @param  iterable<ResourceBlock>  $blocks
     * @return list<array<string, mixed>>
     */
    protected function blocksPayload(iterable $blocks): array
    {
        $now = now();

        return array_values(Collection::make($blocks)->map(fn (ResourceBlock $block): array => [
            'id' => $block->id,
            'target' => match (true) {
                $block->dental_chair_id !== null => ['type' => 'chair', 'label' => $block->chair->name],
                $block->dental_room_id !== null => ['type' => 'room', 'label' => $block->room->name],
                default => ['type' => 'equipment', 'label' => $block->equipment->name],
            },
            'kind' => $block->kind,
            'kind_label' => ResourceBlock::KINDS[$block->kind] ?? $block->kind,
            'starts_at' => $block->starts_at->toIso8601String(),
            'ends_at' => $block->ends_at->toIso8601String(),
            'reason' => $block->reason,
            'cancelled_at' => $block->cancelled_at?->toIso8601String(),
            'is_current' => $block->cancelled_at === null && $block->ends_at > $now,
        ])->all());
    }

    /**
     * @param  iterable<MaintenanceRecord>  $records
     * @return list<array<string, mixed>>
     */
    protected function maintenancePayload(iterable $records): array
    {
        return array_values(Collection::make($records)->map(fn (MaintenanceRecord $record): array => [
            'id' => $record->id,
            'target' => $record->dental_chair_id !== null ? $record->chair->name : $record->equipment->name,
            'kind' => $record->kind,
            'kind_label' => MaintenanceRecord::KINDS[$record->kind] ?? $record->kind,
            'performed_on' => $record->performed_on->toDateString(),
            'description' => $record->description,
            'provider' => $record->provider,
            'cost' => $record->cost,
            'next_due_on' => $record->next_due_on?->toDateString(),
            'author' => $record->author?->name,
        ])->all());
    }

    /**
     * @param  array<string, string>  $kinds
     * @return list<array{value: string, label: string}>
     */
    protected function options(array $kinds): array
    {
        return array_map(fn (string $value, string $label): array => ['value' => $value, 'label' => $label], array_keys($kinds), $kinds);
    }
}
