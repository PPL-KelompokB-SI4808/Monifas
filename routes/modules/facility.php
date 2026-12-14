<?php

use App\Http\Controllers\Facility\Buildings\BuildingController;
use App\Http\Controllers\Facility\Facilities\FacilityController;
use App\Http\Controllers\Facility\Rooms\RoomController;
use Illuminate\Support\Facades\Route;

// 1. Akses Daftar Gedung (termasuk Pelapor / facility_user)
Route::middleware(['auth', 'verified', 'role:admin,management,supervisor,facility_user'])
    ->prefix('dashboard')
    ->name('facility.')
    ->group(function () {
        Route::resource('buildings', BuildingController::class)->only(['index']);
    });

// 2. Akses Kelola Penuh Modul Facility (Admin, Management, Supervisor)
// Wajib diletakkan SEBELUM route 'buildings.show' agar '/buildings/create' tidak tertangkap sebagai '{building}'
Route::middleware(['auth', 'verified', 'role:admin,management,supervisor'])
    ->prefix('dashboard')
    ->name('facility.')
    ->group(function () {
        Route::resource('buildings', BuildingController::class)->except(['index', 'show']);
        Route::resource('rooms', RoomController::class);
        Route::resource('facilities', FacilityController::class);
    });

// 3. Akses Detail Gedung (termasuk Pelapor / facility_user)
Route::middleware(['auth', 'verified', 'role:admin,management,supervisor,facility_user'])
    ->prefix('dashboard')
    ->name('facility.')
    ->group(function () {
        Route::resource('buildings', BuildingController::class)->only(['show']);
    });