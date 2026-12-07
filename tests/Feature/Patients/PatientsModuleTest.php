<?php

use App\Enums\AuditEvent;
use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\Patient;
use App\Models\PatientContact;
use App\Models\PatientGuardian;
use App\Models\PatientMergeRecord;
use App\Models\PatientPreference;
use App\Models\User;
use App\Services\BranchAccess;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Support\SessionKey;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function patientPayload(array $overrides = []): array
{
    return [
        'given_names' => 'Ana Lucía',
        'paternal_surname' => 'Ficticia',
        'maternal_surname' => 'Demo',
        'birth_date' => '1990-04-15',
        'sex' => 'female',
        'phone' => '999 000 111',
        'email' => 'ana.ficticia@example.test',
        'address' => 'Calle Inventada 123',
        'address_reference' => null,
        'ubigeo' => '150101',
        ...$overrides,
    ];
}

/**
 * A receptionist assigned (and with access) to the given branch only.
 */
function receptionistOf(Branch $branch): User
{
    $user = userWithRole('receptionist', [], $branch);
    $user->branches()->attach($branch);

    return $user;
}

beforeEach(function () {
    $this->withoutVite();
    $this->travelTo(CarbonImmutable::parse('2026-12-07 10:00', 'America/Lima')->utc());
    $this->central = Branch::factory()->main()->create();
    $this->miraflores = Branch::factory()->create();
    $this->admin = userWithRole('general_admin', ['all_branches' => true]);
    $this->patientFactory = fn () => Patient::factory()->state(['registered_branch_id' => $this->central->id]);
});

test('guests and roles without patient permissions are denied', function () {
    $patient = ($this->patientFactory)()->create();

    $this->get(route('patients.index'))->assertRedirect(route('login'));

    // Administration does not imply access to patients.
    foreach (['technical_admin', 'auditor', 'accountant', 'storekeeper', 'marketing'] as $role) {
        $user = userWithRole($role, ['all_branches' => true]);

        $this->actingAs($user)->get(route('patients.index'))->assertForbidden();
        $this->get(route('patients.show', $patient))->assertForbidden();
        $this->get(route('patients.photo.show', $patient))->assertForbidden();
        $this->post(route('patients.store'), patientPayload())->assertForbidden();
        $this->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page->where('auth.can.viewPatients', false));
    }
});

