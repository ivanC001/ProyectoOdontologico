<?php

use App\Http\Controllers\Branch\BranchController;
use App\Http\Controllers\Branch\BranchScheduleCopyController;
use App\Http\Controllers\Branch\BranchStatusController;
use App\Http\Controllers\Clinic\ClinicController;
use App\Http\Controllers\Clinic\ClinicLogoController;
use App\Http\Controllers\Clinic\ClinicScheduleController;
use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'public/home')->name('home');

// Public: the logo is shown on the login screen and the public website.
Route::get('clinica/logo', ClinicLogoController::class)->name('clinic.logo');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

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
});

require __DIR__.'/settings.php';
