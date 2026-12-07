<?php

use App\Enums\AuditEvent;
use App\Enums\Permission;
use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\BusinessHour;
use App\Models\Employee;
use App\Models\EmployeeAbsence;
use App\Models\Professional;
use App\Models\Specialty;
use App\Models\User;
use App\Services\ProfessionalAvailability;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

function staffFixture(Branch $branch, bool $professional = true): Employee
{
    $employee = new Employee;
    $employee->forceFill(['name' => 'Personal de prueba', 'document_type' => 'passport', 'document_number' => 'TEST-'.Str::upper(Str::random(12)), 'job_title' => 'Cargo de prueba', 'created_branch_id' => $branch->id, 'is_active' => true])->save();
    $employee->branches()->attach($branch);
    if ($professional) {
        Professional::query()->create(['employee_id' => $employee->id, 'cop_number' => str_pad((string) $employee->id, 8, '0', STR_PAD_LEFT)]);
    }

    return $employee;
}

function staffPayload(Branch $branch): array
{
    return ['name' => 'Personal ficticio', 'document_type' => 'passport', 'document_number' => 'DEMO-'.Str::upper(Str::random(10)), 'job_title' => 'Recepción', 'email' => 'personal@example.test', 'branch_ids' => [$branch->id], 'is_professional' => false];
}

/**
 * @return list<Permission>
 */
function allStaffPermissions(): array
{
    return [
        Permission::StaffView, Permission::StaffManage,
        Permission::StaffDocumentsView, Permission::StaffDocumentsManage,
        Permission::StaffCommissionsView, Permission::StaffCommissionsManage,
    ];
}

/**
 * Keeps only the given permissions in the user's (custom) role and drops
 * the cached assignments of that instance.
 *
 * @param  list<Permission>  $permissions
 */
function keepStaffPermissions(User $user, array $permissions): void
{
    $user->roleAssignments()->firstOrFail()->role->syncPermissions($permissions);
    $user->forgetPermissions();
}

beforeEach(function () {
    $this->withoutVite();
    $this->staffBranch = Branch::factory()->main()->create();
    $this->staffManager = userWithPermissions(allStaffPermissions(), ['all_branches' => true]);
    foreach (range(1, 7) as $weekday) {
        BusinessHour::query()->create(['branch_id' => null, 'weekday' => $weekday, 'opens_at' => '08:00', 'closes_at' => '18:00']);
    }
    $this->actingAs($this->staffManager);
});

test('staff access denies guests and administrators without staff permissions', function () {
    $this->app['auth']->forgetGuards();
    $this->get(route('staff.index'))->assertRedirect(route('login'));
    // Administration does not imply staff access: the technical administrator
    // manages accounts but holds no staff.* permission.
    $ungranted = userWithRole('technical_admin', ['all_branches' => true]);
    $this->actingAs($ungranted)->get(route('staff.index'))->assertForbidden();
    $this->post(route('staff.store'), staffPayload($this->staffBranch))->assertForbidden();
});

test('a staff record persists with normalized identity and responsible branch', function () {
    $payload = [...staffPayload($this->staffBranch), 'document_number' => 'demo-passport', 'name' => ' Personal ficticio '];
    $this->post(route('staff.store'), $payload)->assertSessionHasNoErrors()->assertRedirect();
    $employee = Employee::query()->sole();
    expect($employee->name)->toBe('Personal ficticio')->and($employee->document_number)->toBe('DEMO-PASSPORT')->and($employee->created_branch_id)->toBe($this->staffBranch->id);
    expect($employee->branches()->whereKey($this->staffBranch->id)->exists())->toBeTrue();
    $this->get(route('staff.show', $employee))->assertInertia(fn (Assert $page) => $page->component('staff/form')->where('employeeData.id', $employee->id)->where('canUpdate', true));
    $log = AuditLog::query()->where('event', AuditEvent::StaffEmployeeCreated)->sole();
    expect($log->subject_type)->toBe('employee')
        ->and($log->subject_id)->toBe($employee->id)
        ->and($log->branch_id)->toBe($this->staffBranch->id)
        // Field names only: no document number or contact data in the audit log.
        ->and(json_encode($log->new_values))->not->toContain('DEMO-PASSPORT')
        ->and(json_encode($log->new_values))->not->toContain('personal@example.test');
});

