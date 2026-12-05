<?php

namespace App\Http\Controllers\Branch;

use App\Actions\Branch\CopyBranchSchedule;
use App\Http\Controllers\Controller;
use App\Http\Requests\Branch\CopyBranchScheduleRequest;
use App\Models\Branch;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class BranchScheduleCopyController extends Controller
{
    public function store(CopyBranchScheduleRequest $request, Branch $branch, CopyBranchSchedule $copyBranchSchedule): RedirectResponse
    {
        $source = $request->sourceBranch();

        $copyBranchSchedule->handle($request->user(), $branch, $source);

        Inertia::flash('toast', ['type' => 'success', 'message' => "Horario copiado desde {$source->name}."]);

        return to_route('branches.show', $branch);
    }
}
