<?php

namespace App\Http\Controllers\Resources;

use App\Actions\Resources\SaveEquipment;
use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Resources\Concerns\PresentsResourceHistory;
use App\Http\Requests\Resources\FilterResourcesRequest;
use App\Http\Requests\Resources\SaveEquipmentRequest;
use App\Models\Branch;
use App\Models\DentalRoom;
use App\Models\Equipment;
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

class EquipmentController extends Controller
{
    use PresentsResourceHistory;

    /**
     * Equipment of one branch (the session branch by default).
     */
    public function index(FilterResourcesRequest $request): Response
    {
        $branch = $request->selectedBranch();
        $status = $request->status();

        $equipment = Equipment::query()
            ->with('room:id,name')
            ->addSelect(['next_due_on' => MaintenanceRecord::nextDueSubquery('equipment_id', 'equipment.id')])
            ->where('branch_id', $branch->id)
            ->when($status !== 'all', fn ($query) => $query->where('is_active', $status === 'active'))
            ->orderByDesc('is_active')
            ->orderBy('code')
            ->get()
            ->map(fn (Equipment $item): array => [
                ...$item->only(['id', 'code', 'name', 'kind', 'serial_number', 'is_reservable', 'is_active']),
                'kind_label' => Equipment::KINDS[$item->kind] ?? $item->kind,
                'room' => $item->room?->name,
                'next_due_on' => $item->getAttribute('next_due_on'),
            ]);

        return Inertia::render('equipment/index', [
            'equipment' => $equipment,
            'branches' => $request->viewableBranches()->map(fn (Branch $item): array => $item->only(['id', 'code', 'name']))->values(),
            'filters' => ['branch_id' => $branch->id, 'status' => $status],
            'canCreate' => $this->manageableBranches($request->user())->contains('id', $branch->id),
        ]);
    }

    public function create(Request $request): Response
    {
        Gate::authorize('create', Equipment::class);

        $branches = $this->manageableBranches($request->user());

        return Inertia::render('equipment/form', [
            'equipment' => null,
            'branches' => $branches->map(fn (Branch $item): array => $item->only(['id', 'code', 'name']))->values(),
            'defaultBranchId' => app(BranchAccess::class)->current($request)?->id,
            'rooms' => $this->roomOptions($branches->modelKeys()),
            'kinds' => $this->options(Equipment::KINDS),
            'blocks' => [],
            'maintenance' => [],
            'blockKinds' => $this->options(ResourceBlock::KINDS),
            'maintenanceKinds' => $this->options(MaintenanceRecord::KINDS),
            'canUpdate' => true,
        ]);
    }

    public function store(SaveEquipmentRequest $request, SaveEquipment $saveEquipment): RedirectResponse
    {
        $equipment = $saveEquipment->handle($request->user(), $request->branch(), null, $request->equipmentData());

        Inertia::flash('toast', ['type' => 'success', 'message' => "Equipo registrado: {$equipment->name}."]);

        return to_route('equipment.show', $equipment);
    }

    public function show(Request $request, Equipment $equipment): Response
    {
        Gate::authorize('view', $equipment);

        $equipment->load(['branch:id,code,name', 'room:id,name']);

        return Inertia::render('equipment/form', [
            'equipment' => [
                ...$equipment->only(['id', 'code', 'name', 'kind', 'serial_number', 'is_reservable', 'is_active', 'notes', 'dental_room_id']),
                'kind_label' => Equipment::KINDS[$equipment->kind] ?? $equipment->kind,
                'branch' => $equipment->branch->only(['id', 'code', 'name']),
                'room' => $equipment->room?->name,
            ],
            'branches' => [],
            'defaultBranchId' => null,
            'rooms' => $this->roomOptions([$equipment->branch_id]),
            'kinds' => $this->options(Equipment::KINDS),
            'blocks' => $this->blocksPayload($equipment->blocks()->with('equipment:id,name')->orderByDesc('starts_at')->limit(50)->get()),
            'maintenance' => $this->maintenancePayload($equipment->maintenanceRecords()->with(['equipment:id,name', 'author:id,name'])->orderByDesc('performed_on')->orderByDesc('id')->limit(50)->get()),
            'blockKinds' => $this->options(ResourceBlock::KINDS),
            'maintenanceKinds' => $this->options(MaintenanceRecord::KINDS),
            'canUpdate' => $request->user()->can('update', $equipment),
        ]);
    }

    public function update(SaveEquipmentRequest $request, Equipment $equipment, SaveEquipment $saveEquipment): RedirectResponse
    {
        $saveEquipment->handle($request->user(), $equipment->branch, $equipment, $request->equipmentData());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Equipo actualizado.']);

        return to_route('equipment.show', $equipment);
    }

    /**
     * Active rooms of the given branches (the form filters them by branch).
     *
     * @param  array<int, int|string>  $branchIds
     * @return list<array{id: int, branch_id: int, code: string, name: string}>
     */
    private function roomOptions(array $branchIds): array
    {
        return array_values(DentalRoom::query()
            ->whereIn('branch_id', $branchIds)
            ->where('is_active', true)
            ->orderBy('code')
            ->get(['id', 'branch_id', 'code', 'name'])
            ->map(fn (DentalRoom $room): array => $room->only(['id', 'branch_id', 'code', 'name']))
            ->all());
    }

    /**
     * @return Collection<int, Branch>
     */
    private function manageableBranches(User $user): Collection
    {
        return app(BranchAccess::class)->accessibleBranchesWith($user, Permission::ResourcesManage);
    }
}
