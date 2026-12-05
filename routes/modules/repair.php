<?php

use App\Http\Controllers\Repair\costs\RepairCostController;
use App\Http\Controllers\Repair\materials\RepairMaterialController;
use App\Http\Controllers\Repair\repairs\RepairController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:admin,management,supervisor,technician'])
    ->prefix('dashboard/repair/repairs')
    ->name('repair.repairs.')
    ->group(function () {
        Route::get('/', [RepairController::class, 'index'])
            ->name('index');

        Route::get('/create', [RepairController::class, 'create'])
            ->name('create');

        Route::post('/', [RepairController::class, 'store'])
            ->name('store');

        Route::get('/{repair}', [RepairController::class, 'show'])
            ->name('show');

        Route::get('/{repair}/edit', [RepairController::class, 'edit'])
            ->name('edit');

        Route::put('/{repair}', [RepairController::class, 'update'])
            ->name('update');

        Route::delete('/{repair}', [RepairController::class, 'destroy'])
            ->name('destroy');
    });
// ROUTE MATERIALS
Route::middleware(['auth'])->group(function () {
    Route::prefix('dashboard/repair/repairs/{repair}/materials')
        ->name('repair.materials.')
        ->group(function () {
            Route::get('/', [RepairMaterialController::class, 'index'])
                ->name('index');

            Route::get('/create', [RepairMaterialController::class, 'create'])
                ->name('create');
        });

    Route::prefix('dashboard/repair/materials')
        ->name('repair.materials.')
        ->group(function () {
            Route::post('/', [RepairMaterialController::class, 'store'])
                ->name('store');

            Route::get('/{material}/edit', [RepairMaterialController::class, 'edit'])
                ->name('edit');

            Route::put('/{material}', [RepairMaterialController::class, 'update'])
                ->name('update');

            Route::delete('/{material}', [RepairMaterialController::class, 'destroy'])
                ->name('destroy');
        });
});
// ROUTE COSTS
Route::middleware(['auth'])
    ->prefix('dashboard/repair/costs')
    ->name('repair.costs.')
    ->group(function () {
        Route::get('/', [RepairCostController::class, 'index'])
            ->name('index');

        Route::get('/repair/{repair}/create', [RepairCostController::class, 'create'])
            ->name('create');

        Route::post('/', [RepairCostController::class, 'store'])
            ->name('store');

        Route::get('/{repairCost}', [RepairCostController::class, 'show'])
            ->name('show');

        Route::get('/{repairCost}/edit', [RepairCostController::class, 'edit'])
            ->name('edit');

        Route::put('/{repairCost}', [RepairCostController::class, 'update'])
            ->name('update');

        Route::delete('/{repairCost}', [RepairCostController::class, 'destroy'])
            ->name('destroy');
    });
