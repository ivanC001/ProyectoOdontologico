<?php

use App\Http\Controllers\Resources\DentalChairController;
use App\Http\Controllers\Resources\DentalRoomController;
use App\Http\Controllers\Resources\EquipmentController;
use App\Http\Controllers\Resources\MaintenanceRecordController;
use App\Http\Controllers\Resources\ResourceBlockController;
use App\Http\Controllers\Resources\ResourceStatusController;
use Illuminate\Support\Facades\Route;

// Module 06 — rooms, chairs and equipment.
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('consultorios', [DentalRoomController::class, 'index'])->name('rooms.index');
    Route::get('consultorios/crear', [DentalRoomController::class, 'create'])->name('rooms.create');
    Route::post('consultorios', [DentalRoomController::class, 'store'])->name('rooms.store');

    Route::prefix('consultorios/{room}')->whereNumber('room')->group(function () {
        Route::get('/', [DentalRoomController::class, 'show'])->name('rooms.show');
        Route::put('/', [DentalRoomController::class, 'update'])->name('rooms.update');
        Route::patch('estado', [ResourceStatusController::class, 'room'])->name('rooms.status.update');
        Route::post('sillones', [DentalChairController::class, 'store'])->name('rooms.chairs.store');
        // Scoped bindings: the chair must belong to {room} (another room's chair → 404).
        Route::put('sillones/{chair}', [DentalChairController::class, 'update'])->whereNumber('chair')->scopeBindings()->name('rooms.chairs.update');
        Route::patch('sillones/{chair}/estado', [ResourceStatusController::class, 'chair'])->whereNumber('chair')->scopeBindings()->name('rooms.chairs.status.update');
        Route::post('bloqueos', [ResourceBlockController::class, 'storeForRoom'])->name('rooms.blocks.store');
        Route::post('mantenimientos', [MaintenanceRecordController::class, 'storeForRoom'])->name('rooms.maintenance.store');
    });

    Route::get('equipos', [EquipmentController::class, 'index'])->name('equipment.index');
    Route::get('equipos/crear', [EquipmentController::class, 'create'])->name('equipment.create');
    Route::post('equipos', [EquipmentController::class, 'store'])->name('equipment.store');

    Route::prefix('equipos/{equipment}')->whereNumber('equipment')->group(function () {
        Route::get('/', [EquipmentController::class, 'show'])->name('equipment.show');
        Route::put('/', [EquipmentController::class, 'update'])->name('equipment.update');
        Route::patch('estado', [ResourceStatusController::class, 'equipment'])->name('equipment.status.update');
        Route::post('bloqueos', [ResourceBlockController::class, 'storeForEquipment'])->name('equipment.blocks.store');
        Route::post('mantenimientos', [MaintenanceRecordController::class, 'storeForEquipment'])->name('equipment.maintenance.store');
    });

    Route::patch('bloqueos/{block}/cancelar', [ResourceBlockController::class, 'cancel'])->whereNumber('block')->name('resource-blocks.cancel');
});
