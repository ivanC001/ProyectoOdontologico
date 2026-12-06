<?php

use App\Actions\Audit\RecordAuditEvent;
use App\Enums\AuditEvent;
use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\BusinessHour;
use App\Models\Clinic;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

beforeEach(fn () => Notification::fake());

function lastAudit(AuditEvent $event): AuditLog
{
    return AuditLog::query()->where('event', $event)->latest('id')->firstOrFail();
}

test('clinic changes are audited with the changed attributes only', function () {
    $owner = userWithRole('owner');
    $clinic = Clinic::factory()->create(['trade_name' => 'Sonrisa Antes']);

    $this->actingAs($owner)->put(route('clinic.update'), [
        ...$clinic->only(['legal_name', 'ruc', 'fiscal_address', 'ubigeo', 'phone', 'email', 'website']),
        'trade_name' => 'Sonrisa Después',
    ])->assertSessionHasNoErrors();

    $log = lastAudit(AuditEvent::ClinicUpdated);

    expect($log->actor_id)->toBe($owner->id)
        ->and($log->subject_type)->toBe('clinic')
        ->and($log->old_values)->toBe(['trade_name' => 'Sonrisa Antes'])
        ->and($log->new_values)->toBe(['trade_name' => 'Sonrisa Después']);
});

test('the general schedule change is audited with before and after', function () {
    $owner = userWithRole('owner');
    BusinessHour::query()->create(['weekday' => 1, 'opens_at' => '08:00', 'closes_at' => '13:00']);

    $this->actingAs($owner)->put(route('clinic.schedule.update'), [
        'schedule' => [['weekday' => 2, 'opens_at' => '09:00', 'closes_at' => '12:00']],
    ])->assertSessionHasNoErrors();

    $log = lastAudit(AuditEvent::ClinicScheduleUpdated);

    expect($log->old_values['schedule'])->toBe([['weekday' => 1, 'opens_at' => '08:00', 'closes_at' => '13:00']])
        ->and($log->new_values['schedule'])->toBe([['weekday' => 2, 'opens_at' => '09:00', 'closes_at' => '12:00']]);
});

test('branch creation, edition and status changes are audited with the branch', function () {
    $owner = userWithRole('owner');

    $this->actingAs($owner)->post(route('branches.store'), [
        'code' => 'CEN', 'name' => 'Sede Central', 'address' => 'Av. Ejemplo 1', 'ubigeo' => '150101',
        'uses_clinic_schedule' => true,
    ])->assertSessionHasNoErrors();

    $central = Branch::query()->where('code', 'CEN')->firstOrFail();
    $created = lastAudit(AuditEvent::BranchCreated);

    expect($created->branch_id)->toBe($central->id)
        ->and($created->new_values)->toMatchArray(['code' => 'CEN', 'name' => 'Sede Central', 'is_main' => true]);

    $norte = Branch::factory()->create(['name' => 'Sede Norte']);

    $this->actingAs($owner)->patch(route('branches.status.update', $norte), ['is_active' => false])->assertSessionHasNoErrors();

    expect(lastAudit(AuditEvent::BranchStatusChanged))
        ->branch_id->toBe($norte->id)
        ->old_values->toBe(['is_active' => true])
        ->new_values->toBe(['is_active' => false]);
});

