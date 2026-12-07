<?php

use App\Http\Controllers\Staff\EmployeeAbsenceController;
use App\Http\Controllers\Staff\EmployeeController;
use App\Http\Controllers\Staff\EmployeeDocumentController;
use App\Http\Controllers\Staff\EmployeeStatusController;
use App\Http\Controllers\Staff\ProfessionalCommissionController;
use App\Http\Controllers\Staff\ProfessionalScheduleController;
use App\Http\Controllers\Staff\SpecialtyController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('personal', [EmployeeController::class, 'index'])->name('staff.index');
    Route::get('personal/crear', [EmployeeController::class, 'create'])->name('staff.create');
    Route::post('personal', [EmployeeController::class, 'store'])->name('staff.store');
    Route::get('personal/especialidades', [SpecialtyController::class, 'index'])->name('staff.specialties.index');
    Route::post('personal/especialidades', [SpecialtyController::class, 'store'])->name('staff.specialties.store');
    Route::put('personal/especialidades/{specialty}', [SpecialtyController::class, 'update'])->whereNumber('specialty')->name('staff.specialties.update');
    Route::prefix('personal/{employee}')->whereNumber('employee')->group(function () {
        Route::get('/', [EmployeeController::class, 'show'])->name('staff.show');
        Route::put('/', [EmployeeController::class, 'update'])->name('staff.update');
        Route::patch('estado', [EmployeeStatusController::class, 'update'])->name('staff.status.update');
        Route::put('horario', [ProfessionalScheduleController::class, 'update'])->name('staff.schedule.update');
        Route::post('ausencias', [EmployeeAbsenceController::class, 'store'])->name('staff.absences.store');
        Route::patch('ausencias/{absence}/cancelar', [EmployeeAbsenceController::class, 'cancel'])->whereNumber('absence')->name('staff.absences.cancel');
        Route::post('documentos', [EmployeeDocumentController::class, 'store'])->name('staff.documents.store');
        Route::get('documentos/{document}/descargar', [EmployeeDocumentController::class, 'download'])->whereNumber('document')->name('staff.documents.download');
        Route::patch('documentos/{document}/archivar', [EmployeeDocumentController::class, 'archive'])->whereNumber('document')->name('staff.documents.archive');
        Route::post('comisiones', [ProfessionalCommissionController::class, 'store'])->name('staff.commissions.store');
        Route::patch('comisiones/{commission}/cerrar', [ProfessionalCommissionController::class, 'end'])->whereNumber('commission')->name('staff.commissions.end');
    });
});
