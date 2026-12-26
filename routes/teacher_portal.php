<?php

declare(strict_types=1);

use App\Modules\Examinations\Http\Controllers\ExamTimetableController;
use App\Modules\TeacherPortal\Http\Controllers\TeacherPortalController;
use Illuminate\Support\Facades\Route;

// Phase 23 + Stage 6: Dedicated Teacher Portal Workspace
Route::prefix('teacher')
    ->name('teacher.')
    ->middleware(['auth', 'permission:teacher_portal.access'])
    ->group(static function (): void {
        Route::get('/', [TeacherPortalController::class, 'index'])
            ->name('dashboard');

        Route::get('/calendar', [TeacherPortalController::class, 'calendar'])
            ->name('calendar');

        Route::post('/tasks', [TeacherPortalController::class, 'storeTask'])
            ->middleware('throttle:30,1')
            ->name('tasks.store');

        Route::patch('/tasks/{teacherTask}', [TeacherPortalController::class, 'updateTask'])
            ->middleware('throttle:30,1')
            ->name('tasks.update');

        Route::delete('/tasks/{teacherTask}', [TeacherPortalController::class, 'destroyTask'])
            ->middleware('throttle:30,1')
            ->name('tasks.destroy');

        Route::get('/schedule', [TeacherPortalController::class, 'schedule'])
            ->name('schedule');

        Route::get('/exam-timetable', [ExamTimetableController::class, 'teacherIndex'])
            ->name('exam-timetable');

        Route::get('/classes', [TeacherPortalController::class, 'classes'])
            ->name('classes');

        Route::get('/students', [TeacherPortalController::class, 'students'])
            ->name('students');

        Route::get('/students/{student}', [TeacherPortalController::class, 'showStudent'])
            ->name('students.show');

        Route::get('/subjects', [TeacherPortalController::class, 'subjects'])
            ->name('subjects');

        Route::get('/attendance', [TeacherPortalController::class, 'attendance'])
            ->name('attendance');

        Route::get('/lessons', [TeacherPortalController::class, 'lessons'])
            ->name('lessons');

        Route::get('/resources', [TeacherPortalController::class, 'resources'])
            ->name('resources');

        Route::get('/homework', [TeacherPortalController::class, 'homework'])
            ->name('homework');

        Route::get('/question-bank', [TeacherPortalController::class, 'questionBank'])
            ->name('question-bank');

        Route::get('/quizzes', [TeacherPortalController::class, 'quizzes'])
            ->name('quizzes');

        Route::get('/examinations', [TeacherPortalController::class, 'examinations'])
            ->name('examinations');

        Route::get('/gradebook', [TeacherPortalController::class, 'gradebook'])
            ->name('gradebook');

        Route::get('/progress', [TeacherPortalController::class, 'progress'])
            ->name('progress');

        Route::get('/notes', [TeacherPortalController::class, 'notes'])
            ->name('notes');

        Route::post('/notes', [TeacherPortalController::class, 'storeNote'])
            ->middleware('throttle:30,1')
            ->name('notes.store');

        Route::delete('/notes/{teacherNote}', [TeacherPortalController::class, 'destroyNote'])
            ->middleware('throttle:30,1')
            ->name('notes.destroy');

        Route::post('/referrals', [TeacherPortalController::class, 'storeReferral'])
            ->middleware('throttle:20,1')
            ->name('referrals.store');

        Route::get('/requests', [TeacherPortalController::class, 'requests'])
            ->name('requests');

        Route::post('/requests', [TeacherPortalController::class, 'storeRequest'])
            ->middleware('throttle:20,1')
            ->name('requests.store');

        Route::post('/requests/{teacherRequest}/cancel', [TeacherPortalController::class, 'cancelRequest'])
            ->middleware('throttle:20,1')
            ->name('requests.cancel');

        Route::get('/requests/attachments/{attachment}/download', [TeacherPortalController::class, 'downloadAttachment'])
            ->middleware('throttle:30,1')
            ->name('requests.attachments.download');

        Route::get('/profile', [TeacherPortalController::class, 'profile'])
            ->name('profile');

        Route::post('/preferences', [TeacherPortalController::class, 'updatePreferences'])
            ->middleware('throttle:20,1')
            ->name('preferences.update');
    });
