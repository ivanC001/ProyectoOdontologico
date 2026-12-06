<?php

namespace App\Console\Commands;

use App\Actions\Audit\RecordAuditEvent;
use App\Enums\AuditEvent;
use App\Models\Branch;
use App\Models\Role;
use App\Models\RoleAssignment;
use App\Models\User;
use App\Services\BranchAccess;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

use function Laravel\Prompts\confirm;

/**
 * Assigns a role from the console: the way to appoint the first owner of a
 * new installation and to recover if no active owner is left.
 *
 * It deliberately skips the anti-escalation rule (shell access to the
 * server is the root of trust) and is audited without an actor.
 */
class AssignUserRole extends Command
{
    /**
     * @var string
     */
    protected $signature = 'app:assign-role
        {email : Correo electrónico de la cuenta}
        {role : Clave del rol (por ejemplo, owner)}
        {--branch= : Código de la sucursal, para asignarlo solo en ella}';

    /**
     * @var string
     */
    protected $description = 'Asigna un rol a una cuenta del personal (primer propietario o recuperación)';

    public function handle(RecordAuditEvent $recordAuditEvent, BranchAccess $branchAccess): int
    {
        $user = User::query()->whereRaw('lower(email) = ?', [Str::lower((string) $this->argument('email'))])->first();

        if ($user === null) {
            $this->components->error('No existe una cuenta con ese correo electrónico.');

            return self::FAILURE;
        }

        $role = Role::query()->where('key', (string) $this->argument('role'))->first();

        if ($role === null) {
            $keys = Role::query()->whereNotNull('key')->orderBy('id')->pluck('key')->implode(', ');
            $this->components->error("No existe el rol indicado. Claves válidas: {$keys}.");

            return self::FAILURE;
        }

        $branch = null;

        if (filled($this->option('branch'))) {
            $branch = Branch::query()->where('code', Str::upper((string) $this->option('branch')))->first();

            if ($branch === null || ! $branch->is_active || ! $branchAccess->canAccess($user, $branch)) {
                $this->components->error('La sucursal no existe, está inactiva o la cuenta no tiene acceso a ella.');

                return self::FAILURE;
            }
        }

        $exists = $user->roleAssignments()
            ->where('role_id', $role->id)
            ->when($branch === null, fn ($query) => $query->whereNull('branch_id'), fn ($query) => $query->where('branch_id', $branch?->id))
            ->exists();

        if ($exists) {
            $this->components->info("{$user->email} ya tiene el rol {$role->name} con ese alcance.");

            return self::SUCCESS;
        }

        if ($this->laravel->isProduction() && ! confirm(
            label: "Estás en PRODUCCIÓN. ¿Asignar el rol {$role->name} a {$user->email}?",
            default: false,
        )) {
            $this->components->warn('Operación cancelada.');

            return self::FAILURE;
        }

        DB::transaction(function () use ($user, $role, $branch, $recordAuditEvent): void {
            $assignment = new RoleAssignment;
            $assignment->forceFill([
                'user_id' => $user->id,
                'role_id' => $role->id,
                'branch_id' => $branch?->id,
            ])->save();

            $recordAuditEvent->handle(null, AuditEvent::RoleAssigned, $user, [], [
                'role_id' => $role->id,
                'role' => $role->name,
                'scope' => $branch === null ? 'global' : 'branch',
            ], $branch);
        });

        $scope = $branch === null ? 'en todas las sucursales' : "en {$branch->name}";
        $this->components->info("Rol {$role->name} asignado a {$user->email} {$scope}.");

        if (! $user->canExercisePermissions()) {
            $this->components->warn('La cuenta está inactiva o su correo no está verificado: el rol no tendrá efecto hasta que lo esté.');
        }

        return self::SUCCESS;
    }
}
