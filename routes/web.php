<?php

use App\Modules\Auth\Services\UserAccountSummaryService;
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
        \App\Modules\Core\Services\DynamicDashboardService $dashboardService,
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
    Route::post('/profile/photo', [\App\Http\Controllers\OfficialPhotoController::class, 'updateSelf'])
        ->name('profile.photo.update');
    Route::delete('/profile/photo', [\App\Http\Controllers\OfficialPhotoController::class, 'destroySelf'])
        ->name('profile.photo.destroy');
    Route::post('/portal/parent/children/{student}/photo', [\App\Http\Controllers\OfficialPhotoController::class, 'updateChildByParent'])
        ->name('portal.parent.children.photo.update');
    Route::post('/students/{student}/photo', [\App\Http\Controllers\OfficialPhotoController::class, 'updateStudent'])
        ->name('students.photo.update');
    Route::delete('/students/{student}/photo', [\App\Http\Controllers\OfficialPhotoController::class, 'destroyStudent'])
        ->name('students.photo.destroy');
    Route::post('/staff/{staffProfile}/photo', [\App\Http\Controllers\OfficialPhotoController::class, 'updateStaff'])
        ->name('staff.photo.update');
    Route::delete('/staff/{staffProfile}/photo', [\App\Http\Controllers\OfficialPhotoController::class, 'destroyStaff'])
        ->name('staff.photo.destroy');

    // Global Top-Bar Context Switchers (Branch & Academic Year)
    Route::post('/context/branch', [\App\Http\Controllers\GlobalContextController::class, 'switchBranch'])
        ->name('context.branch.switch');
    Route::post('/context/academic-year', [\App\Http\Controllers\GlobalContextController::class, 'switchAcademicYear'])
        ->name('context.academic-year.switch');

    // Central In-App Notification Center (All Workspaces — strictly user-scoped)
    Route::get('/notifications', [\App\Http\Controllers\NotificationCenterController::class, 'index'])
        ->name('notifications.index');
    Route::post('/notifications/{id}/read', [\App\Http\Controllers\NotificationCenterController::class, 'markRead'])
        ->name('notifications.read');
    Route::post('/notifications/read-all', [\App\Http\Controllers\NotificationCenterController::class, 'markAllRead'])
        ->name('notifications.read-all');

    // Admin Broadcast Announcements (In-App Delivery Only)
    Route::prefix('admin/announcements')
        ->name('admin.announcements.')
        ->middleware('permission:core.dashboard.view|users.view')
        ->group(static function (): void {
            Route::get('/', [\App\Http\Controllers\NotificationCenterController::class, 'announcementsIndex'])->name('index');
            Route::post('/', [\App\Http\Controllers\NotificationCenterController::class, 'publishAnnouncement'])->name('store');
        });

    // System Audit & Deletions Log
    Route::get('/audit-logs', [\App\Http\Controllers\AuditLogController::class, 'index'])
        ->middleware('permission:audit_logs.view')
        ->name('audit-logs.index');

    // Users Trash (Permission-Gated, Separate from users.delete — /admin/users/trash is registered in Auth/Routes/web.php)
    Route::get('/users/trash', [\App\Modules\Auth\Http\Controllers\UserTrashController::class, 'index'])
        ->middleware('permission:users.trash.view')
        ->name('users.trash.index');
    Route::delete('/users/{user}', [\App\Modules\Auth\Http\Controllers\UserTrashController::class, 'destroy'])
        ->whereNumber('user')
        ->middleware('permission:users.delete|users.archive|users.update')
        ->name('users.destroy');
    Route::post('/users/{user}/restore', [\App\Modules\Auth\Http\Controllers\UserTrashController::class, 'restore'])
        ->whereNumber('user')
        ->middleware('permission:users.trash.restore')
        ->name('users.trash.restore');
    Route::delete('/users/trash/{user}/force-delete', [\App\Modules\Auth\Http\Controllers\UserTrashController::class, 'forceDelete'])
        ->whereNumber('user')
        ->middleware('permission:users.trash.force_delete')
        ->name('users.trash.force-delete');

    // Digital Consent Forms (Admin / Student Affairs)
    Route::prefix('consent-forms')->name('consent-forms.')->group(static function (): void {
        Route::get('/', [\App\Modules\StudentAffairs\Http\Controllers\ConsentFormController::class, 'index'])
            ->middleware('permission:consents.view|student_affairs.view')
            ->name('index');
        Route::post('/', [\App\Modules\StudentAffairs\Http\Controllers\ConsentFormController::class, 'store'])
            ->middleware('permission:consents.manage|student_affairs.view')
            ->name('store');
        Route::get('/{consentForm}', [\App\Modules\StudentAffairs\Http\Controllers\ConsentFormController::class, 'show'])
            ->middleware('permission:consents.view|student_affairs.view')
            ->name('show');
        Route::patch('/{consentForm}', [\App\Modules\StudentAffairs\Http\Controllers\ConsentFormController::class, 'update'])
            ->middleware('permission:consents.manage|student_affairs.view')
            ->name('update');
        Route::post('/{consentForm}/publish', [\App\Modules\StudentAffairs\Http\Controllers\ConsentFormController::class, 'publish'])
            ->middleware('permission:consents.manage|student_affairs.view')
            ->name('publish');
        Route::post('/{consentForm}/close', [\App\Modules\StudentAffairs\Http\Controllers\ConsentFormController::class, 'close'])
            ->middleware('permission:consents.manage|student_affairs.view')
            ->name('close');
        Route::post('/{consentForm}/remind', [\App\Modules\StudentAffairs\Http\Controllers\ConsentFormController::class, 'remind'])
            ->middleware('permission:consents.remind|consents.manage|student_affairs.view')
            ->name('remind');
        Route::delete('/{consentForm}', [\App\Modules\StudentAffairs\Http\Controllers\ConsentFormController::class, 'destroy'])
            ->middleware('permission:consents.manage|student_affairs.view')
            ->name('destroy');
        Route::get('/{consentForm}/export.xlsx', [\App\Modules\StudentAffairs\Http\Controllers\ConsentFormController::class, 'exportExcel'])
            ->middleware('permission:consents.view|student_affairs.view')
            ->name('export');
        Route::get('/responses/{response}/pdf', [\App\Modules\StudentAffairs\Http\Controllers\ConsentFormController::class, 'downloadPdf'])
            ->middleware('permission:consents.view|student_affairs.view')
            ->name('responses.pdf');
    });

    // Ministry of Education Compliance & Statistical Reports
    Route::prefix('reports/ministry')->name('reports.ministry.')->group(static function (): void {
        Route::get('/', [\App\Modules\Students\Http\Controllers\MinistryReportController::class, 'index'])
            ->middleware('permission:reports.ministry.view|reports.view')
            ->name('index');
        Route::get('/export/{reportKey}/{format}', [\App\Modules\Students\Http\Controllers\MinistryReportController::class, 'export'])
            ->middleware('permission:reports.ministry.export|reports.export')
            ->name('export');
    });
});

// Public Non-Sensitive Digital Consent QR Verification Endpoint
Route::get('/consents/verify/{code}', [\App\Modules\StudentAffairs\Http\Controllers\ConsentFormController::class, 'verifyPublic'])
    ->name('consents.verify');

require __DIR__.'/settings.php';
