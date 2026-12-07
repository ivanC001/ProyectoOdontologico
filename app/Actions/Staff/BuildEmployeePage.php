<?php

namespace App\Actions\Staff;

use App\Models\Branch;
use App\Models\Employee;
use App\Models\Specialty;
use App\Models\User;
use App\Services\BranchAccess;
use Illuminate\Http\Request;

class BuildEmployeePage
{
    public function __construct(private BranchAccess $branches) {}

    /** @return array<string, mixed> */
    public function handle(Request $request, ?Employee $employee): array
    {
        $user = $request->user();
        $current = $this->branches->current($request);
        $employee?->load(['professional.specialties', 'branches']);
        $professional = $employee?->professional;
        $canUpdate = $employee ? $user->can('update', $employee) : $user->can('create', Employee::class);
        $canViewDocuments = $employee && $user->can('viewDocuments', $employee);
        $canViewCommissions = $employee && $user->can('viewCommissions', $employee);
        $accessibleIds = $this->branches->accessibleBranches($user)->modelKeys();
        $branchChoices = Branch::query()->when(! $user->all_branches, fn ($query) => $query->whereIn('id', $accessibleIds))->orderBy('name')->get(['id', 'name', 'is_active']);
        $specialtyIds = $professional?->specialties->modelKeys() ?? [];
        $assigned = $employee && $current && $employee->branches->contains('id', $current->id);

        return [
            'employeeData' => $employee ? [
                ...$employee->only(['id', 'name', 'document_type', 'document_number', 'job_title', 'email', 'phone', 'user_id', 'is_active']),
                'hired_on' => $employee->hired_on?->toDateString(),
                'ended_on' => $employee->ended_on?->toDateString(),
                'branch_ids' => $user->all_branches ? $employee->branches->modelKeys() : $employee->branches->whereIn('id', $accessibleIds)->modelKeys(),
                'professional' => $professional ? ['id' => $professional->id, 'cop_number' => $professional->cop_number, 'specialty_ids' => $specialtyIds] : null,
            ] : null,
            'branches' => $branchChoices->map(fn ($branch) => ['id' => $branch->id, 'name' => $branch->name, 'isActive' => $branch->is_active])->all(),
            'specialties' => Specialty::query()->where('is_active', true)->orWhereIn('id', $specialtyIds)->orderBy('name')->get()->map(fn ($specialty) => ['id' => $specialty->id, 'name' => $specialty->name, 'isActive' => $specialty->is_active])->all(),
            'canLinkAccount' => $user->can('viewAny', User::class),
            'accountChoices' => $user->can('viewAny', User::class) ? User::query()->orderBy('name')->get(['id', 'name', 'email'])->toArray() : [],
            'canUpdate' => $canUpdate,
            'canChangeStatus' => $employee && $user->can('changeStatus', $employee),
            'canManageDocuments' => $employee && $assigned && $user->can('manageDocuments', $employee),
            'canManageCommissions' => $professional && $assigned && $user->can('manageCommissions', $employee),
            'canViewDocuments' => $canViewDocuments,
            'canViewCommissions' => $canViewCommissions,
            'canManageAvailability' => $employee && $assigned && $canUpdate,
            'schedule' => $professional && $current ? $professional->schedules()->where('branch_id', $current->id)->orderBy('weekday')->orderBy('opens_at')->get()->map(fn ($interval) => ['weekday' => $interval->weekday, 'opens_at' => substr($interval->opens_at, 0, 5), 'closes_at' => substr($interval->closes_at, 0, 5)])->all() : [],
            'absences' => $employee ? $employee->absences()->orderByDesc('starts_at')->get()->map(fn ($absence) => ['id' => $absence->id, 'kind' => $absence->kind, 'starts_at' => $absence->starts_at->toIso8601String(), 'ends_at' => $absence->ends_at->toIso8601String(), 'reason' => $canUpdate ? $absence->reason : null, 'cancelled_at' => $absence->cancelled_at?->toIso8601String()])->all() : [],
            'documents' => $canViewDocuments ? $employee->documents()->orderByDesc('id')->get()->map(fn ($document) => $document->only(['id', 'title', 'mime_type', 'size', 'created_at', 'archived_at']))->all() : [],
            'commissions' => $canViewCommissions && $professional ? $professional->commissions()->when(! $user->all_branches, fn ($query) => $query->whereIn('branch_id', $accessibleIds))->orderByDesc('starts_on')->get()->map(fn ($commission) => ['id' => $commission->id, 'branch_id' => $commission->branch_id, 'percentage' => $commission->percentage, 'starts_on' => $commission->starts_on->toDateString(), 'ends_on' => $commission->ends_on?->toDateString()])->all() : [],
        ];
    }
}
