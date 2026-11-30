<?php

use App\Http\Controllers\Supporting\Announcements\AnnouncementController;
use App\Http\Controllers\Supporting\Campaigns\CampaignController;
use App\Http\Controllers\Supporting\Feedback\FeedbackController;
use Illuminate\Support\Facades\Route;

// Announcement & Campaign Management (Admin & Management full CRUD; Supervisor read-only)
Route::middleware(['auth'])
    ->prefix('dashboard/supporting')
    ->name('supporting.')
    ->group(function () {
        Route::middleware('role:admin,management')->group(function () {
            Route::get('announcements/create', [AnnouncementController::class, 'create'])->name('announcements.create');
            Route::post('announcements', [AnnouncementController::class, 'store'])->name('announcements.store');
            Route::get('announcements/{announcement}/edit', [AnnouncementController::class, 'edit'])->name('announcements.edit');
            Route::match(['put', 'patch'], 'announcements/{announcement}', [AnnouncementController::class, 'update'])->name('announcements.update');
            Route::delete('announcements/{announcement}', [AnnouncementController::class, 'destroy'])->name('announcements.destroy');
            Route::patch('announcements/{announcement}/archive', [AnnouncementController::class, 'archive'])->name('announcements.archive');

            Route::get('campaigns/create', [CampaignController::class, 'create'])->name('campaigns.create');
            Route::post('campaigns', [CampaignController::class, 'store'])->name('campaigns.store');
            Route::get('campaigns/{campaign}/edit', [CampaignController::class, 'edit'])->name('campaigns.edit');
            Route::match(['put', 'patch'], 'campaigns/{campaign}', [CampaignController::class, 'update'])->name('campaigns.update');
            Route::delete('campaigns/{campaign}', [CampaignController::class, 'destroy'])->name('campaigns.destroy');
            Route::patch('campaigns/{campaign}/cancel', [CampaignController::class, 'cancel'])->name('campaigns.cancel');
        });

        Route::middleware('role:admin,management,supervisor')->group(function () {
            Route::get('announcements', [AnnouncementController::class, 'index'])->name('announcements.index');
            Route::get('announcements/{announcement}', [AnnouncementController::class, 'show'])->name('announcements.show');

            Route::get('campaigns', [CampaignController::class, 'index'])->name('campaigns.index');
            Route::get('campaigns/{campaign}', [CampaignController::class, 'show'])->name('campaigns.show');
        });

        // Feedback Management Routes
        Route::post('feedback/{feedback}/respond', [FeedbackController::class, 'respond'])
            ->middleware('role:admin,management,supervisor')
            ->name('feedback.respond');

        Route::middleware('role:admin,management,supervisor,facility_user')->group(function () {
            Route::get('feedback/create', [FeedbackController::class, 'create'])->name('feedback.create');
            Route::post('feedback', [FeedbackController::class, 'store'])->name('feedback.store');
            Route::get('feedback/{feedback}/edit', [FeedbackController::class, 'edit'])->name('feedback.edit');
            Route::match(['put', 'patch'], 'feedback/{feedback}', [FeedbackController::class, 'update'])->name('feedback.update');
            Route::delete('feedback/{feedback}', [FeedbackController::class, 'destroy'])->name('feedback.destroy');
        });

        Route::middleware('permission:supporting.feedback.view')->group(function () {
            Route::get('feedback', [FeedbackController::class, 'index'])->name('feedback.index');
            Route::get('feedback/{feedback}', [FeedbackController::class, 'show'])->name('feedback.show');
        });
    });
