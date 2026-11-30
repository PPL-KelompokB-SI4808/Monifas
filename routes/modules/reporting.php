<?php

use App\Http\Controllers\Home\PublicReportController;
use App\Http\Controllers\Reporting\ReportPriorities\ReportPriorityController;
use App\Http\Controllers\Reporting\Reports\ReportController;
use Illuminate\Support\Facades\Route;

// Route publik — dapat diakses tanpa login (laporan dari halaman beranda)
Route::prefix('public/reporting')->name('reporting.public.')->group(function () {
    Route::post('reports', [PublicReportController::class, 'store'])->name('store');
    Route::get('buildings', [PublicReportController::class, 'buildingsByLocation'])->name('buildings');
    Route::get('rooms', [PublicReportController::class, 'roomsByBuilding'])->name('rooms');
    Route::get('facilities', [PublicReportController::class, 'facilitiesByRoom'])->name('facilities');
});

Route::middleware(['auth'])->prefix('dashboard/reporting')->name('reporting.')->group(function () {
    // Reports (PBI-RPT-01)
    Route::middleware('permission:reporting.reports.create')->group(function () {
        Route::get('reports/create', [ReportController::class, 'create'])->name('reports.create');
        Route::post('reports', [ReportController::class, 'store'])->name('reports.store');
    });

    Route::post('reports/{report}/verify', [ReportController::class, 'verify'])
        ->middleware('permission:reporting.reports.verify')
        ->name('reports.verify');

    Route::middleware('permission:reporting.reports.view')->group(function () {
        Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('reports/{report}', [ReportController::class, 'show'])->name('reports.show');
        Route::get('reports/{report}/edit', [ReportController::class, 'edit'])->name('reports.edit');
        Route::match(['put', 'patch'], 'reports/{report}', [ReportController::class, 'update'])->name('reports.update');
        Route::delete('reports/{report}', [ReportController::class, 'destroy'])->name('reports.destroy');
    });

    // Report Priorities (PBI-RPT-02)
    Route::middleware('role:admin,management,supervisor')->group(function () {
        Route::post('report-priorities/sync-order', [ReportPriorityController::class, 'syncOrder'])->name('report-priorities.sync-order');
        Route::patch('report-priorities/{report_priority}/toggle-status', [ReportPriorityController::class, 'toggleStatus'])->name('report-priorities.toggle-status');
        Route::resource('report-priorities', ReportPriorityController::class);
    });
});
