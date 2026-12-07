<?php

use App\Enums\Permission;
use App\Models\Branch;
use App\Models\BusinessHour;
use App\Models\Clinic;
use App\Models\DentalChair;
use App\Models\DentalRoom;
use App\Models\Employee;
use App\Models\Equipment;
use App\Models\MaintenanceRecord;
use App\Models\Patient;
use App\Models\PatientGuardian;
use App\Models\PatientIdentifier;
use App\Models\PatientMergeRecord;
use App\Models\Professional;
use App\Models\ResourceBlock;
use App\Models\RoleAssignment;
use App\Models\User;
use App\Rules\Ruc;
use Database\Seeders\DemoSeeder;
use Illuminate\Support\Facades\Artisan;

test('demo data is fictitious and covers the states the interface shows', function () {
    Artisan::call('db:seed', ['--class' => DemoSeeder::class]);

    $clinic = Clinic::current();

    expect($clinic)->not->toBeNull()
        ->and(Ruc::isValid($clinic->ruc))->toBeTrue()
        ->and($clinic->email)->toEndWith('@demo.test');

    expect(Branch::query()->count())->toBe(3)
        ->and(Branch::query()->where('is_main', true)->value('code'))->toBe('CEN')
        ->and(Branch::query()->where('is_active', false)->value('code'))->toBe('NOR')
        ->and(BusinessHour::query()->clinicGeneral()->count())->toBe(11)
        ->and(Branch::query()->where('code', 'MIR')->firstOrFail()->businessHours()->count())->toBe(6);

    expect(User::query()->pluck('email')->all())
        ->toHaveCount(5)
        ->each->toEndWith('@demo.test');

    $admin = User::query()->where('email', 'admin@demo.test')->firstOrFail();
    $pending = User::query()->where('email', 'pendiente@demo.test')->firstOrFail();
    $reception = User::query()->where('email', 'recepcion@demo.test')->firstOrFail();

    expect($admin->all_branches)->toBeTrue()
        ->and($admin->hasVerifiedEmail())->toBeTrue()
        ->and($pending->hasVerifiedEmail())->toBeFalse()
        ->and($pending->last_login_at)->toBeNull()
        ->and($reception->branches()->pluck('code')->all())->toBe(['CEN'])
        ->and(User::query()->where('email', 'inactiva@demo.test')->value('is_active'))->toBeFalse();

    // Predefined roles: the administration account is the owner (global);
    // the others hold roles per branch.
    $central = Branch::query()->where('code', 'CEN')->firstOrFail();
    $dentist = User::query()->where('email', 'odontologia@demo.test')->firstOrFail();

    expect($admin->hasPermission(Permission::RolesManage))->toBeTrue()
        ->and($admin->hasPermission(Permission::ClinicUpdate))->toBeTrue()
        ->and($reception->roleAssignments()->with('role', 'branch')->get()
            ->map(fn (RoleAssignment $assignment) => [$assignment->role->key, $assignment->branch?->code])->all())
        ->toBe([['receptionist', 'CEN']])
        ->and($dentist->roleAssignments()->whereNull('branch_id')->exists())->toBeFalse()
        ->and($dentist->roleAssignments()->count())->toBe(2)
        ->and($reception->hasPermission(Permission::BranchesUpdate, $central))->toBeFalse();

    // Staff (module 05): records linked to the dentist and reception accounts.
    expect(Employee::query()->count())->toBe(3)
        ->and(Professional::query()->count())->toBe(2)
        ->and(Employee::query()->where('user_id', $dentist->id)->firstOrFail()->professional->schedules()->count())->toBe(2)
        ->and(Employee::query()->where('is_active', false)->count())->toBe(1)
        ->and($admin->can('viewAny', Employee::class))->toBeTrue()
        ->and($dentist->can('viewAny', Employee::class))->toBeFalse();

    // Rooms, chairs and equipment (module 06).
    expect(DentalRoom::query()->count())->toBe(4)
        ->and(DentalRoom::query()->where('is_active', false)->count())->toBe(1)
        ->and(DentalChair::query()->count())->toBe(7)
        ->and(DentalChair::query()->where('is_active', false)->count())->toBe(1)
        ->and(Equipment::query()->count())->toBe(4)
        ->and(Equipment::query()->whereNotNull('dental_room_id')->count())->toBe(1)
        ->and(ResourceBlock::query()->whereNull('cancelled_at')->where('ends_at', '>', now())->count())->toBe(2)
        ->and(MaintenanceRecord::query()->count())->toBe(3)
        ->and(MaintenanceRecord::query()->where('performed_on', '>', now('America/Lima')->toDateString())->exists())->toBeFalse()
        ->and($reception->can('viewAny', DentalRoom::class))->toBeTrue()
        ->and($reception->can('create', DentalRoom::class))->toBeFalse()
        ->and($dentist->can('viewAny', DentalRoom::class))->toBeFalse();

    // Patients (module 07): fictitious documents, phones and e-mails only.
    expect(Patient::query()->count())->toBe(9)
        ->and(Patient::query()->whereNotNull('merged_into_id')->count())->toBe(1)
        ->and(PatientMergeRecord::query()->count())->toBe(1)
        ->and(Patient::query()->whereNull('merged_into_id')->get()->filter->isMinor()->count())->toBe(2)
        ->and(PatientGuardian::query()->count())->toBe(1)
        ->and(PatientIdentifier::query()->pluck('number')->every(fn (string $number) => $number === '00000000' || str_starts_with($number, 'DEMO')))->toBeTrue()
        ->and(Patient::query()->whereNotNull('phone')->pluck('phone')->every(fn (string $phone) => str_starts_with($phone, '(01) 000')))->toBeTrue()
        ->and(Patient::query()->whereNotNull('email')->pluck('email')->every(fn (string $email) => str_ends_with($email, '@demo.test')))->toBeTrue()
        ->and($reception->can('create', Patient::class))->toBeTrue()
        ->and($dentist->can('viewAny', Patient::class))->toBeTrue()
        ->and($dentist->can('create', Patient::class))->toBeFalse();
});

test('the random password is printed once and lets the active accounts sign in', function () {
    Artisan::call('db:seed', ['--class' => DemoSeeder::class]);
    $output = Artisan::output();

    expect(preg_match('/Contraseña de las cuentas activas: ([A-Za-z0-9]{20})/', $output, $matches))->toBe(1)
        ->and($output)->toContain('Propietario')
        ->and($output)->not->toContain('SYSTEM_ADMIN_EMAILS');

    $this->post(route('login.store'), [
        'email' => 'recepcion@demo.test',
        'password' => $matches[1],
    ]);

    $this->assertAuthenticatedAs(User::query()->where('email', 'recepcion@demo.test')->firstOrFail());
});

test('it refuses a database that already has clinic data', function () {
    Branch::factory()->main()->create();

    expect(fn () => Artisan::call('db:seed', ['--class' => DemoSeeder::class]))
        ->toThrow(RuntimeException::class, 'base vacía');

    expect(User::query()->count())->toBe(0)
        ->and(Clinic::query()->exists())->toBeFalse();
});

test('it refuses to run outside the local and testing environments', function () {
    app()->detectEnvironment(fn () => 'production');

    expect(fn () => app(DemoSeeder::class)->run())
        ->toThrow(RuntimeException::class, 'entornos local o testing');

    expect(Clinic::query()->exists())->toBeFalse()
        ->and(User::query()->count())->toBe(0);
});
