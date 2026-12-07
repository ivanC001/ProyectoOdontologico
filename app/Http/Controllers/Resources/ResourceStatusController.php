<?php

namespace App\Http\Controllers\Resources;

use App\Actions\Resources\ChangeResourceStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Resources\UpdateResourceStatusRequest;
use App\Models\DentalChair;
use App\Models\DentalRoom;
use App\Models\Equipment;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

/**
 * Activate or deactivate rooms, chairs and equipment.
 */
class ResourceStatusController extends Controller
{
    public function room(UpdateResourceStatusRequest $request, DentalRoom $room, ChangeResourceStatus $changeStatus): RedirectResponse
    {
        $changeStatus->handle($request->user(), $room, $request->boolean('is_active'));
        $this->toast($request->boolean('is_active'), 'Consultorio');

        return to_route('rooms.show', $room);
    }

    public function chair(UpdateResourceStatusRequest $request, DentalRoom $room, DentalChair $chair, ChangeResourceStatus $changeStatus): RedirectResponse
    {
        $changeStatus->handle($request->user(), $chair, $request->boolean('is_active'));
        $this->toast($request->boolean('is_active'), 'Sillón');

        return to_route('rooms.show', $room);
    }

    public function equipment(UpdateResourceStatusRequest $request, Equipment $equipment, ChangeResourceStatus $changeStatus): RedirectResponse
    {
        $changeStatus->handle($request->user(), $equipment, $request->boolean('is_active'));
        $this->toast($request->boolean('is_active'), 'Equipo');

        return to_route('equipment.show', $equipment);
    }

    private function toast(bool $active, string $label): void
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $active ? "{$label} activado." : "{$label} desactivado."]);
    }
}
