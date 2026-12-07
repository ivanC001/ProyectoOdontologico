<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\BusinessHour;
use App\Models\Clinic;
use App\Models\DentalChair;
use App\Models\DentalRoom;
use App\Models\Employee;
use App\Models\Equipment;
use App\Models\MaintenanceRecord;
use App\Models\Patient;
use App\Models\PatientContact;
use App\Models\PatientGuardian;
use App\Models\PatientIdentifier;
use App\Models\PatientMergeRecord;
use App\Models\PatientPreference;
use App\Models\Professional;
use App\Models\ResourceBlock;
use App\Models\Role;
use App\Models\RoleAssignment;
use App\Models\Specialty;
use App\Models\User;
use App\Rules\Ruc;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Fictitious data to preview and develop the interface (clinic, branches,
 * schedules, staff accounts, rooms, equipment and patients). Development only: it refuses to run outside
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
            $this->createResources($central, $miraflores);
            $this->createPatients($central, $miraflores);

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
     * Rooms, chairs and equipment (module 06): active and inactive rooms and
     * chairs, fixed and portable equipment, two upcoming blocks and a few
     * maintenance records. Codes, serial numbers and providers are fictitious.
     */
    private function createResources(Branch $central, Branch $miraflores): void
    {
        $adminId = User::query()->where('email', 'admin@'.self::EMAIL_DOMAIN)->value('id');
        $timezone = (string) config('regional.display_timezone');
        $today = CarbonImmutable::now($timezone)->startOfDay();

        $rooms = [];
        foreach ([
            [$central, 'C1', 'Consultorio 1', 'Primer piso', true, [['S1', 'Sillón principal', true], ['S2', 'Sillón ventana', true], ['S3', 'Sillón de respaldo', false]]],
            [$central, 'C2', 'Consultorio 2', 'Primer piso', true, [['S1', 'Sillón principal', true]]],
            [$central, 'C3', 'Sala de cirugía', 'En remodelación', false, [['S1', 'Sillón quirúrgico', true]]],
            [$miraflores, 'C1', 'Consultorio 1', null, true, [['S1', 'Sillón principal', true], ['S2', 'Sillón secundario', true]]],
        ] as [$branch, $code, $name, $description, $active, $chairs]) {
            $room = new DentalRoom;
            $room->forceFill(['branch_id' => $branch->id, 'code' => $code, 'name' => $name, 'description' => $description, 'is_active' => $active, 'created_by' => $adminId])->save();
            $rooms[$branch->code.'-'.$code] = $room;

            foreach ($chairs as [$chairCode, $chairName, $chairActive]) {
                $chair = new DentalChair;
                $chair->forceFill(['dental_room_id' => $room->id, 'code' => $chairCode, 'name' => $chairName, 'is_active' => $chairActive, 'created_by' => $adminId])->save();
            }
        }

        $equipment = [];
        foreach ([
            [$central, 'RX-01', 'Rayos X intraoral', 'imaging', 'DEMO-SN-0001', true, $rooms['CEN-C1']->id],
            [$central, 'AUT-01', 'Autoclave', 'sterilization', 'DEMO-SN-0002', false, null],
            [$central, 'CAM-01', 'Cámara intraoral', 'diagnostic', null, true, null],
            [$miraflores, 'AUT-01', 'Autoclave', 'sterilization', 'DEMO-SN-0003', false, null],
        ] as [$branch, $code, $name, $kind, $serial, $reservable, $roomId]) {
            $item = new Equipment;
            $item->forceFill(['branch_id' => $branch->id, 'dental_room_id' => $roomId, 'code' => $code, 'name' => $name, 'kind' => $kind, 'serial_number' => $serial, 'is_reservable' => $reservable, 'is_active' => true, 'created_by' => $adminId])->save();
            $equipment[$branch->code.'-'.$code] = $item;
        }

        // Upcoming blocks inside Central's afternoon schedule (15–20).
        $tomorrow = $today->addDay();
        $chairS2 = $rooms['CEN-C1']->chairs()->where('code', 'S2')->firstOrFail();
        foreach ([
            ['dental_room_id', $rooms['CEN-C2']->id, 'cleaning', $tomorrow->setTime(15, 0), $tomorrow->setTime(16, 0), 'Limpieza profunda programada'],
            ['dental_chair_id', $chairS2->id, 'repair', $tomorrow->setTime(15, 0), $tomorrow->addDay()->setTime(20, 0), 'Cambio de tapiz'],
        ] as [$column, $id, $kind, $start, $end, $reason]) {
            ResourceBlock::query()->forceCreate([
                'branch_id' => $central->id,
                $column => $id,
                'kind' => $kind,
                'starts_at' => $start->utc(),
                'ends_at' => $end->utc(),
                'reason' => $reason,
                'created_by' => $adminId,
            ]);
        }

        $chairS1 = $rooms['CEN-C1']->chairs()->where('code', 'S1')->firstOrFail();
        foreach ([
            ['dental_chair_id', $chairS1->id, 'preventive', 30, 'Lubricación y revisión general', 'Servicio Técnico Demo', '120.00', 150],
            ['equipment_id', $equipment['CEN-RX-01']->id, 'corrective', 10, 'Cambio de sensor', 'Servicio Técnico Demo', '350.00', 180],
            ['equipment_id', $equipment['CEN-AUT-01']->id, 'preventive', 5, 'Prueba de esterilización', null, null, 30],
        ] as [$column, $id, $kind, $daysAgo, $description, $provider, $cost, $dueInDays]) {
            $record = new MaintenanceRecord;
            $record->forceFill([
                'branch_id' => $central->id,
                $column => $id,
                'kind' => $kind,
                'performed_on' => $today->subDays($daysAgo)->toDateString(),
                'description' => $description,
                'provider' => $provider,
                'cost' => $cost,
                'next_due_on' => $today->subDays($daysAgo)->addDays($dueInDays)->toDateString(),
                'created_by' => $adminId,
            ])->save();
        }
    }

    /**
     * Patients (module 07): adults, a minor with a representative and one
     * without, a pair of possible duplicates and a record already merged.
     * Names, documents ("DEMO…" or 00000000), phones (000…) and e-mails
     * (demo.test) are obviously fictitious.
     */
    private function createPatients(Branch $central, Branch $miraflores): void
    {
        $adminId = User::query()->where('email', 'admin@'.self::EMAIL_DOMAIN)->value('id');
        $today = Patient::today();

        $create = function (array $attributes, ?array $document = null) use ($adminId, $central): Patient {
            $patient = new Patient;
            $patient->forceFill([
                'code' => Patient::nextCode(),
                'maternal_surname' => null,
                'registered_branch_id' => $central->id,
                'created_by' => $adminId,
                'updated_by' => $adminId,
                ...$attributes,
            ])->save();

            if ($document !== null) {
                $identifier = new PatientIdentifier;
                $identifier->forceFill(['patient_id' => $patient->id, 'type' => $document[0], 'number' => $document[1], 'is_primary' => true, 'created_by' => $adminId])->save();
            }

            return $patient;
        };

        $ana = $create(['given_names' => 'Ana Lucía', 'paternal_surname' => 'Demo', 'maternal_surname' => 'Ficticia', 'birth_date' => '1988-03-14', 'sex' => 'female', 'phone' => '(01) 000 0001', 'email' => 'ana.paciente@'.self::EMAIL_DOMAIN, 'address' => 'Av. Ejemplo 100, Cercado de Lima', 'ubigeo' => '150101'], ['dni', '00000000']);
        $create(['given_names' => 'Luis Alberto', 'paternal_surname' => 'Prueba', 'maternal_surname' => 'Ejemplo', 'birth_date' => '1975-11-02', 'sex' => 'male', 'phone' => '(01) 000 0002', 'registered_branch_id' => $miraflores->id], ['passport', 'DEMOPAC02']);
        $sofia = $create(['given_names' => 'Sofía', 'paternal_surname' => 'Demo', 'maternal_surname' => 'Prueba', 'birth_date' => $today->subYears(9)->subMonths(2)->toDateString(), 'sex' => 'female']);
        $create(['given_names' => 'Mateo', 'paternal_surname' => 'Ejemplo', 'maternal_surname' => 'Demo', 'birth_date' => $today->subYears(15)->toDateString(), 'sex' => 'male', 'phone' => '(01) 000 0004']);
        $create(['given_names' => 'María Elena', 'paternal_surname' => 'Ejemplo', 'maternal_surname' => 'Prueba', 'birth_date' => '1992-07-30', 'sex' => 'female', 'email' => 'maria.paciente@'.self::EMAIL_DOMAIN], ['ce', 'DEMO000005']);

        // Possible duplicates (same birth date, surname, first name and phone).
        $create(['given_names' => 'José', 'paternal_surname' => 'Prueba', 'maternal_surname' => 'Demo', 'birth_date' => '1980-06-20', 'sex' => 'male', 'phone' => '(01) 000 0006'], ['passport', 'DEMOPAC06']);
        $create(['given_names' => 'Jose', 'paternal_surname' => 'Prueba', 'birth_date' => '1980-06-20', 'phone' => '(01) 000 0006', 'registered_branch_id' => $miraflores->id]);

        // A duplicate already merged.
        $rosa = $create(['given_names' => 'Rosa', 'paternal_surname' => 'Demo', 'maternal_surname' => 'Ejemplo', 'birth_date' => '1969-01-25', 'sex' => 'female', 'phone' => '(01) 000 0008'], ['passport', 'DEMOPAC08']);
        $mergedAt = now()->subDays(3);
        $merged = $create(['given_names' => 'Rosa', 'paternal_surname' => 'Demo', 'birth_date' => '1969-01-25', 'merged_into_id' => $rosa->id, 'merged_at' => $mergedAt]);
        $record = new PatientMergeRecord;
        $record->forceFill([
            'source_patient_id' => $merged->id,
            'target_patient_id' => $rosa->id,
            'branch_id' => $central->id,
            'performed_by' => $adminId,
            'reason' => 'Registro duplicado de demostración.',
            'moved' => ['identifiers' => [], 'contacts' => [], 'guardians' => [], 'preferences' => false],
            'filled' => [],
            'occurred_at' => $mergedAt,
        ])->save();

        $contact = new PatientContact;
        $contact->forceFill(['patient_id' => $ana->id, 'name' => 'Carlos Demo Ficticio', 'relationship' => 'Esposo', 'phone' => '(01) 000 0011', 'is_emergency' => true, 'created_by' => $adminId])->save();

        $guardian = new PatientGuardian;
        $guardian->forceFill(['patient_id' => $sofia->id, 'name' => 'Ana Lucía Demo Ficticia', 'relationship' => 'mother', 'document_type' => 'dni', 'document_number' => '00000000', 'phone' => '(01) 000 0001', 'is_primary' => true, 'created_by' => $adminId])->save();

        $preference = new PatientPreference;
        $preference->forceFill(['patient_id' => $ana->id, 'preferred_branch_id' => $central->id, 'contact_channel' => 'phone', 'accepts_reminders' => true, 'accepts_marketing' => true, 'marketing_consent_at' => now()->subMonth(), 'notes' => 'Prefiere turnos de mañana.', 'updated_by' => $adminId])->save();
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
        $this->command->line('Pacientes: nueve fichas ficticias (dos menores, un par de posibles duplicados y un registro ya fusionado).');
    }
}
