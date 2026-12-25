<?php

declare(strict_types=1);

use App\Modules\TeacherPortal\Http\Controllers\TeacherPortalController;
use Illuminate\Support\Facades\Route;

// Phase 23: Teacher Portal
Route::prefix('teacher')
    ->name('teacher.')
    ->middleware(['auth', 'permission:teacher_portal.access'])
    ->group(static function (): void {
        Route::get('/', [TeacherPortalController::class, 'index'])
            ->name('dashboard');

        Route::get('/students/{student}', [TeacherPortalController::class, 'showStudent'])
            ->name('students.show');

        Route::post('/notes', [TeacherPortalController::class, 'storeNote'])
            ->middleware('throttle:30,1')
            ->name('notes.store');

        Route::delete('/notes/{teacherNote}', [TeacherPortalController::class, 'destroyNote'])
            ->middleware('throttle:30,1')
            ->name('notes.destroy');

        Route::post('/referrals', [TeacherPortalController::class, 'storeReferral'])
            ->middleware('throttle:20,1')
            ->name('referrals.store');

        Route::post('/requests', [TeacherPortalController::class, 'storeRequest'])
            ->middleware('throttle:20,1')
            ->name('requests.store');

        Route::post('/requests/{teacherRequest}/cancel', [TeacherPortalController::class, 'cancelRequest'])
            ->middleware('throttle:20,1')
            ->name('requests.cancel');

        Route::get('/requests/attachments/{attachment}/download', [TeacherPortalController::class, 'downloadAttachment'])
            ->middleware('throttle:30,1')
            ->name('requests.attachments.download');

        Route::post('/preferences', [TeacherPortalController::class, 'updatePreferences'])
            ->middleware('throttle:20,1')
            ->name('preferences.update');
    });
