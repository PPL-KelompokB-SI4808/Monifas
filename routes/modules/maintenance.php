<?php

use App\Http\Controllers\Maintenance\Assignments\AssignmentController;
use App\Http\Controllers\Maintenance\Assignments\TechnicianAssignmentController;
use App\Http\Controllers\Maintenance\Officers\OfficerController;
use App\Http\Controllers\Maintenance\Schedules\ScheduleController;
use App\Http\Controllers\Maintenance\Schedules\TechnicianScheduleController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])
    ->prefix('dashboard/maintenance')
    ->name('maintenance.')
    ->group(function () {
        Route::get('assignments', [AssignmentController::class, 'index'])
            ->name('assignments.index');
        Route::get('assignments/{assignment}', [AssignmentController::class, 'show'])
            ->name('assignments.show');

        Route::middleware('role:admin,management,supervisor')->group(function () {
            Route::get('reports/{report}/assignments/create', [AssignmentController::class, 'create'])
                ->name('assignments.create');
            Route::post('assignments', [AssignmentController::class, 'store'])
                ->name('assignments.store');
            Route::patch('assignments/{assignment}/reassign', [AssignmentController::class, 'reassign'])
                ->name('assignments.reassign');
            Route::patch('assignments/{assignment}/cancel', [AssignmentController::class, 'cancel'])
                ->name('assignments.cancel');

            Route::patch('officers/{officer}/toggle-availability', [OfficerController::class, 'toggleAvailability'])
                ->name('officers.toggle-availability');
            Route::resource('officers', OfficerController::class);

            Route::patch('schedules/{schedule}/toggle-active', [ScheduleController::class, 'toggleActive'])
                ->name('schedules.toggle-active');
            Route::post('schedules/{schedule}/assign', [ScheduleController::class, 'assign'])
                ->name('schedules.assign');
            Route::resource('schedules', ScheduleController::class);
        });
    });

Route::middleware(['auth', 'role:technician'])
    ->prefix('dashboard/maintenance')
    ->name('maintenance.')
    ->group(function () {
        Route::get('my-schedules', [TechnicianScheduleController::class, 'index'])
            ->name('schedules.my-schedules.index');
        Route::get('my-tasks', [TechnicianAssignmentController::class, 'index'])
            ->name('assignments.my-tasks.index');
        Route::get('my-tasks/{assignment}', [TechnicianAssignmentController::class, 'show'])
            ->name('assignments.my-tasks.show');
        Route::post('my-tasks/{assignment}/respond', [TechnicianAssignmentController::class, 'respond'])
            ->name('assignments.my-tasks.respond');
        Route::patch('my-tasks/{assignment}/progress', [TechnicianAssignmentController::class, 'updateProgress'])
            ->name('assignments.my-tasks.progress');
    });
