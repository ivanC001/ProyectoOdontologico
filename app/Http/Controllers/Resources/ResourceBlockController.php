<?php

namespace App\Http\Controllers\Resources;

use App\Actions\Resources\CancelResourceBlock;
use App\Actions\Resources\CreateResourceBlock;
use App\Http\Controllers\Controller;
use App\Http\Requests\Resources\CancelResourceBlockRequest;
use App\Http\Requests\Resources\StoreResourceBlockRequest;
use App\Models\DentalRoom;
use App\Models\Equipment;
use App\Models\ResourceBlock;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class ResourceBlockController extends Controller
{
    public function storeForRoom(StoreResourceBlockRequest $request, DentalRoom $room, CreateResourceBlock $createBlock): RedirectResponse
    {
        $this->create($request, $createBlock);

        return to_route('rooms.show', $room);
    }

    public function storeForEquipment(StoreResourceBlockRequest $request, Equipment $equipment, CreateResourceBlock $createBlock): RedirectResponse
    {
        $this->create($request, $createBlock);

        return to_route('equipment.show', $equipment);
    }

    public function cancel(CancelResourceBlockRequest $request, ResourceBlock $block, CancelResourceBlock $cancelBlock): RedirectResponse
    {
        $cancelBlock->handle($request->user(), $block);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Bloqueo cancelado.']);

        return back();
    }

    private function create(StoreResourceBlockRequest $request, CreateResourceBlock $createBlock): void
    {
        $createBlock->handle(
            $request->user(),
            $request->resource(),
            $request->string('kind')->toString(),
            $request->startsAt(),
            $request->endsAt(),
            $request->filled('reason') ? $request->string('reason')->toString() : null,
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Bloqueo registrado.']);
    }
}