test('professional COP preserves leading zeroes and duplicate identities are rejected', function () {
    $payload = [...staffPayload($this->staffBranch), 'is_professional' => true, 'cop_number' => '00001234'];
    $this->post(route('staff.store'), $payload)->assertSessionHasNoErrors()->assertRedirect();
    expect(Professional::query()->sole()->cop_number)->toBe('00001234');
    $this->post(route('staff.store'), $payload)->assertSessionHasErrors(['document_number', 'cop_number']);
    $this->post(route('staff.store'), [...staffPayload($this->staffBranch), 'document_type' => 'dni', 'document_number' => 'ABC'])->assertSessionHasErrors('document_number');
});

test('personnel status is independent of the linked login account and retains records', function () {
    $employee = staffFixture($this->staffBranch);
    $account = User::factory()->create();
    $employee->user_id = $account->id;
    $employee->save();
    $this->patch(route('staff.status.update', $employee), ['is_active' => false])->assertSessionHasNoErrors()->assertRedirect();
    expect($employee->fresh()->is_active)->toBeFalse()->and($account->fresh()->is_active)->toBeTrue();
    expect($employee->professional()->exists())->toBeTrue();
    $this->patch(route('staff.status.update', $employee), ['is_active' => true])->assertSessionHasNoErrors()->assertRedirect();
    expect($employee->fresh()->is_active)->toBeTrue();
});

test('view grants allow reading but not mutation and do not expose restricted panels', function () {
    $employee = staffFixture($this->staffBranch);
    $viewer = userWithPermissions([Permission::StaffView], ['all_branches' => true]);
    $this->actingAs($viewer)->get(route('staff.show', $employee))->assertInertia(fn (Assert $page) => $page->where('canUpdate', false)->where('canViewDocuments', false)->where('canViewCommissions', false)->where('documents', [])->where('commissions', []));
    $this->put(route('staff.update', $employee), staffPayload($this->staffBranch))->assertForbidden();
    $this->patch(route('staff.status.update', $employee), ['is_active' => false])->assertForbidden();
});

test('branch limited viewers cannot list or open other branch personnel', function () {
    $other = Branch::factory()->create();
    $hidden = staffFixture($other);
    $visible = staffFixture($this->staffBranch, false);
    $viewer = userWithPermissions([Permission::StaffView]);
    $viewer->branches()->attach($this->staffBranch);
    $this->actingAs($viewer)->get(route('staff.index'))->assertInertia(fn (Assert $page) => $page->has('staff.data', 1)->where('staff.data.0.id', $visible->id));
    $this->get(route('staff.show', $hidden))->assertForbidden();
    $this->get(route('staff.index', ['branchId' => $other->id]))->assertSessionHasErrors('branchId');
});

test('limited managers cannot mutate a shared employee across inaccessible branches', function () {
    $employee = staffFixture($this->staffBranch);
    $other = Branch::factory()->create();
    $employee->branches()->attach($other);
    $manager = userWithPermissions([Permission::StaffManage]);
    $manager->branches()->attach($this->staffBranch);
    $this->actingAs($manager)->get(route('staff.show', $employee))->assertInertia(fn (Assert $page) => $page->where('canUpdate', false));
    $this->patch(route('staff.status.update', $employee), ['is_active' => false])->assertForbidden();
    $this->post(route('staff.store'), staffPayload($other))->assertSessionHasErrors('branch_ids');
});

test('management without an active branch cannot write staff records', function () {
    $this->staffBranch->forceFill(['is_main' => false, 'is_active' => false])->save();
    $this->post(route('staff.store'), staffPayload($this->staffBranch))->assertSessionHasErrors();
    expect(Employee::query()->count())->toBe(0);
});

test('directory filters and pagination execute on the server without disclosing documents or contacts', function () {
    $professional = staffFixture($this->staffBranch);
    staffFixture($this->staffBranch, false);
    $this->get(route('staff.index', ['kind' => 'professional', 'search' => $professional->professional->cop_number]))->assertInertia(fn (Assert $page) => $page->has('staff.data', 1)->where('staff.total', 1)->missing('staff.data.0.document_number')->missing('staff.data.0.email')->missing('staff.data.0.documents'));
});

