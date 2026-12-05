<?php

use App\Models\Branch;
use App\Models\User;
use App\Services\BranchAccess;
use Inertia\Testing\AssertableInertia as Assert;

test('users with general access see every active branch, main first', function () {
    $main = Branch::factory()->main()->create(['name' => 'Sede Zeta']);
    $other = Branch::factory()->create(['name' => 'Sede Alfa']);
    Branch::factory()->inactive()->create();

    $this->actingAs(User::factory()->withAllBranches()->create())
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('branchContext.available', 2)
            ->where('branchContext.available.0.id', $main->id)
            ->where('branchContext.available.1.id', $other->id)
            ->where('branchContext.current.id', $main->id)
        );
});

test('users with limited access only see their active assigned branches', function () {
    Branch::factory()->main()->create();
    $assigned = Branch::factory()->create();
    $inactiveAssigned = Branch::factory()->inactive()->create();
    $user = User::factory()->create();
    $user->branches()->attach([$assigned->id, $inactiveAssigned->id]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('branchContext.available', 1)
            ->where('branchContext.available.0.id', $assigned->id)
            ->where('branchContext.current.id', $assigned->id)
        );
});

test('users without assigned branches have no current branch', function () {
    Branch::factory()->main()->create();

    $this->actingAs(User::factory()->create())
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('branchContext.available', [])
            ->where('branchContext.current', null)
        );
});

test('a user can switch to an accessible branch', function () {
    Branch::factory()->main()->create();
    $other = Branch::factory()->create();
    $user = User::factory()->withAllBranches()->create();

    $this->actingAs($user)
        ->from(route('dashboard'))
        ->put(route('current-branch.update'), ['branch_id' => $other->id])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('dashboard'))
        ->assertSessionHas(BranchAccess::SESSION_KEY, $other->id);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('branchContext.current.id', $other->id));
});

test('a user cannot switch to a branch they cannot access', function () {
    $main = Branch::factory()->main()->create();
    $forbidden = Branch::factory()->create();
    $inactive = Branch::factory()->inactive()->create();
    $user = User::factory()->create();
    $user->branches()->attach([$main->id, $inactive->id]);

    foreach ([$forbidden->id, $inactive->id, 999] as $branchId) {
        $this->actingAs($user)
            ->put(route('current-branch.update'), ['branch_id' => $branchId])
            ->assertSessionHasErrors(['branch_id' => 'No tienes acceso a esa sucursal.']);
    }
});

test('the current branch falls back when it is deactivated', function () {
    $main = Branch::factory()->main()->create();
    $other = Branch::factory()->create();
    $user = User::factory()->withAllBranches()->create();

    $this->actingAs($user)->put(route('current-branch.update'), ['branch_id' => $other->id]);
    $other->forceFill(['is_active' => false])->save();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('branchContext.current.id', $main->id));
});

test('guests receive no branch context', function () {
    $this->get(route('home'))
        ->assertInertia(fn (Assert $page) => $page->where('branchContext', null));
});
