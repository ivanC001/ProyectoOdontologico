<?php

namespace App\Http\Requests\Patients\Concerns;

use App\Enums\Permission;
use App\Models\Branch;
use App\Services\BranchAccess;
use Closure;
use Illuminate\Validation\Validator;
use RuntimeException;

/**
 * Changes to patients are recorded against the session branch
 * (BranchAccess::current()), where the user must hold patients.manage: a
 * receptionist assigned to Central registers patients from Central even if
 * the registry is shared by every branch.
 */
trait ResolvesPatientBranch
{
    /**
     * Validation hook that reports a session branch without permission.
     *
     * @return Closure(Validator): void
     */
    protected function operationBranchRule(): Closure
    {
        return function (Validator $validator): void {
            if ($this->resolveOperationBranch() === null) {
                $validator->errors()->add('branch', 'Tu sucursal activa no permite registrar ni editar pacientes. Cambia de sucursal en la cabecera.');
            }
        };
    }

    /**
     * The session branch, already validated by operationBranchRule().
     */
    public function operationBranch(): Branch
    {
        return $this->resolveOperationBranch()
            ?? throw new RuntimeException('The operation branch must be validated first.');
    }

    private function resolveOperationBranch(): ?Branch
    {
        $branch = app(BranchAccess::class)->current($this);

        return $branch !== null && $this->user()?->hasPermission(Permission::PatientsManage, $branch)
            ? $branch
            : null;
    }
}
