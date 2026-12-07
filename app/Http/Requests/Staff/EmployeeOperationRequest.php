<?php

namespace App\Http\Requests\Staff;

use App\Models\Employee;
use Illuminate\Foundation\Http\FormRequest;

abstract class EmployeeOperationRequest extends FormRequest
{
    protected string $ability = 'update';

    public function employee(): Employee
    {
        $employee = $this->route('employee');
        abort_unless($employee instanceof Employee, 404);

        return $employee;
    }

    public function authorize(): bool
    {
        return $this->user()->can($this->ability, $this->employee());
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['is_active' => 'estado', 'schedule' => 'horario', 'schedule.*.weekday' => 'día', 'schedule.*.opens_at' => 'hora de inicio', 'schedule.*.closes_at' => 'hora de fin', 'kind' => 'tipo de ausencia', 'starts_at_local' => 'inicio de la ausencia', 'ends_at_local' => 'fin de la ausencia', 'reason' => 'motivo', 'title' => 'título', 'document' => 'archivo', 'percentage' => 'porcentaje', 'starts_on' => 'inicio de vigencia', 'ends_on' => 'fin de vigencia'];
    }
}
