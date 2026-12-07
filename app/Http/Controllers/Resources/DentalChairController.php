<?php

namespace App\Http\Controllers\Resources;

use App\Actions\Resources\SaveDentalChair;
use App\Http\Controllers\Controller;
use App\Http\Requests\Resources\SaveDentalChairRequest;
use App\Models\DentalChair;
use App\Models\DentalRoom;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class DentalChairController extends Controller
{
    public function store(SaveDentalChairRequest $request, DentalRoom $room, SaveDentalChair $saveDentalChair): RedirectResponse
    {
        $chair = $saveDentalChair->handle($request->user(), $room, null, $request->chairData());

        Inertia::flash('toast', ['type' => 'success', 'message' => "Sillón registrado: {$chair->name}."]);

        return to_route('rooms.show', $room);
    }

    public function update(SaveDentalChairRequest $request, DentalRoom $room, DentalChair $chair, SaveDentalChair $saveDentalChair): RedirectResponse
    {
        $saveDentalChair->handle($request->user(), $room, $chair, $request->chairData());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Sillón actualizado.']);

        return to_route('rooms.show', $room);
    }
}
