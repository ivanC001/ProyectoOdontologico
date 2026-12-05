<?php

namespace App\Http\Controllers\Branch;

use App\Actions\Branch\ChangeBranchStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Branch\UpdateBranchStatusRequest;
use App\Models\Branch;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class BranchStatusController extends Controller
{
    public function update(UpdateBranchStatusRequest $request, Branch $branch, ChangeBranchStatus $changeBranchStatus): RedirectResponse
    {
        $active = $request->boolean('is_active');

        $changeBranchStatus->handle($request->user(), $branch, $active);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $active ? 'Sucursal activada.' : 'Sucursal desactivada.',
        ]);

        return to_route('branches.show', $branch);
    }
}
