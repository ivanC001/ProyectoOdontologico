<?php

use App\Http\Controllers\Auth\AcceptInvitationController;
use App\Http\Controllers\Branch\BranchController;
use App\Http\Controllers\Branch\BranchScheduleCopyController;
use App\Http\Controllers\Branch\BranchStatusController;
use App\Http\Controllers\Clinic\ClinicController;
use App\Http\Controllers\Clinic\ClinicLogoController;
use App\Http\Controllers\Clinic\ClinicScheduleController;
use App\Http\Controllers\CurrentBranchController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\User\UserController;
use App\Http\Controllers\User\UserInvitationController;
use App\Http\Controllers\User\UserStatusController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'public/home')->name('home');

// Public: the logo is shown on the login screen and the public website.
Route::get('clinica/logo', ClinicLogoController::class)->name('clinic.logo');

// Module 03 — invitation acceptance (guests only; POST is rate limited).
Route::middleware('guest')->group(function () {
    Route::get('invitacion/{token}', [AcceptInvitationController::class, 'show'])->name('invitation.show');
    Route::post('invitacion', [AcceptInvitationController::class, 'store'])->name('invitation.store');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    // Current branch for the session (header selector).
    Route::put('sucursal-activa', [CurrentBranchController::class, 'update'])->name('current-branch.update');

    // Module 01 — clinic general settings.
    Route::get('clinica', [ClinicController::class, 'edit'])->name('clinic.edit');
    Route::put('clinica', [ClinicController::class, 'update'])->name('clinic.update');
    Route::put('clinica/horario', [ClinicScheduleController::class, 'update'])->name('clinic.schedule.update');

    // Module 02 — branches.
    Route::get('sucursales', [BranchController::class, 'index'])->name('branches.index');
    Route::get('sucursales/crear', [BranchController::class, 'create'])->name('branches.create');
    Route::post('sucursales', [BranchController::class, 'store'])->name('branches.store');
    Route::get('sucursales/{branch}', [BranchController::class, 'show'])->whereNumber('branch')->name('branches.show');
    Route::put('sucursales/{branch}', [BranchController::class, 'update'])->whereNumber('branch')->name('branches.update');
    Route::patch('sucursales/{branch}/estado', [BranchStatusController::class, 'update'])->whereNumber('branch')->name('branches.status.update');
    Route::post('sucursales/{branch}/horario/copiar', [BranchScheduleCopyController::class, 'store'])->whereNumber('branch')->name('branches.schedule.copy');

    // Module 03 — staff accounts.
    Route::get('usuarios', [UserController::class, 'index'])->name('users.index');
    Route::get('usuarios/crear', [UserController::class, 'create'])->name('users.create');
    Route::post('usuarios', [UserController::class, 'store'])->name('users.store');
    Route::get('usuarios/{user}', [UserController::class, 'show'])->whereNumber('user')->name('users.show');
    Route::put('usuarios/{user}', [UserController::class, 'update'])->whereNumber('user')->name('users.update');
    Route::patch('usuarios/{user}/estado', [UserStatusController::class, 'update'])->whereNumber('user')->name('users.status.update');
    Route::post('usuarios/{user}/invitacion', [UserInvitationController::class, 'store'])->whereNumber('user')->name('users.invitation.store');
});

require __DIR__.'/settings.php';
