<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Patient;
use App\Models\User;
use App\Services\BranchAccess;

/**
 * Patients (module 07, ADR 0013). The registry is shared by every branch:
 * holding the permission in at least one accessible branch reaches every
 * patient. Changes are recorded against the session branch, where the user
 * must hold patients.manage (checked by the Form Requests). Merging needs a
 * GLOBAL patients.merge. Deny by default; merged records are read only.
 */
class PatientPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->holdsAnywhere($user, Permission::PatientsView, Permission::PatientsManage);
    }

    public function view(User $user, Patient $patient): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->holdsAnywhere($user, Permission::PatientsManage);
    }

    /**
     * Edit the patient and its documents, contacts, representatives, photo
     * and preferences.
     */
    public function update(User $user, Patient $patient): bool
    {
        return ! $patient->isMerged() && $this->create($user);
    }

    /**
     * Merge a duplicate into this patient (or this patient into another).
     */
    public function merge(User $user, Patient $patient): bool
    {
        return ! $patient->isMerged()
            && $user->hasPermission(Permission::PatientsMerge)
            && $this->viewAny($user);
    }

    private function holdsAnywhere(User $user, Permission ...$permissions): bool
    {
        return app(BranchAccess::class)->accessibleBranchesWith($user, ...$permissions)->isNotEmpty();
    }
}
