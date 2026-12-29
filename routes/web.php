<?php

use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\GlobalContextController;
use App\Http\Controllers\NotificationCenterController;
use App\Http\Controllers\OfficialPhotoController;
use App\Http\Controllers\StoredFileDownloadController;
use App\Modules\Auth\Http\Controllers\UserTrashController;
use App\Modules\Auth\Services\UserAccountSummaryService;
use App\Modules\Core\Services\DynamicDashboardService;
use App\Modules\StudentAffairs\Http\Controllers\ConsentFormController;
use App\Modules\Students\Http\Controllers\MinistryReportController;
use App\Modules\Students\Models\Guardian;
use App\Modules\Students\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::inertia('/', 'welcome')->name('home');

Route::middleware(['auth'])->group(function () {
    Route::get('dashboard', function (
        Request $request,
        UserAccountSummaryService $accountSummary,
        DynamicDashboardService $dashboardService,
    ) {
        $user = $request->user();
        if ($user !== null && ! $user->isSchoolAdministrator()) {
            $summary = $accountSummary->forUser($user);

            if (
                $summary['role_type'] === 'student'
                && $user->can('portal.student.access')
                && Student::query()->where('user_id', $user->id)->exists()
            ) {
                return redirect()->route('portal.student.home');
            }

            if (
                $summary['role_type'] === 'parent'
                && $user->can('portal.parent.access')
                && Guardian::query()->where('user_id', $user->id)->exists()
            ) {
                return redirect()->route('portal.parent.home');
            }

            if ($summary['role_type'] === 'teacher' && $user->can('teacher_portal.access')) {
                return redirect()->route('teacher.dashboard');
            }
        }

        $primary = $user !== null ? $dashboardService->primaryPayload($user) : [];

        return Inertia::render('dashboard', [
            'dashboardContext' => $primary['context'] ?? null,
            'quickActions' => $primary['quick_actions'] ?? [],
            'kpis' => $primary['kpis'] ?? [],
            'announcementsWidget' => $primary['announcements_widget'] ?? ['unread_notifications' => 0, 'announcements' => []],
            'deferredWidgets' => Inertia::defer(static fn () => $user !== null ? $dashboardService->deferredWidgets($user) : []),
        ]);
    })->name('dashboard');

    // Official Profile Photos (Strict RBAC: Students read-only 403; Parents own + linked children; Staff/Admin own + managed)
    Route::post('/profile/photo', [OfficialPhotoController::class, 'updateSelf'])
        ->name('profile.photo.update');
    Route::delete('/profile/photo', [OfficialPhotoController::class, 'destroySelf'])
        ->name('profile.photo.destroy');
    Route::post('/portal/parent/children/{student}/photo', [OfficialPhotoController::class, 'updateChildByParent'])
        ->name('portal.parent.children.photo.update');
    Route::post('/students/{student}/photo', [OfficialPhotoController::class, 'updateStudent'])
        ->name('students.photo.update');
    Route::delete('/students/{student}/photo', [OfficialPhotoController::class, 'destroyStudent'])
        ->name('students.photo.destroy');
    Route::post('/staff/{staffProfile}/photo', [OfficialPhotoController::class, 'updateStaff'])
        ->name('staff.photo.update');
    Route::delete('/staff/{staffProfile}/photo', [OfficialPhotoController::class, 'destroyStaff'])
        ->name('staff.photo.destroy');

    // Global Top-Bar Context Switchers (Branch & Academic Year)
    Route::post('/context/branch', [GlobalContextController::class, 'switchBranch'])
        ->name('context.branch.switch');
    Route::post('/context/academic-year', [GlobalContextController::class, 'switchAcademicYear'])
        ->name('context.academic-year.switch');

    // Central In-App Notification Center (All Workspaces — strictly user-scoped)
    Route::get('/notifications', [NotificationCenterController::class, 'index'])
        ->name('notifications.index');
    Route::post('/notifications/{id}/read', [NotificationCenterController::class, 'markRead'])
        ->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationCenterController::class, 'markAllRead'])
        ->name('notifications.read-all');

    // Admin Broadcast Announcements (In-App Delivery Only)
    Route::prefix('admin/announcements')
        ->name('admin.announcements.')
        ->group(static function (): void {
            Route::get('/', [NotificationCenterController::class, 'announcementsIndex'])
                ->middleware('permission:core.dashboard.view|users.view')
                ->name('index');
            Route::post('/', [NotificationCenterController::class, 'publishAnnouncement'])
                ->middleware('permission:announcements.publish|users.update')
                ->name('store');
        });

    // Unified Ownership-Checked File Downloads (FS-2)
    Route::get('/files/{storedFile:uuid}/download', [StoredFileDownloadController::class, 'download'])
        ->middleware('throttle:60,1')
        ->name('files.download');

    // System Audit & Deletions Log
    Route::get('/audit-logs', [AuditLogController::class, 'index'])
        ->middleware('permission:audit_logs.view')
        ->name('audit-logs.index');

    // Users Trash (Permission-Gated, Separate from users.delete — /admin/users/trash is registered in Auth/Routes/web.php)
    Route::get('/users/trash', [UserTrashController::class, 'index'])
        ->middleware('permission:users.trash.view')
        ->name('users.trash.index');
    Route::delete('/users/{user}', [UserTrashController::class, 'destroy'])
        ->whereNumber('user')
        ->middleware('permission:users.delete|users.archive|users.update')
        ->name('users.destroy');
    Route::post('/users/{user}/restore', [UserTrashController::class, 'restore'])
        ->whereNumber('user')
        ->middleware('permission:users.trash.restore')
        ->name('users.trash.restore');
    Route::delete('/users/trash/{user}/force-delete', [UserTrashController::class, 'forceDelete'])
        ->whereNumber('user')
        ->middleware('permission:users.trash.force_delete')
        ->name('users.trash.force-delete');

    // Digital Consent Forms (Admin / Student Affairs)
    Route::prefix('consent-forms')->name('consent-forms.')->group(static function (): void {
        Route::get('/', [ConsentFormController::class, 'index'])
            ->middleware('permission:consents.view|student_affairs.view')
            ->name('index');
        Route::post('/', [ConsentFormController::class, 'store'])
            ->middleware('permission:consents.manage')
            ->name('store');
        Route::get('/{consentForm}', [ConsentFormController::class, 'show'])
            ->middleware('permission:consents.view|student_affairs.view')
            ->name('show');
        Route::patch('/{consentForm}', [ConsentFormController::class, 'update'])
            ->middleware('permission:consents.manage')
            ->name('update');
        Route::post('/{consentForm}/publish', [ConsentFormController::class, 'publish'])
            ->middleware('permission:consents.manage')
            ->name('publish');
        Route::post('/{consentForm}/close', [ConsentFormController::class, 'close'])
            ->middleware('permission:consents.manage')
            ->name('close');
        Route::post('/{consentForm}/remind', [ConsentFormController::class, 'remind'])
            ->middleware('permission:consents.remind|consents.manage')
            ->name('remind');
        Route::delete('/{consentForm}', [ConsentFormController::class, 'destroy'])
            ->middleware('permission:consents.manage')
            ->name('destroy');
        Route::get('/{consentForm}/export.xlsx', [ConsentFormController::class, 'exportExcel'])
            ->middleware('permission:consents.view|student_affairs.view')
            ->name('export');
        Route::get('/responses/{response}/pdf', [ConsentFormController::class, 'downloadPdf'])
            ->middleware('permission:consents.view|student_affairs.view')
            ->name('responses.pdf');
    });

    // Ministry of Education Compliance & Statistical Reports
    Route::prefix('reports/ministry')->name('reports.ministry.')->group(static function (): void {
        Route::get('/', [MinistryReportController::class, 'index'])
            ->middleware('permission:reports.ministry.view|reports.view')
            ->name('index');
        Route::get('/export/{reportKey}/{format}', [MinistryReportController::class, 'export'])
            ->middleware('permission:reports.ministry.export|reports.export')
            ->name('export');
    });
});

// Public Non-Sensitive Digital Consent QR Verification Endpoint
Route::get('/consents/verify/{code}', [ConsentFormController::class, 'verifyPublic'])
    ->name('consents.verify');

require __DIR__.'/settings.php';