test('a receptionist registers a patient in the session branch and the audit keeps no personal data', function () {
    $receptionist = receptionistOf($this->central);

    $this->actingAs($receptionist)
        ->get(route('patients.create'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('patients/form')
            ->where('patient', null)
            ->where('operationBranch.id', $this->central->id)
            ->where('operationBranch.allowed', true));

    $this->post(route('patients.store'), patientPayload([
        'given_names' => '  Ana   Lucía ',
        'email' => 'ANA.Ficticia@Example.TEST',
        'document_type' => 'dni',
        'document_number' => '1234 5678',
    ]))->assertSessionHasNoErrors()->assertRedirect();

    $patient = Patient::query()->sole();
    expect($patient->code)->toMatch('/^P-\d{6}$/')
        ->and($patient->given_names)->toBe('Ana Lucía')
        ->and($patient->email)->toBe('ana.ficticia@example.test')
        ->and($patient->search_name)->toBe('ana lucia ficticia demo')
        ->and($patient->registered_branch_id)->toBe($this->central->id)
        ->and($patient->created_by)->toBe($receptionist->id)
        ->and($patient->identifiers()->sole()->only(['type', 'number', 'is_primary']))
        ->toBe(['type' => 'dni', 'number' => '12345678', 'is_primary' => true]);

    $log = AuditLog::query()->where('event', AuditEvent::PatientCreated)->sole();
    expect($log->branch_id)->toBe($this->central->id)
        ->and($log->subject_id)->toBe($patient->id)
        ->and($log->new_values)->toBe(['code' => $patient->code, 'document_type' => 'dni']);

    $this->actingAs($this->admin)->put(route('patients.update', $patient), patientPayload(['phone' => '988 777 666', 'address' => null]))
        ->assertSessionHasNoErrors();

    $update = AuditLog::query()->where('event', AuditEvent::PatientUpdated)->sole();
    expect($update->new_values)->toBe(['changed' => ['phone', 'address']]);

    $stored = json_encode(AuditLog::query()->get(['old_values', 'new_values'])->toArray());
    foreach (['Ana', 'Ficticia', '12345678', '999 000 111', '988 777 666', 'example.test', 'Inventada'] as $personal) {
        expect($stored)->not->toContain($personal);
    }
});

test('identification data is validated and a document belongs to a single patient', function (array $payload, string $field) {
    $this->actingAs($this->admin);
    ($this->patientFactory)()->withDocument('dni', '87654321')->create(['code' => 'P-900001']);

    $response = $this->post(route('patients.store'), patientPayload($payload))->assertSessionHasErrors($field);

    if (($payload['document_number'] ?? null) === '87654321') {
        expect(session('errors')->first('document_number'))->toBe('Este documento ya pertenece al paciente P-900001.');
    }
})->with([
    'dni with letters' => [['document_type' => 'dni', 'document_number' => '1234567A'], 'document_number'],
    'short dni' => [['document_type' => 'dni', 'document_number' => '1234567'], 'document_number'],
    'short carné' => [['document_type' => 'ce', 'document_number' => '123'], 'document_number'],
    'number without type' => [['document_number' => '12345678'], 'document_type'],
    'type without number' => [['document_type' => 'passport'], 'document_number'],
    'document of another patient' => [['document_type' => 'dni', 'document_number' => '87654321'], 'document_number'],
    'future birth date' => [['birth_date' => '2026-12-08'], 'birth_date'],
    'digits in the name' => [['given_names' => 'Ana 2'], 'given_names'],
    'unknown sex' => [['sex' => 'x'], 'sex'],
    'bad ubigeo' => [['ubigeo' => '990101'], 'ubigeo'],
]);

test('possible duplicates must be reviewed before registering', function () {
    $this->actingAs($this->admin);
    $existing = ($this->patientFactory)()->create([
        'given_names' => 'José Luis',
        'paternal_surname' => 'Pérez',
        'maternal_surname' => 'Ejemplo',
        'birth_date' => '1985-02-01',
        'phone' => '+51 955 123 456',
    ]);

    // Same name ignoring accents and case.
    $this->post(route('patients.store'), patientPayload(['given_names' => 'JOSE LUIS', 'paternal_surname' => 'perez', 'maternal_surname' => 'ejemplo', 'birth_date' => '1999-09-09', 'phone' => null, 'email' => null]))
        ->assertSessionHasErrors('confirm_duplicates');
    expect(session(SessionKey::FLASH_DATA)['possibleDuplicates'][0]['code'])->toBe($existing->code);

    // Same birth date, paternal surname and first given name.
    $this->post(route('patients.store'), patientPayload(['given_names' => 'José', 'paternal_surname' => 'Perez', 'maternal_surname' => null, 'birth_date' => '1985-02-01', 'phone' => null, 'email' => null]))
        ->assertSessionHasErrors('confirm_duplicates');

    // Same phone (without country code) and first given name.
    $this->post(route('patients.store'), patientPayload(['given_names' => 'José', 'paternal_surname' => 'Otro', 'maternal_surname' => null, 'phone' => '955123456', 'email' => null]))
        ->assertSessionHasErrors('confirm_duplicates');

    // A sibling (same phone and surname, another given name) is not flagged.
    $this->post(route('patients.store'), patientPayload(['given_names' => 'María', 'paternal_surname' => 'Pérez', 'maternal_surname' => 'Ejemplo', 'phone' => '955123456', 'email' => null]))
        ->assertSessionHasNoErrors();

    // Confirming registers the patient anyway.
    $this->post(route('patients.store'), patientPayload(['given_names' => 'José Luis', 'paternal_surname' => 'Pérez', 'maternal_surname' => 'Ejemplo', 'confirm_duplicates' => '1']))
        ->assertSessionHasNoErrors();

    expect(Patient::query()->count())->toBe(3);
});

test('clinical roles and the cashier only consult patients', function (string $role) {
    $patient = ($this->patientFactory)()->withDocument('dni', '11112222')->create();
    $user = userWithRole($role, [], $this->central);
    $user->branches()->attach($this->central);

    $this->actingAs($user)->get(route('patients.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('patients/index')
            ->where('canCreate', false)
            ->where('patients.data.0.document', 'DNI 11112222')
            ->where('auth.can.viewPatients', true));

    $this->get(route('patients.show', $patient))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('canUpdate', false)
            ->where('canMerge', false)
            ->where('duplicates', []));

    $this->get(route('patients.create'))->assertForbidden();
    $this->post(route('patients.store'), patientPayload())->assertForbidden();
    $this->put(route('patients.update', $patient), patientPayload())->assertForbidden();
    $this->post(route('patients.identifiers.store', $patient), ['type' => 'ce', 'number' => 'ABC12345'])->assertForbidden();
    $this->post(route('patients.contacts.store', $patient), ['name' => 'Contacto Demo', 'relationship' => 'Hermano', 'phone' => '999111222'])->assertForbidden();
    $this->put(route('patients.preferences.update', $patient), ['accepts_reminders' => '1'])->assertForbidden();
})->with(['clinical_director', 'dentist', 'specialist', 'dental_assistant', 'cashier']);

test('changes are recorded in the session branch, where the user must hold the permission', function () {
    // Receptionist role in Central only, but access to both branches.
    $receptionist = receptionistOf($this->central);
    $receptionist->branches()->attach($this->miraflores);
    $patient = ($this->patientFactory)()->create();

    $this->actingAs($receptionist)->withSession([BranchAccess::SESSION_KEY => $this->miraflores->id]);

    $this->get(route('patients.create'))
        ->assertInertia(fn (Assert $page) => $page->where('operationBranch.id', $this->miraflores->id)->where('operationBranch.allowed', false));
    $this->post(route('patients.store'), patientPayload())->assertSessionHasErrors('branch');
    $this->put(route('patients.update', $patient), patientPayload())->assertSessionHasErrors('branch');

    // The registry is shared: the patient is visible from any branch.
    $this->get(route('patients.show', $patient))->assertOk();

    $this->withSession([BranchAccess::SESSION_KEY => $this->central->id])
        ->post(route('patients.store'), patientPayload())
        ->assertSessionHasNoErrors();

    expect(Patient::query()->latest('id')->first()->registered_branch_id)->toBe($this->central->id);
});

test('the registry is searched by code, document, name without accents and phone', function () {
    $this->actingAs($this->admin);
    $ana = ($this->patientFactory)()->withDocument('dni', '44445555')->create(['given_names' => 'Ana', 'paternal_surname' => 'Núñez', 'maternal_surname' => 'Ríos', 'phone' => '987 654 321']);
    $luis = ($this->patientFactory)()->withDocument('passport', 'XK123456')->create(['given_names' => 'Luis', 'paternal_surname' => 'Ejemplo', 'maternal_surname' => null, 'phone' => null]);
    ($this->patientFactory)()->create(['given_names' => 'Ana', 'paternal_surname' => 'Fusionada', 'merged_into_id' => $ana->id, 'merged_at' => now()]);

    $codes = fn (array $query) => collect($this->get(route('patients.index', $query))->assertOk()->viewData('page')['props']['patients']['data'])->pluck('code')->all();

    expect($codes(['search' => 'nunez rios']))->toBe([$ana->code])
        ->and($codes(['search' => 'ANA']))->toBe([$ana->code])
        ->and($codes(['search' => '4444']))->toBe([$ana->code])
        ->and($codes(['search' => 'xk123']))->toBe([$luis->code])
        ->and($codes(['search' => $luis->code]))->toBe([$luis->code])
        ->and($codes(['search' => '987654321']))->toBe([$ana->code])
        ->and($codes(['search' => '100%']))->toBe([])
        ->and($codes([]))->toHaveCount(2)
        ->and($codes(['status' => 'merged']))->toHaveCount(1);
});

test('documents: one per type, a single primary and never another patient\'s', function () {
    $this->actingAs($this->admin);
    $patient = ($this->patientFactory)()->create();
    $other = ($this->patientFactory)()->withDocument('dni', '22223333')->create();

    $this->post(route('patients.identifiers.store', $patient), ['type' => 'passport', 'number' => 'ab-12 34'])->assertSessionHasNoErrors();
    $passport = $patient->identifiers()->sole();
    expect($passport->number)->toBe('AB1234')->and($passport->is_primary)->toBeTrue();

    $this->post(route('patients.identifiers.store', $patient), ['type' => 'passport', 'number' => 'CD5678'])->assertSessionHasErrors('type');
    $this->post(route('patients.identifiers.store', $patient), ['type' => 'dni', 'number' => '22223333'])->assertSessionHasErrors('number');
    expect(session('errors')->first('number'))->toContain($other->code);

    // Marking the DNI as primary unmarks the passport.
    $this->post(route('patients.identifiers.store', $patient), ['type' => 'dni', 'number' => '33334444', 'is_primary' => '1'])->assertSessionHasNoErrors();
    expect($patient->primaryIdentifier()->sole()->type)->toBe('dni');

    // Unmarking the only primary is ignored.
    $dni = $patient->identifiers()->where('type', 'dni')->sole();
    $this->put(route('patients.identifiers.update', [$patient, $dni]), ['type' => 'dni', 'number' => '33334445'])->assertSessionHasNoErrors();
    expect($dni->refresh()->is_primary)->toBeTrue()->and($dni->number)->toBe('33334445');

    // Removing the primary promotes the remaining one.
    $this->delete(route('patients.identifiers.destroy', [$patient, $dni]))->assertSessionHasNoErrors();
    expect($passport->refresh()->is_primary)->toBeTrue();

    // Another patient's document answers 404.
    $foreign = $other->identifiers()->sole();
    $this->put(route('patients.identifiers.update', [$patient, $foreign]), ['type' => 'dni', 'number' => '22223333'])->assertNotFound();
    $this->delete(route('patients.identifiers.destroy', [$patient, $foreign]))->assertNotFound();

    $logs = AuditLog::query()->whereIn('event', [AuditEvent::PatientIdentifierSaved, AuditEvent::PatientIdentifierRemoved])->get();
    expect($logs)->toHaveCount(4)
        ->and(json_encode($logs->pluck('new_values').$logs->pluck('old_values')))->not->toContain('33334444')->not->toContain('33334445')->not->toContain('AB1234');
});

test('contacts and representatives are limited, and minors without one are flagged', function () {
    $this->actingAs($this->admin);
    $minor = ($this->patientFactory)()->minor()->create();

    $this->get(route('patients.show', $minor))->assertInertia(fn (Assert $page) => $page
        ->where('patient.is_minor', true)
        ->where('guardians', [])
        ->where('limits', ['contacts' => PatientContact::MAX_PER_PATIENT, 'guardians' => PatientGuardian::MAX_PER_PATIENT]));

    // A representative needs a phone or an e-mail; the first one is primary.
    $this->post(route('patients.guardians.store', $minor), ['name' => 'Madre Demo', 'relationship' => 'mother'])->assertSessionHasErrors(['phone', 'email']);
    $this->post(route('patients.guardians.store', $minor), ['name' => 'Madre Demo', 'relationship' => 'mother', 'document_type' => 'dni', 'document_number' => '5555 6666', 'phone' => '999 222 333'])->assertSessionHasNoErrors();
    $this->post(route('patients.guardians.store', $minor), ['name' => 'Padre Demo', 'relationship' => 'father', 'email' => 'padre@example.test'])->assertSessionHasNoErrors();
    $this->post(route('patients.guardians.store', $minor), ['name' => 'Otro Demo', 'relationship' => 'uncle', 'phone' => '999'])->assertSessionHasErrors(['relationship', 'phone']);

    [$mother, $father] = $minor->guardians()->orderBy('id')->get();
    expect($mother->is_primary)->toBeTrue()->and($mother->document_number)->toBe('55556666')->and($father->is_primary)->toBeFalse();

    $this->put(route('patients.guardians.update', [$minor, $father]), ['name' => 'Padre Demo', 'relationship' => 'father', 'email' => 'padre@example.test', 'is_primary' => '1'])->assertSessionHasNoErrors();
    expect($mother->refresh()->is_primary)->toBeFalse()->and($father->refresh()->is_primary)->toBeTrue();

    $this->delete(route('patients.guardians.destroy', [$minor, $father]))->assertSessionHasNoErrors();
    expect($mother->refresh()->is_primary)->toBeTrue();

    foreach (array_slice(['Ana', 'Beto', 'Carla', 'Dante', 'Elsa', 'Fabio'], 0, PatientContact::MAX_PER_PATIENT) as $number => $name) {
        $this->post(route('patients.contacts.store', $minor), ['name' => "{$name} Demo", 'relationship' => 'Vecino', 'phone' => '999 000 00'.$number, 'is_emergency' => '1'])
            ->assertSessionHasNoErrors();
    }
    $this->post(route('patients.contacts.store', $minor), ['name' => 'Uno Más', 'relationship' => 'Vecino', 'phone' => '999000099'])->assertSessionHasErrors('name');

    $contact = $minor->contacts()->first();
    $this->put(route('patients.contacts.update', [$minor, $contact]), ['name' => 'Contacto Editado', 'relationship' => 'Hermana', 'phone' => '999000077'])->assertSessionHasNoErrors();
    expect($contact->refresh()->is_emergency)->toBeFalse();
    $this->delete(route('patients.contacts.destroy', [$minor, $contact]))->assertSessionHasNoErrors();
    expect($minor->contacts()->count())->toBe(PatientContact::MAX_PER_PATIENT - 1);

    $stored = json_encode(AuditLog::query()->get(['old_values', 'new_values'])->toArray());
    expect($stored)->not->toContain('Demo')->not->toContain('55556666')->not->toContain('example.test');
});

test('preferences record when marketing consent is given and withdrawn', function () {
    $this->actingAs($this->admin);
    $patient = ($this->patientFactory)()->create(['phone' => null, 'email' => 'paciente@example.test']);
    $inactive = Branch::factory()->inactive()->create();

    $this->get(route('patients.show', $patient))->assertInertia(fn (Assert $page) => $page
        ->where('preferences.saved', false)
        ->where('preferences.accepts_reminders', true)
        ->where('preferences.accepts_marketing', false));

    $this->put(route('patients.preferences.update', $patient), ['contact_channel' => 'whatsapp', 'accepts_reminders' => '1'])->assertSessionHasErrors('contact_channel');
    $this->put(route('patients.preferences.update', $patient), ['preferred_branch_id' => $inactive->id, 'accepts_reminders' => '1'])->assertSessionHasErrors('preferred_branch_id');

    $this->put(route('patients.preferences.update', $patient), [
        'preferred_branch_id' => $this->miraflores->id,
        'contact_channel' => 'email',
        'accepts_reminders' => '1',
        'accepts_marketing' => '1',
        'notes' => 'Prefiere turnos de mañana',
    ])->assertSessionHasNoErrors();

    $preference = PatientPreference::query()->findOrFail($patient->id);
    expect($preference->accepts_marketing)->toBeTrue()
        ->and($preference->marketing_consent_at?->equalTo(now()))->toBeTrue();

    $this->travel(1)->day();
    $this->put(route('patients.preferences.update', $patient), ['contact_channel' => 'email', 'accepts_marketing' => '1', 'preferred_branch_id' => $this->miraflores->id])->assertSessionHasNoErrors();
    expect($preference->refresh()->accepts_reminders)->toBeFalse()
        ->and($preference->marketing_consent_at?->equalTo(now()->subDay()))->toBeTrue();

    $this->put(route('patients.preferences.update', $patient), ['accepts_reminders' => '1'])->assertSessionHasNoErrors();
    expect($preference->refresh()->accepts_marketing)->toBeFalse()->and($preference->marketing_consent_at)->toBeNull();

    $logs = AuditLog::query()->where('event', AuditEvent::PatientPreferencesUpdated)->get();
    expect($logs)->toHaveCount(3)->and(json_encode($logs->pluck('new_values')))->not->toContain('mañana');

    // The database refuses marketing without its consent instant.
    expect(fn () => DB::transaction(fn () => DB::table('patient_preferences')->where('patient_id', $patient->id)->update(['accepts_marketing' => true])))
        ->toThrow(QueryException::class);
});

test('the photo is private: stored with a random name and served only to who can see the patient', function () {
    Storage::fake('patients');
    $patient = ($this->patientFactory)()->create();
    $dentist = userWithRole('dentist', [], $this->central);
    $dentist->branches()->attach($this->central);

    $this->actingAs($this->admin)
        ->post(route('patients.photo.store', $patient), ['photo' => UploadedFile::fake()->create('foto.svg', 4, 'image/svg+xml')])
        ->assertSessionHasErrors('photo');
    $this->post(route('patients.photo.store', $patient), ['photo' => UploadedFile::fake()->image('foto.png', 200, 200)])
        ->assertSessionHasNoErrors();

    $first = $patient->refresh()->photo_path;
    expect($first)->toStartWith('photos/')->not->toContain('foto');
    Storage::disk('patients')->assertExists($first);

    $this->get(route('patients.show', $patient))->assertInertia(fn (Assert $page) => $page
        ->where('patient.photo_url', fn (string $url) => str_starts_with($url, '/pacientes/'.$patient->id.'/foto'))
        ->missing('patient.photo_path'));

    $this->actingAs($dentist)->get(route('patients.photo.show', $patient))
        ->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Cache-Control', 'no-store, private');
    $this->post(route('patients.photo.store', $patient), ['photo' => UploadedFile::fake()->image('otra.png')])->assertForbidden();

    // Replacing deletes the previous file after the commit.
    $this->actingAs($this->admin)->post(route('patients.photo.store', $patient), ['photo' => UploadedFile::fake()->image('nueva.jpg', 200, 200)])->assertSessionHasNoErrors();
    Storage::disk('patients')->assertMissing($first);

    $this->delete(route('patients.photo.destroy', $patient))->assertSessionHasNoErrors();
    expect($patient->refresh()->photo_path)->toBeNull();
    $this->get(route('patients.photo.show', $patient))->assertNotFound();

    expect(AuditLog::query()->where('event', AuditEvent::PatientPhotoChanged)->pluck('new_values')->pluck('action')->all())
        ->toBe(['added', 'replaced', 'removed']);
});

test('merging needs a global permission and moves the duplicate data into the kept record', function () {
    Storage::fake('patients');
    $target = ($this->patientFactory)()->withDocument('dni', '66667777')->create(['phone' => '999 111 222', 'email' => null, 'address' => null]);
    $source = ($this->patientFactory)()->withDocument('passport', 'PZ998877')->create(['phone' => '988 000 000', 'email' => 'duplicado@example.test', 'address' => 'Calle Duplicada 1', 'photo_path' => 'photos/demo.png']);
    $source->contacts()->forceCreate(['name' => 'Contacto Demo', 'relationship' => 'Hermano', 'phone' => '977000000', 'is_emergency' => true]);
    $source->guardians()->forceCreate(['name' => 'Tutor Demo', 'relationship' => 'legal_guardian', 'phone' => '977000001', 'is_primary' => true]);
    PatientPreference::query()->forceCreate(['patient_id' => $source->id, 'accepts_reminders' => false, 'accepts_marketing' => false]);

    // Reception cannot merge; neither can a branch assignment of the owner role.
    $receptionist = receptionistOf($this->central);
    $this->actingAs($receptionist)->get(route('patients.merge.create', [$target, $source]))->assertForbidden();
    $this->post(route('patients.merge.store', [$target, $source]), ['reason' => 'Registro duplicado en recepción'])->assertForbidden();
    $branchOwner = userWithRole('owner', [], $this->central);
    $branchOwner->branches()->attach($this->central);
    $this->actingAs($branchOwner)->post(route('patients.merge.store', [$target, $source]), ['reason' => 'Registro duplicado en recepción'])->assertForbidden();

    $this->actingAs($this->admin)->get(route('patients.show', $target))->assertInertia(fn (Assert $page) => $page->where('canMerge', true));
    $this->get(route('patients.merge.create', [$target, $source]))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('patients/merge')
        ->where('conflicts', [])
        ->where('fieldsToFill', ['email', 'address', 'photo_path']));
    $this->get(route('patients.merge.create', [$target, $target]))->assertNotFound();

    $this->post(route('patients.merge.store', [$target, $source]), ['reason' => 'corto'])->assertSessionHasErrors('reason');
    $this->post(route('patients.merge.store', [$target, $source]), ['reason' => 'Registro duplicado en recepción'])->assertSessionHasNoErrors()->assertRedirect(route('patients.show', $target));

    $target->refresh();
    $source->refresh();
    expect($source->merged_into_id)->toBe($target->id)
        ->and($source->merged_at)->not->toBeNull()
        ->and($source->photo_path)->toBeNull()
        ->and($target->phone)->toBe('999 111 222')
        ->and($target->email)->toBe('duplicado@example.test')
        ->and($target->address)->toBe('Calle Duplicada 1')
        ->and($target->photo_path)->toBe('photos/demo.png')
        ->and($target->identifiers()->orderBy('id')->get()->map->only(['type', 'is_primary'])->all())
        ->toBe([['type' => 'dni', 'is_primary' => true], ['type' => 'passport', 'is_primary' => false]])
        ->and($target->contacts()->count())->toBe(1)
        ->and($target->guardians()->sole()->is_primary)->toBeTrue()
        ->and(PatientPreference::query()->findOrFail($target->id)->accepts_reminders)->toBeFalse();

    $record = PatientMergeRecord::query()->sole();
    expect($record->source_patient_id)->toBe($source->id)
        ->and($record->branch_id)->toBe($this->central->id)
        ->and($record->performed_by)->toBe($this->admin->id)
        ->and($record->filled)->toBe(['email', 'address', 'photo_path'])
        ->and($record->moved['preferences'])->toBeTrue()
        ->and($record->moved['identifiers'])->toHaveCount(1);

    $log = AuditLog::query()->where('event', AuditEvent::PatientMerged)->sole();
    expect($log->subject_id)->toBe($target->id)
        ->and($log->new_values['source_code'])->toBe($source->code)
        ->and(json_encode($log->new_values))->not->toContain('PZ998877')->not->toContain('example.test');

    // The duplicate is read only, still visible and hidden from the default list.
    $this->get(route('patients.show', $source))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('patient.merged_into.id', $target->id)
        ->where('canUpdate', false)
        ->where('canMerge', false));
    $this->put(route('patients.update', $source), patientPayload())->assertForbidden();
    $this->post(route('patients.merge.store', [$target, $source]), ['reason' => 'Registro duplicado en recepción'])->assertForbidden();
    $this->get(route('patients.show', $target))->assertInertia(fn (Assert $page) => $page->where('merges.0.source.code', $source->code));
});

