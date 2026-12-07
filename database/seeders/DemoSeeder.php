<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\BusinessHour;
use App\Models\Clinic;
use App\Models\Employee;
use App\Models\Professional;
use App\Models\Role;
use App\Models\RoleAssignment;
use App\Models\Specialty;
use App\Models\User;
use App\Rules\Ruc;
use DateTimeInterface;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Fictitious data to preview and develop the interface (clinic, branches,
 * schedules and staff accounts). Development only: it refuses to run outside
 * the local and testing environments and on a database that already has a
 * clinic, branches or demo accounts.
 *
 * There are no fixed passwords in the repository: the demo accounts share a
 * random password generated on each run and printed once in the console.
 */
class DemoSeeder extends Seeder
{
    use WithoutModelEvents;

    public const EMAIL_DOMAIN = 'demo.test';

    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('Los datos de demostración solo pueden cargarse en los entornos local o testing.');
        }

        if (Clinic::query()->exists()
            || Branch::query()->exists()
            || User::query()->where('email', 'like', '%@'.self::EMAIL_DOMAIN)->exists()) {
            throw new RuntimeException('La base ya tiene clínica, sucursales o cuentas de demostración. Los datos de demostración solo se cargan sobre una base vacía.');
        }

        // Letters and digits only, so it can be copied from the console safely.
        $password = Str::password(20, symbols: false);

        $accounts = DB::transaction(function () use ($password): array {
            $this->createClinic();
            [$central, $miraflores, $norte] = $this->createBranches();
            $accounts = $this->createUsers($password, $central, $miraflores, $norte);
            $this->createStaff($central, $miraflores);

            return $accounts;
        });

        $this->report($password, $accounts);
    }

    private function createClinic(): void
    {
        // Obviously fictitious RUC with a valid check digit.
        $firstTen = '2000000000';

        Clinic::query()->create([
            'legal_name' => 'Clínica Dental Demostración S.A.C.',
            'trade_name' => 'Sonrisa Demo',
            'ruc' => $firstTen.Ruc::checkDigit($firstTen),
            'fiscal_address' => 'Av. Ejemplo 123, Cercado de Lima',
            'ubigeo' => '150101',
            'phone' => '01 000 0000',
            'email' => 'contacto@'.self::EMAIL_DOMAIN,
            'website' => 'https://www.example.com',
        ]);

        // General schedule of the clinic, inherited by default: split shift
        // on weekdays and a morning on Saturday.
        $intervals = [];

        foreach (range(1, 5) as $weekday) {
            $intervals[] = [$weekday, '08:00', '13:00'];
            $intervals[] = [$weekday, '15:00', '20:00'];
        }

        $intervals[] = [6, '09:00', '13:00'];

        foreach ($intervals as [$weekday, $opensAt, $closesAt]) {
            BusinessHour::query()->create(['weekday' => $weekday, 'opens_at' => $opensAt, 'closes_at' => $closesAt]);
        }
    }

    /**
     * @return array{Branch, Branch, Branch}
     */
    private function createBranches(): array
    {
        $central = $this->createBranch('CEN', 'Sede Central', 'Av. Ejemplo 123, Cercado de Lima', '150101', isMain: true);

        // Own schedule instead of the clinic's general one.
        $miraflores = $this->createBranch('MIR', 'Sede Miraflores', 'Calle Ficticia 456, Miraflores', '150122', usesClinicSchedule: false);

        foreach (range(1, 6) as $weekday) {
            $miraflores->businessHours()->create(['weekday' => $weekday, 'opens_at' => '09:00', 'closes_at' => '18:00']);
        }

        $norte = $this->createBranch('NOR', 'Sede Norte', 'Jr. Imaginario 789, San Martín de Porres', '150135', isActive: false);

        return [$central, $miraflores, $norte];
    }

    private function createBranch(
        string $code,
        string $name,
        string $address,
        string $ubigeo,
        bool $isMain = false,
        bool $isActive = true,
        bool $usesClinicSchedule = true,
    ): Branch {
        $branch = new Branch([
            'code' => $code,
            'name' => $name,
            'address' => $address,
            'ubigeo' => $ubigeo,
            'phone' => '01 000 0000',
            'email' => strtolower($code).'@'.self::EMAIL_DOMAIN,
            'uses_clinic_schedule' => $usesClinicSchedule,
        ]);

        $branch->forceFill(['is_main' => $isMain, 'is_active' => $isActive])->save();

        return $branch;
    }

    /**
     * Staff accounts covering the states the interface must show, with
     * predefined roles (global and per branch).
     *
     * @return list<array{string, string, string, string}> E-mail, access, roles and state of each account.
     */
    private function createUsers(string $password, Branch $central, Branch $miraflores, Branch $norte): array
    {
        $admin = $this->createUser('Administración Demo', 'admin', $password, allBranches: true);
        $this->assignRole($admin, Role::OWNER);

        $reception = $this->createUser('Recepción Demo', 'recepcion', $password, createdBy: $admin);
        $reception->branches()->attach($central);
        $this->assignRole($reception, 'receptionist', $central, $admin);

        $dentist = $this->createUser('Odontología Demo', 'odontologia', $password, createdBy: $admin, lastLoginAt: now()->subDay());
        $dentist->branches()->attach([$central->id, $miraflores->id]);
        $this->assignRole($dentist, 'dentist', $central, $admin);
        $this->assignRole($dentist, 'dentist', $miraflores, $admin);

        // Invited and not yet accepted: unknown password, unverified e-mail.
        $pending = $this->createUser('Invitación Pendiente Demo', 'pendiente', Str::password(40), createdBy: $admin, verified: false);
        $pending->branches()->attach($miraflores);

        $inactive = $this->createUser('Cuenta Inactiva Demo', 'inactiva', $password, createdBy: $admin, active: false, lastLoginAt: now()->subMonth());
        $inactive->branches()->attach([$miraflores->id, $norte->id]);

        return [
            [$admin->email, 'Todas las sucursales', 'Propietario (global)', 'Activa · usa la contraseña'],
            [$reception->email, $central->name, "Recepcionista ({$central->name})", 'Activa · usa la contraseña'],
            [$dentist->email, "{$central->name} y {$miraflores->name}", "Odontólogo ({$central->name} y {$miraflores->name})", 'Activa · usa la contraseña'],
            [$pending->email, $miraflores->name, '—', 'Invitación pendiente (sin contraseña conocida)'],
            [$inactive->email, "{$miraflores->name} y {$norte->name} (inactiva)", '—', 'Desactivada (no puede iniciar sesión)'],
        ];
    }

    /**
     * Staff records (module 05): a dentist and a receptionist linked to their
     * accounts, and an inactive professional. Fictitious documents and COP.
     */
    private function createStaff(Branch $central, Branch $miraflores): void
    {
        $general = Specialty::query()->create(['name' => 'Odontología general', 'is_active' => true]);
        Specialty::query()->create(['name' => 'Ortodoncia', 'is_active' => true]);

        $admin = User::query()->where('email', 'admin@'.self::EMAIL_DOMAIN)->firstOrFail();
        $records = [
            ['Odontología Demo', 'odontologia', 'Cirujano dentista', [$central, $miraflores], '00000001', true],
            ['Recepción Demo', 'recepcion', 'Recepcionista', [$central], null, true],
            ['Profesional Inactivo Demo', null, 'Cirujano dentista', [$miraflores], '00000003', false],
        ];

        foreach ($records as $index => [$name, $mailbox, $jobTitle, $branches, $cop, $active]) {
            $employee = new Employee;
            $employee->forceFill([
                'name' => $name,
                'document_type' => 'passport',
                'document_number' => 'DEMO-STAFF-'.($index + 1),
                'job_title' => $jobTitle,
                'user_id' => $mailbox === null ? null : User::query()->where('email', $mailbox.'@'.self::EMAIL_DOMAIN)->value('id'),
                'is_active' => $active,
                'created_branch_id' => $central->id,
                'created_by' => $admin->id,
            ])->save();
            $employee->branches()->attach(array_map(fn (Branch $branch): int => $branch->id, $branches));

            if ($cop !== null) {
                $professional = Professional::query()->create(['employee_id' => $employee->id, 'cop_number' => $cop]);
                $professional->specialties()->attach($general);

                // Inside each branch's schedule (Central inherits 08–13 and
                // 15–20 on weekdays; Miraflores opens 09–18, Monday to Saturday).
                foreach ($branches as $weekdayOffset => $branch) {
                    $professional->schedules()->create(['branch_id' => $branch->id, 'weekday' => 1 + $weekdayOffset, 'opens_at' => '09:00', 'closes_at' => '13:00']);
                }
            }
        }
    }

    /**
     * Assigns a predefined role (inserted by a migration) by key.
     */
    private function assignRole(User $user, string $roleKey, ?Branch $branch = null, ?User $assignedBy = null): void
    {
        RoleAssignment::query()->forceCreate([
            'user_id' => $user->id,
            'role_id' => Role::query()->where('key', $roleKey)->valueOrFail('id'),
            'branch_id' => $branch?->id,
            'assigned_by' => $assignedBy?->id,
        ]);
    }

    private function createUser(
        string $name,
        string $mailbox,
        string $password,
        ?User $createdBy = null,
        bool $allBranches = false,
        bool $verified = true,
        bool $active = true,
        ?DateTimeInterface $lastLoginAt = null,
    ): User {
        $user = new User([
            'name' => $name,
            'email' => $mailbox.'@'.self::EMAIL_DOMAIN,
            'password' => $password,
        ]);

        $user->forceFill([
            'all_branches' => $allBranches,
            'is_active' => $active,
            'email_verified_at' => $verified ? now() : null,
            'last_login_at' => $lastLoginAt,
            'created_by' => $createdBy?->id,
        ])->save();

        return $user;
    }

    /**
     * @param  list<array{string, string, string, string}>  $accounts
     */
    private function report(string $password, array $accounts): void
    {
        $this->command->info('Datos de demostración cargados (ficticios).');
        $this->command->table(['Cuenta', 'Acceso a sucursales', 'Roles', 'Estado'], $accounts);
        $this->command->line('Contraseña de las cuentas activas: '.$password);
        $this->command->line('Se muestra solo esta vez y no se guarda en ningún archivo.');
        $this->command->line('Personal: tres fichas ficticias (dos profesionales, una inactiva) y dos especialidades.');
    }
}
