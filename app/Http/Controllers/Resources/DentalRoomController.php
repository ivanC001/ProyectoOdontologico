<?php

namespace App\Http\Controllers\Resources;

use App\Actions\Resources\SaveDentalRoom;
use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Resources\Concerns\PresentsResourceHistory;
use App\Http\Requests\Resources\FilterResourcesRequest;
use App\Http\Requests\Resources\SaveDentalRoomRequest;
use App\Models\Branch;
use App\Models\DentalChair;
use App\Models\DentalRoom;
use App\Models\MaintenanceRecord;
use App\Models\ResourceBlock;
use App\Models\User;
use App\Services\BranchAccess;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class DentalRoomController extends Controller
{
    use PresentsResourceHistory;

    /**
     * Rooms of one branch (the session branch by default) with their
     * capacity (active chairs) and current blocks.
     */
    public function index(FilterResourcesRequest $request): Response
    {
        $branch = $request->selectedBranch();
        $status = $request->status();

        $rooms = DentalRoom::query()
            ->where('branch_id', $branch->id)
            ->when($status !== 'all', fn ($query) => $query->where('is_active', $status === 'active'))
            ->withCount([
                'chairs',
                'chairs as capacity' => fn ($query) => $query->where('is_active', true),
                'blocks as current_blocks_count' => fn ($query) => $query->whereNull('cancelled_at')->where('ends_at', '>', now()),
            ])
            ->orderByDesc('is_active')
            ->orderBy('code')
            ->get()
            ->map(fn (DentalRoom $room): array => [
                'id' => $room->id,
                'code' => $room->code,
                'name' => $room->name,
                'description' => $room->description,
                'is_active' => $room->is_active,
                'chairs_count' => (int) $room->getAttribute('chairs_count'),
                'capacity' => (int) $room->getAttribute('capacity'),
                'current_blocks_count' => (int) $room->getAttribute('current_blocks_count'),
            ]);

        return Inertia::render('rooms/index', [
            'rooms' => $rooms,
            'branches' => $request->viewableBranches()->map(fn (Branch $item): array => $item->only(['id', 'code', 'name']))->values(),
            'filters' => ['branch_id' => $branch->id, 'status' => $status],
            'canCreate' => $this->manageableBranches($request->user())->contains('id', $branch->id),
        ]);
    }

    public function create(Request $request): Response
    {
        Gate::authorize('create', DentalRoom::class);

        $current = app(BranchAccess::class)->current($request);

        return Inertia::render('rooms/form', [
            'room' => null,
            'branches' => $this->manageableBranches($request->user())->map(fn (Branch $item): array => $item->only(['id', 'code', 'name']))->values(),
            'defaultBranchId' => $current?->id,
            'chairs' => [],
            'blocks' => [],
            'maintenance' => [],
            'equipment' => [],
            'blockKinds' => $this->options(ResourceBlock::KINDS),
            'maintenanceKinds' => $this->options(MaintenanceRecord::KINDS),
            'canUpdate' => true,
        ]);
    }

    public function store(SaveDentalRoomRequest $request, SaveDentalRoom $saveDentalRoom): RedirectResponse
    {
        $room = $saveDentalRoom->handle($request->user(), $request->branch(), null, $request->roomData());

        Inertia::flash('toast', ['type' => 'success', 'message' => "Consultorio registrado: {$room->name}."]);

        return to_route('rooms.show', $room);
    }

    /**
     * Room detail: data, chairs, blocks of the room and its chairs, chair
     * maintenance and the equipment fixed in the room.
     */
    public function show(Request $request, DentalRoom $room): Response
    {
        Gate::authorize('view', $room);

        $room->load('branch:id,code,name');
        $chairs = $room->chairs()
            ->addSelect(['next_due_on' => MaintenanceRecord::nextDueSubquery('dental_chair_id', 'dental_chairs.id')])
            ->orderBy('code')
            ->get();
        $chairIds = $chairs->modelKeys();

        $blocks = ResourceBlock::query()
            ->with(['room:id,name', 'chair:id,name'])
            ->where(fn ($query) => $query->where('dental_room_id', $room->id)->orWhereIn('dental_chair_id', $chairIds))
            ->orderByDesc('starts_at')
            ->limit(50)
            ->get();

        $maintenance = MaintenanceRecord::query()
            ->with(['chair:id,name', 'author:id,name'])
            ->whereIn('dental_chair_id', $chairIds)
            ->orderByDesc('performed_on')
            ->orderByDesc('id')
            ->limit(50)
            ->get();

        return Inertia::render('rooms/form', [
            'room' => [
                ...$room->only(['id', 'code', 'name', 'description', 'is_active']),
                'branch' => $room->branch->only(['id', 'code', 'name']),
                'capacity' => $chairs->where('is_active', true)->count(),
            ],
            'branches' => [],
            'defaultBranchId' => null,
            'chairs' => array_values($chairs->map(fn (DentalChair $chair): array => [
                ...$chair->only(['id', 'code', 'name', 'notes', 'is_active']),
                'next_due_on' => $chair->getAttribute('next_due_on'),
            ])->all()),
            'blocks' => $this->blocksPayload($blocks),
            'maintenance' => $this->maintenancePayload($maintenance),
            'equipment' => $room->equipment()->orderBy('code')->get(['id', 'code', 'name', 'is_active']),
            'blockKinds' => $this->options(ResourceBlock::KINDS),
            'maintenanceKinds' => $this->options(MaintenanceRecord::KINDS),
            'canUpdate' => $request->user()->can('update', $room),
        ]);
    }

    public function update(SaveDentalRoomRequest $request, DentalRoom $room, SaveDentalRoom $saveDentalRoom): RedirectResponse
    {
        $saveDentalRoom->handle($request->user(), $room->branch, $room, $request->roomData());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Consultorio actualizado.']);

        return to_route('rooms.show', $room);
    }

    /**
     * @return Collection<int, Branch>
     */
    private function manageableBranches(User $user): Collection
    {
        return app(BranchAccess::class)->accessibleBranchesWith($user, Permission::ResourcesManage);
    }
}
