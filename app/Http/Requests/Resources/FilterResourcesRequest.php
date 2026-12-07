<?php

namespace App\Http\Requests\Resources;

use App\Enums\Permission;
use App\Models\Branch;
use App\Models\DentalRoom;
use App\Services\BranchAccess;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Filters of the rooms and equipment lists: a branch where the user can see
 * resources (by default the session branch, or the first allowed one) and
 * the status.
 */
class FilterResourcesRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Rooms and equipment share the same permissions.
        return $this->user()?->can('viewAny', DentalRoom::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'branch_id' => ['nullable', 'integer', Rule::in($this->viewableBranches()->modelKeys())],
            'status' => ['nullable', Rule::in(['all', 'active', 'inactive'])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'branch_id.in' => 'No puedes ver los recursos de esa sucursal.',
        ];
    }

    /**
     * @return Collection<int, Branch>
     */
    public function viewableBranches(): Collection
    {
        return app(BranchAccess::class)->accessibleBranchesWith($this->user(), Permission::ResourcesView, Permission::ResourcesManage);
    }

    /**
     * The selected branch: the requested one, the session branch when
     * allowed, or the first allowed branch.
     */
    public function selectedBranch(): Branch
    {
        $allowed = $this->viewableBranches();

        if ($this->filled('branch_id')) {
            return $allowed->firstWhere('id', $this->integer('branch_id'));
        }

        $current = app(BranchAccess::class)->current($this);

        return ($current !== null ? $allowed->firstWhere('id', $current->id) : null) ?? $allowed->firstOrFail();
    }

    public function status(): string
    {
        return $this->string('status', 'all')->toString() ?: 'all';
    }
}