test('specialties are unique regardless of case and inactive assignments are preserved', function () {
    $this->post(route('staff.specialties.store'), ['name' => 'Ortodoncia de prueba', 'is_active' => true])->assertSessionHasNoErrors()->assertRedirect();
    $this->post(route('staff.specialties.store'), ['name' => 'ORTODONCIA DE PRUEBA', 'is_active' => true])->assertSessionHasErrors('name');
    $specialty = Specialty::query()->sole();
    $employee = staffFixture($this->staffBranch);
    $employee->professional->specialties()->attach($specialty);
    $this->put(route('staff.specialties.update', $specialty), ['name' => $specialty->name, 'is_active' => false])->assertSessionHasNoErrors()->assertRedirect();
    expect($employee->professional->specialties()->exists())->toBeTrue();
    $this->post(route('staff.store'), [...staffPayload($this->staffBranch), 'is_professional' => true, 'cop_number' => '00009999', 'specialty_ids' => [$specialty->id]])->assertSessionHasErrors('specialty_ids');
});

test('weekly schedule rejects invalid ranges and hours outside the branch schedule', function () {
    $employee = staffFixture($this->staffBranch);
    foreach ([[['weekday' => 1, 'opens_at' => '12:00', 'closes_at' => '11:00']], [['weekday' => 1, 'opens_at' => '07:00', 'closes_at' => '09:00']], [['weekday' => 1, 'opens_at' => '09:00', 'closes_at' => '12:00'], ['weekday' => 1, 'opens_at' => '11:00', 'closes_at' => '13:00']]] as $schedule) {
        $this->put(route('staff.schedule.update', $employee), ['schedule' => $schedule])->assertSessionHasErrors();
    }
    expect($employee->professional->schedules()->count())->toBe(0);
});

test('professional cannot have overlapping schedules in different branches', function () {
    $employee = staffFixture($this->staffBranch);
    $other = Branch::factory()->create();
    $employee->branches()->attach($other);
    $schedule = [['weekday' => 1, 'opens_at' => '09:00', 'closes_at' => '12:00']];
    $this->put(route('staff.schedule.update', $employee), ['schedule' => $schedule])->assertSessionHasNoErrors()->assertRedirect();
    $this->withSession(['current_branch_id' => $other->id])->put(route('staff.schedule.update', $employee), ['schedule' => $schedule])->assertSessionHasErrors('schedule.0.opens_at');
    $this->put(route('staff.schedule.update', $employee), ['schedule' => [['weekday' => 1, 'opens_at' => '12:00', 'closes_at' => '13:00']]])->assertSessionHasNoErrors()->assertRedirect();
    expect($employee->professional->schedules()->count())->toBe(2);
});

test('branches with assigned hours cannot be silently removed and professional profiles cannot be erased', function () {
    $employee = staffFixture($this->staffBranch);
    $other = Branch::factory()->create();
    $employee->branches()->attach($other);
    $employee->professional->schedules()->create(['branch_id' => $this->staffBranch->id, 'weekday' => 1, 'opens_at' => '09:00', 'closes_at' => '12:00']);
    $this->put(route('staff.update', $employee), [...staffPayload($other), 'document_number' => $employee->document_number, 'is_professional' => true, 'cop_number' => $employee->professional->cop_number])->assertSessionHasErrors('branch_ids');
    $this->put(route('staff.update', $employee), [...staffPayload($this->staffBranch), 'document_number' => $employee->document_number])->assertSessionHasErrors('is_professional');
});

test('absences convert local times to UTC and reject overlaps across all branches', function () {
    $employee = staffFixture($this->staffBranch);
    $payload = ['kind' => 'vacation', 'starts_at_local' => '2026-12-07T09:00', 'ends_at_local' => '2026-12-07T12:00', 'reason' => 'Periodo ficticio'];
    $this->post(route('staff.absences.store', $employee), $payload)->assertSessionHasNoErrors()->assertRedirect();
    $absence = EmployeeAbsence::query()->sole();
    expect($absence->starts_at->utc()->format('Y-m-d H:i'))->toBe('2026-12-07 14:00')->and($absence->branch_id)->toBe($this->staffBranch->id);
    $this->post(route('staff.absences.store', $employee), $payload)->assertSessionHasErrors('starts_at_local');
    $this->patch(route('staff.absences.cancel', ['employee' => $employee, 'absence' => $absence->id]))->assertSessionHasNoErrors()->assertRedirect();
    expect($absence->fresh()->cancelled_at)->not->toBeNull();
    $this->post(route('staff.absences.store', $employee), $payload)->assertSessionHasNoErrors()->assertRedirect();
    expect(EmployeeAbsence::query()->count())->toBe(2);
});

