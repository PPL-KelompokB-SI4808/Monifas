<?php

use App\Http\Controllers\MonitoringAndAnalytic\Dashboard\DashboardController;
use App\Http\Controllers\MonitoringAndAnalytic\MaintenanceReport\MaintenanceReportController;
use App\Http\Controllers\MonitoringAndAnalytic\SlaMonitoring\SlaMonitoringController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])
    ->prefix('dashboard/monitoring-and-analytic')
    ->name('monitoring-and-analytic.')
    ->group(function () {
        Route::get('dashboard', [DashboardController::class, 'index'])
            ->middleware('permission:monitoring.dashboard.view')
            ->name('dashboard.index');

        Route::get('maintenance-report', [MaintenanceReportController::class, 'index'])
            ->middleware('permission:monitoring.maintenance-report.view')
            ->name('maintenance-report.index');
        Route::get('maintenance-report/export', [MaintenanceReportController::class, 'export'])
            ->middleware('permission:monitoring.maintenance-report.export')
            ->name('maintenance-report.export');

        Route::get('sla-monitoring', [SlaMonitoringController::class, 'index'])
            ->name('sla-monitoring.index');
    });
