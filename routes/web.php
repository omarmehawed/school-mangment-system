<?php

use App\Modules\Auth\Services\UserAccountSummaryService;
use App\Modules\Students\Models\Guardian;
use App\Modules\Students\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::inertia('/', 'welcome')->name('home');

Route::middleware(['auth'])->group(function () {
    Route::get('dashboard', function (Request $request, UserAccountSummaryService $accountSummary) {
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

        return Inertia::render('dashboard');
    })->name('dashboard');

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