test('absence and document identifiers are scoped to their employee', function () {
    $employee = staffFixture($this->staffBranch);
    $other = staffFixture($this->staffBranch);
    $absence = new EmployeeAbsence;
    $absence->forceFill(['employee_id' => $other->id, 'branch_id' => $this->staffBranch->id, 'kind' => 'leave', 'starts_at' => now(), 'ends_at' => now()->addHour()])->save();
    $this->patch(route('staff.absences.cancel', ['employee' => $employee, 'absence' => $absence->id]))->assertNotFound();
});

test('professional availability denies inactive professionals, absences, closed branches and times outside hours', function () {
    $employee = staffFixture($this->staffBranch);
    $professional = $employee->professional;
    $professional->schedules()->create(['branch_id' => $this->staffBranch->id, 'weekday' => 1, 'opens_at' => '09:00', 'closes_at' => '13:00']);
    $start = CarbonImmutable::parse('2026-12-07 09:00', 'America/Lima');
    $end = $start->addHour();
    $availability = app(ProfessionalAvailability::class);
    expect($availability->isAvailable($professional, $this->staffBranch, $start, $end))->toBeTrue();
    $employee->forceFill(['is_active' => false])->save();
    expect($availability->isAvailable($professional, $this->staffBranch, $start, $end))->toBeFalse();
    $employee->forceFill(['is_active' => true])->save();
    $absence = new EmployeeAbsence;
    $absence->forceFill(['employee_id' => $employee->id, 'branch_id' => $this->staffBranch->id, 'kind' => 'leave', 'starts_at' => $start->utc(), 'ends_at' => $end->utc()])->save();
    expect($availability->isAvailable($professional, $this->staffBranch, $start, $end))->toBeFalse();
    expect($availability->isAvailable($professional, $this->staffBranch, $start->addHours(5), $end->addHours(5)))->toBeFalse();
    $this->staffBranch->forceFill(['is_main' => false, 'is_active' => false])->save();
    expect($availability->isAvailable($professional, $this->staffBranch, $start->addHours(1), $end->addHours(1)))->toBeFalse();
});

test('documents require independent permission and remain private with scoped downloads', function () {
    Storage::fake('staff');
    $employee = staffFixture($this->staffBranch);
    $other = staffFixture($this->staffBranch);
    $file = UploadedFile::fake()->createWithContent('demo.pdf', "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n%%EOF");
    $this->post(route('staff.documents.store', $employee), ['title' => 'Documento ficticio', 'document' => $file])->assertSessionHasNoErrors()->assertRedirect();
    $document = $employee->documents()->sole();
    Storage::disk('staff')->assertExists($document->path);
    $this->get(route('staff.documents.download', ['employee' => $employee, 'document' => $document->id]))->assertDownload('documento-'.$document->id.'.pdf')->assertHeader('X-Content-Type-Options', 'nosniff');
    $this->get(route('staff.documents.download', ['employee' => $other, 'document' => $document->id]))->assertNotFound();
    $this->patch(route('staff.documents.archive', ['employee' => $employee, 'document' => $document->id]))->assertSessionHasNoErrors()->assertRedirect();
    expect($document->fresh()->archived_at)->not->toBeNull();
    Storage::disk('staff')->assertExists($document->path);
    expect(AuditLog::query()->where('event', AuditEvent::StaffDocumentDownloaded)->value('new_values'))->toBe(['document_id' => $document->id]);
    keepStaffPermissions($this->staffManager, [Permission::StaffView, Permission::StaffManage, Permission::StaffCommissionsView, Permission::StaffCommissionsManage]);
    $this->get(route('staff.documents.download', ['employee' => $employee, 'document' => $document->id]))->assertForbidden();
});

