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
});

require __DIR__.'/settings.php';
