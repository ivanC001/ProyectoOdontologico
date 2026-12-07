<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\DentalChair;
use App\Models\DentalRoom;
use App\Models\Equipment;
use Carbon\CarbonImmutable;

/**
 * Availability rule of rooms, chairs and equipment for the future agenda
 * (module 08). Callers authorize the user and the branch first.
 *
 * A resource is available in [$start, $end) when it (and its room) is
 * active, its branch is active and open for the whole period (same local
 * day, inside the effective business hours) and no active block of the
 * resource or of its room overlaps the period. Equipment must also be
 * reservable.
 */
class ResourceAvailability
{
    public function isRoomAvailable(DentalRoom $room, CarbonImmutable $start, CarbonImmutable $end): bool
    {
        $room = DentalRoom::query()->with('branch')->find($room->id);

        return $room !== null
            && $room->is_active
            && $this->insideBranchHours($room->branch, $start, $end)
            && ! $room->blocks()->overlapping($start, $end)->exists();
    }

    public function isChairAvailable(DentalChair $chair, CarbonImmutable $start, CarbonImmutable $end): bool
    {
        $chair = DentalChair::query()->with('room')->find($chair->id);

        return $chair !== null
            && $chair->is_active
            && $this->isRoomAvailable($chair->room, $start, $end)
            && ! $chair->blocks()->overlapping($start, $end)->exists();
    }

    public function isEquipmentAvailable(Equipment $equipment, CarbonImmutable $start, CarbonImmutable $end): bool
    {
        $equipment = Equipment::query()->with(['branch', 'room'])->find($equipment->id);

        if ($equipment === null || ! $equipment->is_active || ! $equipment->is_reservable) {
            return false;
        }

        // Equipment fixed in a room follows the room (inactive or blocked).
        if ($equipment->room !== null && ! $this->isRoomAvailable($equipment->room, $start, $end)) {
            return false;
        }

        return $this->insideBranchHours($equipment->branch, $start, $end)
            && ! $equipment->blocks()->overlapping($start, $end)->exists();
    }

    private function insideBranchHours(Branch $branch, CarbonImmutable $start, CarbonImmutable $end): bool
    {
        if (! $branch->is_active || $end <= $start) {
            return false;
        }

        $timezone = (string) config('regional.display_timezone');
        $localStart = $start->setTimezone($timezone);
        $localEnd = $end->setTimezone($timezone);

        if (! $localStart->isSameDay($localEnd)) {
            return false;
        }

        $weekday = $localStart->dayOfWeekIso;
        $opening = $localStart->format('H:i:s');
        $closing = $localEnd->format('H:i:s');

        return $branch->effectiveBusinessHours()->contains(fn ($hour): bool => $hour->weekday === $weekday
            && $hour->opens_at <= $opening
            && $hour->closes_at >= $closing);
    }
}
