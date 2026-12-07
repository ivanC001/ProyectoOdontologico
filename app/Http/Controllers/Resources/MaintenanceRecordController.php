<?php

namespace App\Http\Controllers\Resources;

use App\Actions\Resources\RecordMaintenance;
use App\Http\Controllers\Controller;
use App\Http\Requests\Resources\RecordMaintenanceRequest;
use App\Models\DentalRoom;
use App\Models\Equipment;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class MaintenanceRecordController extends Controller
{
    /**
     * Maintenance of a chair of the room.
     */
    public function storeForRoom(RecordMaintenanceRequest $request, DentalRoom $room, RecordMaintenance $recordMaintenance): RedirectResponse
    {
        $recordMaintenance->handle($request->user(), $request->resource(), $request->maintenanceData());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Mantenimiento registrado.']);

        return to_route('rooms.show', $room);
    }

    public function storeForEquipment(RecordMaintenanceRequest $request, Equipment $equipment, RecordMaintenance $recordMaintenance): RedirectResponse
    {
        $recordMaintenance->handle($request->user(), $request->resource(), $request->maintenanceData());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Mantenimiento registrado.']);

        return to_route('equipment.show', $equipment);
    }
}