test('user invitation, edition, status and re-sent invitation are audited without secrets', function () {
    $owner = userWithRole('owner', ['all_branches' => true]);
    userWithRole('owner'); // so the invited account is not the last owner
    $branch = Branch::factory()->create();

    $this->actingAs($owner)->post(route('users.store'), [
        'name' => 'Ana Torres', 'email' => 'ana@clinica.pe', 'branch_access' => 'selected', 'branch_ids' => [$branch->id],
    ])->assertSessionHasNoErrors();

    $ana = User::query()->where('email', 'ana@clinica.pe')->firstOrFail();

    expect(lastAudit(AuditEvent::UserInvited)->new_values)
        // jsonb does not keep key order: compare as unordered maps.
        ->toEqual(['name' => 'Ana Torres', 'email' => 'ana@clinica.pe', 'all_branches' => false, 'branch_ids' => [$branch->id]]);

    $this->actingAs($owner)->post(route('users.invitation.store', $ana))->assertSessionHasNoErrors();
    expect(lastAudit(AuditEvent::UserInvitationResent)->subject_id)->toBe($ana->id);

    $this->actingAs($owner)->put(route('users.update', $ana), [
        'name' => 'Ana María Torres', 'email' => 'ana@clinica.pe', 'branch_access' => 'all',
    ])->assertSessionHasNoErrors();

    expect(lastAudit(AuditEvent::UserUpdated))
        ->old_values->toEqual(['name' => 'Ana Torres', 'all_branches' => false, 'branch_ids' => [$branch->id]])
        ->new_values->toEqual(['name' => 'Ana María Torres', 'all_branches' => true, 'branch_ids' => []]);

    $this->actingAs($owner)->patch(route('users.status.update', $ana), ['is_active' => false])->assertSessionHasNoErrors();
    expect(lastAudit(AuditEvent::UserStatusChanged)->new_values)->toBe(['is_active' => false]);

    $serialized = AuditLog::query()->get(['old_values', 'new_values'])->toJson();

    foreach (['password', 'remember_token', 'two_factor', 'token'] as $secret) {
        expect($serialized)->not->toContain($secret);
    }
});

test('HTTP entries capture IP, user agent and request id', function () {
    $owner = userWithRole('owner');
    $clinic = Clinic::factory()->create();

    $response = $this->actingAs($owner)
        ->withHeader('User-Agent', 'Navegador de prueba/1.0')
        ->put(route('clinic.update'), [...$clinic->only(['legal_name', 'ruc', 'fiscal_address', 'ubigeo', 'phone', 'email', 'website']), 'trade_name' => 'Nuevo nombre']);

    $log = lastAudit(AuditEvent::ClinicUpdated);

    expect($log->ip)->toBe('127.0.0.1')
        ->and($log->user_agent)->toBe('Navegador de prueba/1.0')
        ->and($log->request_id)->toBe($response->headers->get('X-Request-Id'));
});

test('console operations are audited without an actor', function () {
    $this->artisan('app:create-user')
        ->expectsQuestion('Nombre completo', 'Ana Torres')
        ->expectsQuestion('Correo electrónico', 'ana@clinica.pe')
        ->expectsQuestion('Contraseña', 'una-clave-segura-123')
        ->expectsQuestion('Confirmar contraseña', 'una-clave-segura-123')
        ->assertSuccessful();

    expect(lastAudit(AuditEvent::UserCreated))
        ->actor_id->toBeNull()
        ->new_values->toEqual(['name' => 'Ana Torres', 'email' => 'ana@clinica.pe', 'all_branches' => true]);
});

test('the audit log is append-only', function () {
    $log = app(RecordAuditEvent::class)->handle(null, AuditEvent::UserCreated);

    expect(fn () => DB::transaction(fn () => DB::table('audit_logs')->where('id', $log->id)->update(['event' => 'user.updated'])))
        ->toThrow(QueryException::class, 'append-only');

    expect(fn () => DB::transaction(fn () => DB::table('audit_logs')->where('id', $log->id)->delete()))
        ->toThrow(QueryException::class, 'append-only');

    expect(fn () => DB::transaction(fn () => DB::statement('TRUNCATE audit_logs')))
        ->toThrow(QueryException::class, 'append-only');

    expect(AuditLog::query()->count())->toBe(1);
});

test('a failed change leaves no audit entry', function () {
    $owner = userWithRole('owner');
    $main = Branch::factory()->main()->create();

    // The main branch cannot be deactivated: rejected before any write.
    $this->actingAs($owner)->patch(route('branches.status.update', $main), ['is_active' => false]);

    expect(AuditLog::query()->where('event', AuditEvent::BranchStatusChanged)->exists())->toBeFalse();
});
