<?php

namespace App\Http\Controllers;

use App\Http\Requests\SelectCurrentBranchRequest;
use App\Services\BranchAccess;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class CurrentBranchController extends Controller
{
    /**
     * Change the branch the user works in during this session.
     */
    public function update(SelectCurrentBranchRequest $request, BranchAccess $branchAccess): RedirectResponse
    {
        $branch = $request->branch();

        $branchAccess->select($request, $branch);

        Inertia::flash('toast', ['type' => 'success', 'message' => "Ahora trabajas en {$branch->name}."]);

        return back();
    }
}