test('uploads reject executable content and oversized files', function () {
    Storage::fake('staff');
    $employee = staffFixture($this->staffBranch);
    $source = UploadedFile::fake()->createWithContent('archivo.bin', '<?php echo 1;');
    $disguised = new UploadedFile($source->getPathname(), 'archivo.pdf', 'application/pdf', null, true);
    $this->post(route('staff.documents.store', $employee), ['title' => 'Inválido', 'document' => $disguised])->assertSessionHasErrors('document');
    $this->post(route('staff.documents.store', $employee), ['title' => 'Grande', 'document' => UploadedFile::fake()->create('grande.pdf', 2049, 'application/pdf')])->assertSessionHasErrors('document');
    expect($employee->documents()->count())->toBe(0);
});

test('commissions use decimal precision and cannot overlap or rewrite historical percentages', function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-06T12:00:00Z'));
    $employee = staffFixture($this->staffBranch);
    $this->post(route('staff.commissions.store', $employee), ['percentage' => '12.35', 'starts_on' => '2026-12-06'])->assertSessionHasNoErrors()->assertRedirect();
    $commission = $employee->professional->commissions()->sole();
    expect($commission->percentage)->toBe('12.35');
    $this->post(route('staff.commissions.store', $employee), ['percentage' => '20.00', 'starts_on' => '2026-12-07'])->assertSessionHasErrors('starts_on');
    $this->patch(route('staff.commissions.end', ['employee' => $employee, 'commission' => $commission->id]), ['ends_on' => '2026-12-06'])->assertSessionHasNoErrors()->assertRedirect();
    $this->post(route('staff.commissions.store', $employee), ['percentage' => '20.00', 'starts_on' => '2026-12-07'])->assertSessionHasNoErrors()->assertRedirect();
    expect($commission->fresh()->percentage)->toBe('12.35')->and($employee->professional->commissions()->count())->toBe(2);
    $this->post(route('staff.commissions.store', $employee), ['percentage' => '100.001', 'starts_on' => '2026-12-09'])->assertSessionHasErrors('percentage');
    $this->post(route('staff.commissions.store', $employee), ['percentage' => '101', 'starts_on' => '2026-12-09'])->assertSessionHasErrors('percentage');
    $this->post(route('staff.commissions.store', $employee), ['percentage' => '10', 'starts_on' => '2026-12-05'])->assertSessionHasErrors('starts_on');
});

test('staff managers without compensation permission cannot access or modify commissions', function () {
    $employee = staffFixture($this->staffBranch);
    keepStaffPermissions($this->staffManager, [Permission::StaffView, Permission::StaffManage, Permission::StaffDocumentsView, Permission::StaffDocumentsManage]);
    $this->post(route('staff.commissions.store', $employee), ['percentage' => '10', 'starts_on' => now()->toDateString()])->assertForbidden();
    $this->get(route('staff.show', $employee))->assertInertia(fn (Assert $page) => $page->where('canViewCommissions', false)->where('commissions', []));
});

test('predefined roles grant staff access according to the module matrix', function () {
    $employee = staffFixture($this->staffBranch);

    $generalAdmin = userWithRole('general_admin', ['all_branches' => true]);
    $this->actingAs($generalAdmin)->get(route('staff.show', $employee))
        ->assertInertia(fn (Assert $page) => $page->where('canUpdate', true)->where('canViewDocuments', true)->where('canViewCommissions', true));

    $accountant = userWithRole('accountant', ['all_branches' => true]);
    $this->actingAs($accountant)->get(route('staff.show', $employee))
        ->assertInertia(fn (Assert $page) => $page->where('canUpdate', false)->where('canViewDocuments', false)->where('canViewCommissions', true));

    $this->actingAs(userWithRole('dentist', ['all_branches' => true]))->get(route('staff.index'))->assertForbidden();
});

test('a branch administrator manages only the staff of the branch where the role is assigned', function () {
    $mine = staffFixture($this->staffBranch, false);
    $other = Branch::factory()->create();
    $foreign = staffFixture($other, false);
    $manager = userWithRole('branch_admin', ['all_branches' => true], $this->staffBranch);

    $this->actingAs($manager)->get(route('staff.index'))
        ->assertInertia(fn (Assert $page) => $page->has('staff.data', 1)->where('staff.data.0.id', $mine->id));
    $this->get(route('staff.show', $foreign))->assertForbidden();
    $this->get(route('staff.show', $mine))
        ->assertInertia(fn (Assert $page) => $page->where('canUpdate', true)->where('canViewCommissions', false));
    $this->patch(route('staff.status.update', $mine), ['is_active' => false])->assertSessionHasNoErrors();

    expect($mine->fresh()->is_active)->toBeFalse()
        ->and(AuditLog::query()->where('event', AuditEvent::StaffEmployeeStatusChanged)->value('branch_id'))->toBe($this->staffBranch->id);
});

