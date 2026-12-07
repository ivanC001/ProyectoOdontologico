<?php

use App\Http\Controllers\Patients\PatientContactController;
use App\Http\Controllers\Patients\PatientController;
use App\Http\Controllers\Patients\PatientGuardianController;
use App\Http\Controllers\Patients\PatientIdentifierController;
use App\Http\Controllers\Patients\PatientMergeController;
use App\Http\Controllers\Patients\PatientPhotoController;
use App\Http\Controllers\Patients\PatientPreferenceController;
use Illuminate\Support\Facades\Route;

// Module 07 — patients.
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('pacientes', [PatientController::class, 'index'])->name('patients.index');
    Route::get('pacientes/crear', [PatientController::class, 'create'])->name('patients.create');
    Route::post('pacientes', [PatientController::class, 'store'])->name('patients.store');

    Route::prefix('pacientes/{patient}')->whereNumber('patient')->group(function () {
        Route::get('/', [PatientController::class, 'show'])->name('patients.show');
        Route::put('/', [PatientController::class, 'update'])->name('patients.update');

        // Scoped bindings: a document, contact or representative of another
        // patient answers 404.
        Route::post('documentos', [PatientIdentifierController::class, 'store'])->name('patients.identifiers.store');
        Route::put('documentos/{identifier}', [PatientIdentifierController::class, 'update'])->whereNumber('identifier')->scopeBindings()->name('patients.identifiers.update');
        Route::delete('documentos/{identifier}', [PatientIdentifierController::class, 'destroy'])->whereNumber('identifier')->scopeBindings()->name('patients.identifiers.destroy');

        Route::post('contactos', [PatientContactController::class, 'store'])->name('patients.contacts.store');
        Route::put('contactos/{contact}', [PatientContactController::class, 'update'])->whereNumber('contact')->scopeBindings()->name('patients.contacts.update');
        Route::delete('contactos/{contact}', [PatientContactController::class, 'destroy'])->whereNumber('contact')->scopeBindings()->name('patients.contacts.destroy');

        Route::post('representantes', [PatientGuardianController::class, 'store'])->name('patients.guardians.store');
        Route::put('representantes/{guardian}', [PatientGuardianController::class, 'update'])->whereNumber('guardian')->scopeBindings()->name('patients.guardians.update');
        Route::delete('representantes/{guardian}', [PatientGuardianController::class, 'destroy'])->whereNumber('guardian')->scopeBindings()->name('patients.guardians.destroy');

        Route::put('preferencias', [PatientPreferenceController::class, 'update'])->name('patients.preferences.update');

        Route::get('foto', [PatientPhotoController::class, 'show'])->name('patients.photo.show');
        Route::post('foto', [PatientPhotoController::class, 'store'])->name('patients.photo.store');
        Route::delete('foto', [PatientPhotoController::class, 'destroy'])->name('patients.photo.destroy');

        Route::get('fusionar/{duplicate}', [PatientMergeController::class, 'create'])->whereNumber('duplicate')->name('patients.merge.create');
        Route::post('fusionar/{duplicate}', [PatientMergeController::class, 'store'])->whereNumber('duplicate')->name('patients.merge.store');
    });
});
