<?php

declare(strict_types=1);

use App\Modules\Portals\Http\Controllers\GuardianPortalAccessController;
use App\Modules\Portals\Http\Controllers\ParentPortalController;
use App\Modules\Portals\Http\Controllers\StudentPortalController;
use Illuminate\Support\Facades\Route;

// Student Portal (Stage 15 + Batch 2 Overhaul)
Route::prefix('portal/student')
    ->name('portal.student.')
    ->middleware(['auth', 'permission:portal.student.access'])
    ->group(static function (): void {
        Route::get('/', [StudentPortalController::class, 'index'])->name('home');
        Route::get('/subjects', [StudentPortalController::class, 'subjects'])->name('subjects');
        Route::get('/subjects/{subject}', [StudentPortalController::class, 'subjectWorkspace'])->name('subjects.show');
        Route::get('/homework', [StudentPortalController::class, 'homework'])->name('homework');
        Route::get('/timetable', [StudentPortalController::class, 'timetable'])->name('timetable');
        Route::get('/attendance', [StudentPortalController::class, 'attendance'])->name('attendance');
        Route::get('/exam-card', [StudentPortalController::class, 'examCard'])->name('exam-card');
        Route::get('/results', [StudentPortalController::class, 'results'])->name('results');
        Route::get('/teachers', [StudentPortalController::class, 'teachers'])->name('teachers');
        Route::get('/transfers', [StudentPortalController::class, 'transfers'])->name('transfers');
        Route::post('/transfers', [StudentPortalController::class, 'storeTransfer'])
            ->middleware('throttle:10,1')
            ->name('transfers.store');
        Route::get('/lost-and-found', [StudentPortalController::class, 'lostAndFound'])->name('lost-and-found');
        Route::get('/notifications', [StudentPortalController::class, 'notifications'])->name('notifications');
        Route::get('/profile', [StudentPortalController::class, 'profile'])->name('profile');
        Route::get('/documents/{document}/download', [StudentPortalController::class, 'downloadDocument'])
            ->middleware('throttle:30,1')
            ->name('documents.download');
        Route::post('/preferences', [StudentPortalController::class, 'updatePreferences'])
            ->middleware('throttle:20,1')
            ->name('preferences.update');
    });

// Parent Portal (Stage 15 + Batch 5 Workspace Overhaul)
Route::prefix('portal/parent')
    ->name('portal.parent.')
    ->middleware(['auth', 'permission:portal.parent.access'])
    ->group(static function (): void {
        Route::get('/', [ParentPortalController::class, 'index'])->name('home');
        Route::get('/children', [ParentPortalController::class, 'children'])->name('children');
        Route::get('/attendance', [ParentPortalController::class, 'attendance'])->name('attendance');
        Route::get('/timetable', [ParentPortalController::class, 'timetable'])->name('timetable');
        Route::get('/homework', [ParentPortalController::class, 'homework'])->name('homework');
        Route::get('/online-exams', [ParentPortalController::class, 'onlineExams'])->name('online-exams');
        Route::get('/exam-schedule', [ParentPortalController::class, 'examSchedule'])->name('exam-schedule');
        Route::get('/results', [ParentPortalController::class, 'results'])->name('results');
        Route::get('/fees', [ParentPortalController::class, 'fees'])->name('fees');
        Route::get('/payments', [ParentPortalController::class, 'payments'])->name('payments');
        Route::get('/requests', [ParentPortalController::class, 'requests'])->name('requests');
        Route::get('/transfers', [ParentPortalController::class, 'transfers'])->name('transfers');
        Route::post('/transfers', [ParentPortalController::class, 'storeTransfer'])
            ->middleware('throttle:10,1')
            ->name('transfers.store');
        Route::get('/summons', [ParentPortalController::class, 'summons'])->name('summons');
        Route::post('/summons/{summons}/acknowledge', [ParentPortalController::class, 'acknowledgeSummons'])
            ->middleware('throttle:20,1')
            ->name('summons.acknowledge');
        Route::post('/summons/{summons}/reschedule', [ParentPortalController::class, 'rescheduleSummons'])
            ->middleware('throttle:10,1')
            ->name('summons.reschedule');
        Route::get('/lost-and-found', [ParentPortalController::class, 'lostAndFound'])->name('lost-and-found');
        Route::get('/notifications', [ParentPortalController::class, 'notifications'])->name('notifications');
        Route::post('/notifications/{notificationId}/read', [ParentPortalController::class, 'markNotificationRead'])
            ->middleware('throttle:30,1')
            ->name('notifications.read');
        Route::post('/notifications/read-all', [ParentPortalController::class, 'markAllNotificationsRead'])
            ->middleware('throttle:15,1')
            ->name('notifications.read-all');
        Route::get('/profile', [ParentPortalController::class, 'profile'])->name('profile');
        Route::get('/documents/{document}/download', [ParentPortalController::class, 'downloadDocument'])
            ->middleware('throttle:30,1')
            ->name('documents.download');
        Route::get('/financial-documents/{document}/download', [ParentPortalController::class, 'downloadFinancialDocument'])
            ->middleware('throttle:30,1')
            ->name('financial-documents.download');
        Route::post('/requests', [ParentPortalController::class, 'storeRequest'])
            ->middleware(['permission:portal.requests.create', 'throttle:20,1'])
            ->name('requests.store');
        Route::post('/requests/{studentRequest}/reply', [ParentPortalController::class, 'replyToRequest'])
            ->middleware('throttle:30,1')
            ->name('requests.reply');
        Route::post('/preferences', [ParentPortalController::class, 'updatePreferences'])
            ->middleware('throttle:20,1')
            ->name('preferences.update');
    });

// Admin Guardian Portal Access Control (Stage 15)
Route::prefix('portal/admin')
    ->name('portal.admin.')
    ->middleware(['auth', 'permission:portal.guardian_access.manage'])
    ->group(static function (): void {
        Route::post('/guardians/{studentGuardian}/block', [GuardianPortalAccessController::class, 'setBlock'])
            ->name('guardians.block');
    });

// Legacy /guardian entry redirect (Addendum #11) — preserves /guardian/attendance, /guardian/learning, /guardian/summons
Route::middleware(['auth'])->group(static function (): void {
    Route::get('/guardian', static fn () => redirect()->route('portal.parent.home', status: 302))
        ->name('guardian.legacy.redirect');
});
