<?php

namespace App\Policies;

use App\Models\Employee;
use App\Models\User;
use App\Services\StaffAccess;

/**
 * Authorization for staff records (module 05) with the permissions of module
 * 04 (staff.*). Viewing needs the capability in at least one branch of the
 * employee; changing a record needs it in every branch of the employee.
 * Documents and commissions have independent permissions: managing staff
 * does not grant them.
 */
class EmployeePolicy
{
    public function __construct(private StaffAccess $access) {}

    public function viewAny(User $user): bool
    {
        return $this->access->has($user, 'view');
    }

    public function view(User $user, Employee $employee): bool
    {
        return $this->access->reaches($user, $employee, 'view');
    }

    public function create(User $user): bool
    {
        return $this->access->has($user, 'manage');
    }

    public function update(User $user, Employee $employee): bool
    {
        return $this->view($user, $employee) && $this->access->covers($user, $employee, 'manage');
    }

    public function changeStatus(User $user, Employee $employee): bool
    {
        return $this->update($user, $employee);
    }

    public function viewDocuments(User $user, Employee $employee): bool
    {
        return $this->view($user, $employee) && $this->access->reaches($user, $employee, 'documents.view');
    }

    public function manageDocuments(User $user, Employee $employee): bool
    {
        return $this->view($user, $employee) && $this->access->covers($user, $employee, 'documents.manage');
    }

    public function viewCommissions(User $user, Employee $employee): bool
    {
        return $this->view($user, $employee) && $this->access->reaches($user, $employee, 'commissions.view');
    }

    public function manageCommissions(User $user, Employee $employee): bool
    {
        return $this->view($user, $employee) && $this->access->covers($user, $employee, 'commissions.manage');
    }
}
