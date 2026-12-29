<?php

declare(strict_types=1);

use App\Modules\Attendance\Http\Controllers\GateMovementController;
use App\Modules\Examinations\Http\Controllers\ExamTimetableController;
use App\Modules\Finance\Http\Controllers\ParentCheckoutController;
use App\Modules\Portals\Http\Controllers\GuardianPortalAccessController;
use App\Modules\Portals\Http\Controllers\ParentPortalController;
use App\Modules\Portals\Http\Controllers\StudentPortalController;
use App\Modules\Portals\Http\Middleware\EnsureSelectedChildNotSuspended;
use App\Modules\Portals\Http\Middleware\EnsureStudentPlatformNotSuspended;
use Illuminate\Support\Facades\Route;

// Student Portal (Stage 15 + Batch 2 Overhaul + Phase 9 Suspension Lock)
Route::prefix('portal/student')
    ->name('portal.student.')
    ->middleware(['auth', 'permission:portal.student.access'])
    ->group(static function (): void {
        Route::get('/suspended', [StudentPortalController::class, 'suspended'])->name('suspended');

        Route::middleware([EnsureStudentPlatformNotSuspended::class])->group(static function (): void {
            Route::get('/', [StudentPortalController::class, 'index'])->name('home');
            Route::get('/subjects', [StudentPortalController::class, 'subjects'])->name('subjects');
            Route::get('/subjects/{subject}', [StudentPortalController::class, 'subjectWorkspace'])->name('subjects.show');
            Route::get('/homework', [StudentPortalController::class, 'homework'])->name('homework');
            Route::get('/timetable', [StudentPortalController::class, 'timetable'])->name('timetable');
            Route::get('/attendance', [StudentPortalController::class, 'attendance'])->name('attendance');
            Route::get('/gate-movements', [GateMovementController::class, 'studentIndex'])->name('gate-movements');
            Route::get('/exam-card', [StudentPortalController::class, 'examCard'])->name('exam-card');
            Route::get('/exam-timetable', [ExamTimetableController::class, 'studentIndex'])->name('exam-timetable');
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
    });

// Parent Portal (Stage 15 + Batch 5 Workspace Overhaul + Phase 9 Child-Scoped Lock)
Route::prefix('portal/parent')
    ->name('portal.parent.')
    ->middleware(['auth', 'permission:portal.parent.access'])
    ->group(static function (): void {
        // Financial & Payment routes ALWAYS accessible even when selected child is suspended (Guardrail #2)
        Route::get('/fees', [ParentPortalController::class, 'fees'])->name('fees');
        Route::get('/payments', [ParentPortalController::class, 'payments'])->name('payments');
        Route::post('/payments/checkout', [ParentCheckoutController::class, 'initiate'])
            ->middleware('throttle:20,1')
            ->name('payments.checkout');
        Route::get('/payments/callback', [ParentCheckoutController::class, 'callback'])
            ->name('payments.callback');
        Route::get('/payments/attempts/{attempt}/status', [ParentCheckoutController::class, 'attemptStatus'])
            ->middleware('throttle:60,1')
            ->name('payments.attempt-status');
        Route::get('/financial-documents/{document}/download', [ParentPortalController::class, 'downloadFinancialDocument'])
            ->middleware('throttle:30,1')
            ->name('financial-documents.download');
        Route::get('/children', [ParentPortalController::class, 'children'])->name('children');
        Route::get('/profile', [ParentPortalController::class, 'profile'])->name('profile');
        Route::post('/unblock-request', [ParentPortalController::class, 'requestUnblock'])
            ->middleware('throttle:10,1')
            ->name('unblock-request');
        Route::post('/missing-documents', [ParentPortalController::class, 'uploadMissingDocument'])
            ->middleware('throttle:15,1')
            ->name('missing-documents.upload');

        // Non-financial routes locked for suspended child (redirects to /portal/parent/fees?child_id={id})
        Route::middleware([EnsureSelectedChildNotSuspended::class])->group(static function (): void {
            Route::get('/', [ParentPortalController::class, 'index'])->name('home');
            Route::get('/attendance', [ParentPortalController::class, 'attendance'])->name('attendance');
            Route::get('/gate-movements', [GateMovementController::class, 'parentIndex'])->name('gate-movements');
            Route::get('/timetable', [ParentPortalController::class, 'timetable'])->name('timetable');
            Route::get('/homework', [ParentPortalController::class, 'homework'])->name('homework');
            Route::get('/online-exams', [ParentPortalController::class, 'onlineExams'])->name('online-exams');
            Route::get('/exam-schedule', [ParentPortalController::class, 'examSchedule'])->name('exam-schedule');
            Route::get('/results', [ParentPortalController::class, 'results'])->name('results');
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
            Route::get('/consents', [\App\Modules\Portals\Http\Controllers\ParentConsentController::class, 'index'])->name('consents.index');
            Route::post('/consents/{response}/sign', [\App\Modules\Portals\Http\Controllers\ParentConsentController::class, 'sign'])
                ->middleware('throttle:20,1')
                ->name('consents.sign');
            Route::get('/consents/{response}/pdf', [\App\Modules\Portals\Http\Controllers\ParentConsentController::class, 'downloadPdf'])
                ->middleware('throttle:30,1')
                ->name('consents.pdf');
            Route::get('/notifications', [ParentPortalController::class, 'notifications'])->name('notifications');
            Route::post('/notifications/{notificationId}/read', [ParentPortalController::class, 'markNotificationRead'])
                ->middleware('throttle:30,1')
                ->name('notifications.read');
            Route::post('/notifications/read-all', [ParentPortalController::class, 'markAllNotificationsRead'])
                ->middleware('throttle:15,1')
                ->name('notifications.read-all');
            Route::get('/documents/{document}/download', [ParentPortalController::class, 'downloadDocument'])
                ->middleware('throttle:30,1')
                ->name('documents.download');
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