test('records with documents of the same type are never merged', function () {
    $this->actingAs($this->admin);
    $target = ($this->patientFactory)()->withDocument('dni', '12121212')->create();
    $source = ($this->patientFactory)()->withDocument('dni', '34343434')->create();

    $this->get(route('patients.merge.create', [$target, $source]))->assertInertia(fn (Assert $page) => $page->where('conflicts', ['DNI']));
    $this->post(route('patients.merge.store', [$target, $source]), ['reason' => 'Registro duplicado en recepción'])->assertSessionHasErrors('reason');

    expect($source->refresh()->merged_into_id)->toBeNull()->and(PatientMergeRecord::query()->count())->toBe(0);
});

test('the database enforces unique documents, formats, one primary and consistent merges', function () {
    $patient = ($this->patientFactory)()->withDocument('dni', '78787878')->create();
    $other = ($this->patientFactory)()->create();
    $insert = fn (array $values) => fn () => DB::transaction(fn () => DB::table('patient_identifiers')->insert([
        'patient_id' => $other->id, 'type' => 'dni', 'number' => '90909090', 'is_primary' => false, ...$values,
    ]));

    expect($insert(['number' => '78787878']))->toThrow(QueryException::class)
        ->and($insert(['number' => '1234']))->toThrow(QueryException::class)
        ->and($insert(['type' => 'ce', 'number' => 'ab12345']))->toThrow(QueryException::class)
        ->and($insert(['type' => 'rut']))->toThrow(QueryException::class)
        ->and($insert(['patient_id' => $patient->id, 'type' => 'passport', 'number' => 'PP1234', 'is_primary' => true]))->toThrow(QueryException::class)
        ->and(fn () => DB::transaction(fn () => DB::table('patients')->where('id', $patient->id)->update(['merged_into_id' => $patient->id, 'merged_at' => now()])))->toThrow(QueryException::class)
        ->and(fn () => DB::transaction(fn () => DB::table('patients')->where('id', $patient->id)->update(['merged_into_id' => $other->id])))->toThrow(QueryException::class)
        ->and(fn () => DB::transaction(fn () => DB::table('patients')->where('id', $patient->id)->update(['code' => 'X-1'])))->toThrow(QueryException::class);

    // Codes come from a sequence and are never reused.
    expect(Patient::nextCode())->not->toBe(Patient::nextCode());
});
