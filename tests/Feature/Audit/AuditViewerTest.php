<?php

use App\Actions\Audit\RecordAuditEvent;
use App\Enums\AuditEvent;
use App\Models\AuditLog;
use App\Models\Role;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;

test('the audit viewer requires authentication, a verified e-mail and audit.view', function () {
    expect(Route::getRoutes()->getByName('audit.index')->gatherMiddleware())->toContain('auth', 'verified');

    $this->get(route('audit.index'))->assertRedirect(route('login'));
    $this->actingAs(userWithRole('general_admin'))->get(route('audit.index'))->assertOk();
    $this->actingAs(userWithRole('branch_admin'))->get(route('audit.index'))->assertForbidden();
    $this->actingAs(userWithRole('auditor'))->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('auth.can.viewAudit', true));
});

test('entries are listed newest first with readable labels', function () {
    $auditor = userWithRole('auditor');
    $record = app(RecordAuditEvent::class);
    $role = Role::query()->where('key', 'dentist')->firstOrFail();

    $record->handle(null, AuditEvent::UserCreated, $auditor, [], ['name' => $auditor->name]);
    $record->handle($auditor, AuditEvent::RoleUpdated, $role, ['permissions' => []], ['permissions' => ['users.view']]);

    $this->actingAs($auditor)->get(route('audit.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('audit/index')
            ->has('entries.data', 2)
            ->where('entries.data.0.event', 'role.updated')
            ->where('entries.data.0.event_label', 'Rol actualizado')
            ->where('entries.data.0.actor.id', $auditor->id)
            ->where('entries.data.0.subject', ['type' => 'role', 'id' => $role->id, 'label' => 'Odontólogo'])
            ->where('entries.data.0.new_values', ['permissions' => ['users.view']])
            ->where('entries.data.1.actor', null)
            ->has('eventOptions', count(AuditEvent::cases()))
            ->has('actorOptions'));
});

test('entries are filtered by event, actor and Lima civil dates', function () {
    $auditor = userWithRole('auditor');
    $other = userWithRole('owner');
    $record = app(RecordAuditEvent::class);

    $old = $record->handle($other, AuditEvent::BranchCreated);
    $record->handle($auditor, AuditEvent::RoleAssigned);
    $record->handle($other, AuditEvent::RoleAssigned);

    // 2026-12-01 00:30 in Lima is 2026-12-01 05:30 UTC. The append-only
    // trigger forbids UPDATE, so the date is set with a fresh insert.
    DB::table('audit_logs')->insert(['occurred_at' => '2026-12-01 05:30:00+00', 'event' => 'branch.updated', 'actor_id' => $other->id]);

    $this->actingAs($auditor)->get(route('audit.index', ['event' => 'role.assigned']))
        ->assertInertia(fn (Assert $page) => $page->has('entries.data', 2)->where('filters.event', 'role.assigned'));

    $this->actingAs($auditor)->get(route('audit.index', ['event' => 'role.assigned', 'actor_id' => $other->id]))
        ->assertInertia(fn (Assert $page) => $page->has('entries.data', 1));

    $this->actingAs($auditor)->get(route('audit.index', ['from' => '2026-12-01', 'to' => '2026-12-01']))
        ->assertInertia(fn (Assert $page) => $page->has('entries.data', 1)->where('entries.data.0.event', 'branch.updated'));

    $this->actingAs($auditor)->get(route('audit.index', ['to' => '2026-11-30']))
        ->assertInertia(fn (Assert $page) => $page->has('entries.data', 0));

    expect($old->exists)->toBeTrue();
});

test('invalid filters are rejected', function (array $query, string $errorKey) {
    $this->actingAs(userWithRole('auditor'))
        ->get(route('audit.index', $query))
        ->assertSessionHasErrors($errorKey);
})->with([
    'unknown event' => [['event' => 'patient.deleted'], 'event'],
    'bad date' => [['from' => '01/12/2026'], 'from'],
    'range end before start' => [['from' => '2026-12-05', 'to' => '2026-12-01'], 'to'],
    'unknown actor' => [['actor_id' => 999999], 'actor_id'],
]);

test('the viewer paginates with a cursor (50 per page)', function () {
    $auditor = userWithRole('auditor');
    $record = app(RecordAuditEvent::class);

    foreach (range(1, 51) as $ignored) {
        $record->handle(null, AuditEvent::UserCreated);
    }

    $nextCursor = null;

    $this->actingAs($auditor)->get(route('audit.index'))
        ->assertInertia(function (Assert $page) use (&$nextCursor) {
            $page->has('entries.data', 50)->whereNot('entries.next_cursor', null);
            $nextCursor = $page->toArray()['props']['entries']['next_cursor'];
        });

    $this->actingAs($auditor)->get(route('audit.index', ['cursor' => $nextCursor]))
        ->assertInertia(fn (Assert $page) => $page->has('entries.data', 1)->where('entries.next_cursor', null));

    expect(AuditLog::query()->count())->toBe(51);
});
