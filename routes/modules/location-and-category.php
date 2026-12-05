<?php

use App\Http\Controllers\LocationAndCategory\DamageCategories\DamageCategoryController;
use App\Http\Controllers\LocationAndCategory\FacilityCategories\FacilityCategoryController;
use App\Http\Controllers\LocationAndCategory\Locations\AreaZoneController;
use App\Http\Controllers\LocationAndCategory\Locations\LocationController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:admin'])
    ->prefix('dashboard/location-and-category')
    ->name('location-and-category.')
    ->group(function () {
        // Locations (Write - Admin only)
        Route::get('locations/create', [LocationController::class, 'create'])->name('locations.create');
        Route::post('locations', [LocationController::class, 'store'])->name('locations.store');
        Route::get('locations/{location}/edit', [LocationController::class, 'edit'])->name('locations.edit');
        Route::match(['put', 'patch'], 'locations/{location}', [LocationController::class, 'update'])->name('locations.update');
        Route::delete('locations/{location}', [LocationController::class, 'destroy'])->name('locations.destroy');
        Route::patch('locations/{location}/toggle-status', [LocationController::class, 'toggleStatus'])->name('locations.toggle-status');

        // Area Zones & Coverage (Write - Admin only)
        Route::get('area-zones/create', [AreaZoneController::class, 'create'])->name('area-zones.create');
        Route::post('area-zones', [AreaZoneController::class, 'store'])->name('area-zones.store');
        Route::get('area-zones/{area_zone}/edit', [AreaZoneController::class, 'edit'])->name('area-zones.edit');
        Route::match(['put', 'patch'], 'area-zones/{area_zone}', [AreaZoneController::class, 'update'])->name('area-zones.update');
        Route::delete('area-zones/{area_zone}', [AreaZoneController::class, 'destroy'])->name('area-zones.destroy');
        Route::patch('area-zones/{area_zone}/toggle-status', [AreaZoneController::class, 'toggleStatus'])->name('area-zones.toggle-status');

        // Facility Categories (Write - Admin only)
        Route::get('facility-categories/create', [FacilityCategoryController::class, 'create'])->name('facility-categories.create');
        Route::post('facility-categories', [FacilityCategoryController::class, 'store'])->name('facility-categories.store');
        Route::get('facility-categories/{facility_category}/edit', [FacilityCategoryController::class, 'edit'])->name('facility-categories.edit');
        Route::match(['put', 'patch'], 'facility-categories/{facility_category}', [FacilityCategoryController::class, 'update'])->name('facility-categories.update');
        Route::delete('facility-categories/{facility_category}', [FacilityCategoryController::class, 'destroy'])->name('facility-categories.destroy');
        Route::patch('facility-categories/{facility_category}/toggle-status', [FacilityCategoryController::class, 'toggleStatus'])->name('facility-categories.toggle-status');

        // Damage Categories (Write - Admin only)
        Route::get('damage-categories/create', [DamageCategoryController::class, 'create'])->name('damage-categories.create');
        Route::post('damage-categories', [DamageCategoryController::class, 'store'])->name('damage-categories.store');
        Route::get('damage-categories/{damage_category}/edit', [DamageCategoryController::class, 'edit'])->name('damage-categories.edit');
        Route::match(['put', 'patch'], 'damage-categories/{damage_category}', [DamageCategoryController::class, 'update'])->name('damage-categories.update');
        Route::delete('damage-categories/{damage_category}', [DamageCategoryController::class, 'destroy'])->name('damage-categories.destroy');
        Route::patch('damage-categories/{damage_category}/toggle-status', [DamageCategoryController::class, 'toggleStatus'])->name('damage-categories.toggle-status');
    });

Route::middleware(['auth', 'role:admin,management,supervisor'])
    ->prefix('dashboard/location-and-category')
    ->name('location-and-category.')
    ->group(function () {
        // Read-Only Access for Admin, Management, and Supervisor
        Route::get('locations', [LocationController::class, 'index'])->name('locations.index');
        Route::get('locations/{location}', [LocationController::class, 'show'])->name('locations.show');

        Route::get('area-zones', [AreaZoneController::class, 'index'])->name('area-zones.index');
        Route::get('area-zones/{area_zone}', [AreaZoneController::class, 'show'])->name('area-zones.show');

        Route::get('facility-categories', [FacilityCategoryController::class, 'index'])->name('facility-categories.index');
        Route::get('facility-categories/{facility_category}', [FacilityCategoryController::class, 'show'])->name('facility-categories.show');

        Route::get('damage-categories', [DamageCategoryController::class, 'index'])->name('damage-categories.index');
        Route::get('damage-categories/{damage_category}', [DamageCategoryController::class, 'show'])->name('damage-categories.show');
    });
