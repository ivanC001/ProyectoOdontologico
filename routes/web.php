<?php

use App\Http\Controllers\Clinic\ClinicController;
use App\Http\Controllers\Clinic\ClinicLogoController;
use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'public/home')->name('home');

// Public: the logo is shown on the login screen and the public website.
Route::get('clinica/logo', ClinicLogoController::class)->name('clinic.logo');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::get('clinica', [ClinicController::class, 'edit'])->name('clinic.edit');
    Route::put('clinica', [ClinicController::class, 'update'])->name('clinic.update');
});

require __DIR__.'/settings.php';