test('a linked account cannot be attached or removed by staff-only managers', function () {
    $employee = staffFixture($this->staffBranch, false);
    $account = User::factory()->create();
    $payload = [...staffPayload($this->staffBranch), 'document_number' => $employee->document_number, 'user_id' => $account->id];
    $this->put(route('staff.update', $employee), $payload)->assertSessionHasErrors('user_id');
    $employee->user_id = $account->id;
    $employee->save();
    $this->put(route('staff.update', $employee), [...$payload, 'user_id' => null])->assertSessionHasErrors('user_id');
    expect($employee->fresh()->user_id)->toBe($account->id);
});

test('inactive professionals cannot receive new schedules or commission periods', function () {
    $employee = staffFixture($this->staffBranch);
    $employee->forceFill(['is_active' => false])->save();
    $this->put(route('staff.schedule.update', $employee), ['schedule' => [['weekday' => 1, 'opens_at' => '09:00', 'closes_at' => '12:00']]])->assertSessionHasErrors('schedule');
    $this->post(route('staff.commissions.store', $employee), ['percentage' => '10', 'starts_on' => CarbonImmutable::now('America/Lima')->toDateString()])->assertSessionHasErrors('percentage');
    expect($employee->professional->commissions()->count())->toBe(0);
});

test('civil employment dates are stored independently and an end date does not require a hire date', function () {
    $this->post(route('staff.store'), [...staffPayload($this->staffBranch), 'ended_on' => '2026-12-31'])->assertRedirect()->assertSessionHasNoErrors();
    expect(Employee::query()->sole()->ended_on->toDateString())->toBe('2026-12-31');
    $this->post(route('staff.store'), [...staffPayload($this->staffBranch), 'hired_on' => '2026-12-10', 'ended_on' => '2026-12-09'])->assertSessionHasErrors('ended_on');
});

test('inactive branch schedules do not block other branches and reactivation conflicts fail closed', function () {
    $employee = staffFixture($this->staffBranch);
    $professional = $employee->professional;
    $professional->schedules()->create(['branch_id' => $this->staffBranch->id, 'weekday' => 1, 'opens_at' => '09:00', 'closes_at' => '13:00']);
    $other = Branch::factory()->create();
    $employee->branches()->attach($other);
    $this->staffBranch->forceFill(['is_main' => false, 'is_active' => false])->save();
    $this->withSession(['current_branch_id' => $other->id])->put(route('staff.schedule.update', $employee), ['schedule' => [['weekday' => 1, 'opens_at' => '09:00', 'closes_at' => '13:00']]])->assertRedirect()->assertSessionHasNoErrors();
    $start = CarbonImmutable::parse('2026-12-07 09:00', 'America/Lima');
    expect(app(ProfessionalAvailability::class)->isAvailable($professional, $other, $start, $start->addHour()))->toBeTrue();
    $this->staffBranch->forceFill(['is_active' => true])->save();
    expect(app(ProfessionalAvailability::class)->isAvailable($professional, $other, $start, $start->addHour()))->toBeFalse();
});

test('inactive branches can be unassigned while retaining historical professional schedules', function () {
    $employee = staffFixture($this->staffBranch);
    $other = Branch::factory()->create();
    $employee->branches()->attach($other);
    $employee->professional->schedules()->create(['branch_id' => $this->staffBranch->id, 'weekday' => 1, 'opens_at' => '09:00', 'closes_at' => '13:00']);
    $this->staffBranch->forceFill(['is_main' => false, 'is_active' => false])->save();
    $this->withSession(['current_branch_id' => $other->id])->put(route('staff.update', $employee), [...staffPayload($other), 'document_number' => $employee->document_number, 'is_professional' => true, 'cop_number' => $employee->professional->cop_number])->assertRedirect()->assertSessionHasNoErrors();
    expect($employee->branches()->whereKey($this->staffBranch->id)->exists())->toBeFalse()->and($employee->professional->schedules()->count())->toBe(1);
});
