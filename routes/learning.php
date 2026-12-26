<?php

declare(strict_types=1);

use App\Modules\Learning\Http\Controllers\GuardianLearningController;
use App\Modules\Learning\Http\Controllers\LearningActionController;
use App\Modules\Learning\Http\Controllers\LearningHubController;
use App\Modules\Learning\Http\Controllers\LmsQuizController;
use App\Modules\Learning\Http\Controllers\QuizTemplateController;
use App\Modules\Learning\Http\Controllers\StudentLearningController;
use App\Modules\Learning\Http\Controllers\StudentQuizController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(static function (): void {
    // Teacher / Admin Unified Learning Workspace
    Route::prefix('learning')->name('learning.')->group(static function (): void {
        Route::get('/', [LearningHubController::class, 'index'])
            ->middleware('permission:learning_spaces.view')
            ->name('index');

        Route::get('/spaces/{space}', [LearningHubController::class, 'showSpace'])
            ->middleware('permission:learning_spaces.view')
            ->name('spaces.show');

        Route::get('/lessons/editor', [LearningHubController::class, 'lessonEditor'])
            ->middleware('permission:learning_lessons.manage')
            ->name('lessons.editor');

        Route::get('/homework/editor', [LearningHubController::class, 'homeworkEditor'])
            ->middleware('permission:homework.create')
            ->name('homework.editor');

        Route::get('/reports/export', [LearningHubController::class, 'exportReport'])
            ->middleware('permission:learning_reports.export')
            ->name('reports.export');

        // Actions
        Route::post('/spaces/sync', [LearningActionController::class, 'syncSpaces'])
            ->middleware('permission:learning_spaces.sync')
            ->name('spaces.sync');

        Route::post('/spaces', [LearningActionController::class, 'storeSpace'])
            ->middleware('permission:learning_spaces.manage')
            ->name('spaces.store');

        Route::post('/content-sets/{contentSet}/copy-year', [LearningActionController::class, 'copyContentSet'])
            ->middleware('permission:learning_content.copy_year')
            ->name('content-sets.copy-year');

        Route::post('/units', [LearningActionController::class, 'storeUnit'])
            ->middleware('permission:learning_units.manage')
            ->name('units.store');

        Route::patch('/units/{unit}', [LearningActionController::class, 'updateUnit'])
            ->middleware('permission:learning_units.manage')
            ->name('units.update');

        Route::post('/units/reorder', [LearningActionController::class, 'reorderUnits'])
            ->middleware('permission:learning_units.manage')
            ->name('units.reorder');

        Route::post('/lessons', [LearningActionController::class, 'storeLesson'])
            ->middleware('permission:learning_lessons.manage')
            ->name('lessons.store');

        Route::patch('/lessons/{lesson}', [LearningActionController::class, 'updateLesson'])
            ->middleware('permission:learning_lessons.manage')
            ->name('lessons.update');

        Route::post('/lessons/reorder', [LearningActionController::class, 'reorderLessons'])
            ->middleware('permission:learning_lessons.manage')
            ->name('lessons.reorder');

        Route::post('/lessons/{lesson}/publish', [LearningActionController::class, 'publishLesson'])
            ->middleware('permission:learning_lessons.publish')
            ->name('lessons.publish');

        Route::post('/resources', [LearningActionController::class, 'storeResource'])
            ->middleware('permission:learning_resources.upload')
            ->name('resources.store');

        Route::post('/resources/{resource}/archive', [LearningActionController::class, 'archiveResource'])
            ->middleware('permission:learning_resources.manage')
            ->name('resources.archive');

        Route::get('/resources/{resource}/download', [LearningActionController::class, 'downloadResource'])
            ->middleware('permission:learning_resources.download')
            ->name('resources.download');

        Route::post('/questions', [LearningActionController::class, 'storeQuestion'])
            ->middleware('permission:questions.manage')
            ->name('questions.store');

        Route::post('/homework', [LearningActionController::class, 'storeHomework'])
            ->middleware('permission:homework.create')
            ->name('homework.store');

        Route::patch('/homework/{homework}', [LearningActionController::class, 'updateHomework'])
            ->middleware('permission:homework.update')
            ->name('homework.update');

        Route::patch('/homework/group/{groupId}', [LearningActionController::class, 'bulkUpdateHomeworkGroup'])
            ->middleware('permission:homework.update')
            ->name('homework.group.update');

        Route::post('/homework/{homework}/completion-marks', [LearningActionController::class, 'markCompletion'])
            ->middleware('permission:homework.mark_completion')
            ->name('homework.completion-marks');

        Route::post('/submissions/{submission}/grade', [LearningActionController::class, 'gradeSubmission'])
            ->middleware('permission:homework_submissions.grade')
            ->name('submissions.grade');

        Route::post('/homework/{homework}/release-grades', [LearningActionController::class, 'releaseHomeworkGrades'])
            ->middleware('permission:homework_submissions.release')
            ->name('homework.release-grades');

        Route::get('/submission-files/{file}/download', [LearningActionController::class, 'downloadSubmissionFile'])
            ->middleware('permission:homework_submissions.view')
            ->name('submission-files.download');

        // LMS Quizzes & Shared Quiz Templates (Excel Export/Import)
        Route::prefix('quizzes')->name('quizzes.')->group(static function (): void {
            Route::get('/', [LmsQuizController::class, 'index'])
                ->middleware('permission:learning_spaces.view')
                ->name('index');
            Route::post('/', [LmsQuizController::class, 'store'])
                ->middleware('permission:homework.create')
                ->name('store');

            // Templates & Excel Export/Import (placed before /{quiz} wildcard)
            Route::get('/templates', [QuizTemplateController::class, 'index'])
                ->middleware('permission:learning_spaces.view')
                ->name('templates.index');
            Route::get('/templates/{template}/export-xlsx', [QuizTemplateController::class, 'exportTemplate'])
                ->middleware('permission:learning_spaces.view')
                ->name('templates.export-xlsx');
            Route::post('/templates/import/preview', [QuizTemplateController::class, 'previewImport'])
                ->middleware('permission:homework.create')
                ->name('templates.import.preview');
            Route::post('/templates/import/confirm', [QuizTemplateController::class, 'confirmImport'])
                ->middleware('permission:homework.create')
                ->name('templates.import.confirm');
            Route::post('/templates/{template}/instantiate', [QuizTemplateController::class, 'instantiate'])
                ->middleware('permission:homework.create')
                ->name('templates.instantiate');

            Route::post('/attempts/{attempt}/grade', [LmsQuizController::class, 'gradeAttempt'])
                ->middleware('permission:homework_submissions.grade')
                ->name('attempts.grade');

            Route::get('/{quiz}', [LmsQuizController::class, 'show'])
                ->middleware('permission:learning_spaces.view')
                ->name('show');
            Route::patch('/{quiz}', [LmsQuizController::class, 'update'])
                ->middleware('permission:homework.update')
                ->name('update');
            Route::post('/{quiz}/questions', [LmsQuizController::class, 'syncQuestions'])
                ->middleware('permission:homework.update')
                ->name('questions.sync');
            Route::post('/{quiz}/questions/reorder', [LmsQuizController::class, 'reorderQuestions'])
                ->middleware('permission:homework.update')
                ->name('questions.reorder');
            Route::post('/{quiz}/publish', [LmsQuizController::class, 'publish'])
                ->middleware('permission:homework.publish')
                ->name('publish');
            Route::post('/{quiz}/close', [LmsQuizController::class, 'close'])
                ->middleware('permission:homework.close')
                ->name('close');
            Route::post('/{quiz}/publish-grades', [LmsQuizController::class, 'publishGrades'])
                ->middleware('permission:homework_submissions.release')
                ->name('publish-grades');
            Route::post('/{quiz}/save-template', [LmsQuizController::class, 'saveAsTemplate'])
                ->middleware('permission:homework.create')
                ->name('save-template');
            Route::get('/{quiz}/export-xlsx', [QuizTemplateController::class, 'exportQuiz'])
                ->middleware('permission:learning_spaces.view')
                ->name('export-xlsx');
        });
    });

    // Student Learning Portal ("This week" home + subject spaces)
    Route::prefix('student/learning')->name('student.learning.')->middleware(['permission:learning_student.access', \App\Modules\Portals\Http\Middleware\EnsureStudentPlatformNotSuspended::class])->group(static function (): void {
        Route::get('/', [StudentLearningController::class, 'index'])->name('index');
        Route::get('/spaces/{space}', [StudentLearningController::class, 'showSpace'])->name('spaces.show');
        Route::get('/lessons/{lesson}', [StudentLearningController::class, 'showLesson'])->name('lessons.show');
        Route::post('/lessons/{lesson}/complete', [StudentLearningController::class, 'completeLesson'])->name('lessons.complete');
        Route::post('/homework/{homework}/submit', [StudentLearningController::class, 'submitHomework'])->name('homework.submit');

        // Student LMS Quizzes
        Route::get('/quizzes', [StudentQuizController::class, 'index'])->name('quizzes.index');
        Route::post('/quizzes/{quiz}/start', [StudentQuizController::class, 'start'])->name('quizzes.start');
        Route::get('/quizzes/attempts/{attempt}', [StudentQuizController::class, 'take'])->name('quizzes.take');
        Route::post('/quizzes/attempts/{attempt}/autosave', [StudentQuizController::class, 'autosave'])->name('quizzes.autosave');
        Route::post('/quizzes/attempts/{attempt}/events', [StudentQuizController::class, 'event'])->name('quizzes.events');
        Route::post('/quizzes/attempts/{attempt}/submit', [StudentQuizController::class, 'submit'])->name('quizzes.submit');
    });

    // Guardian Minimal Read-Only Learning Home ("This week")
    Route::prefix('guardian/learning')->name('guardian.learning.')->middleware('permission:guardian_learning.access')->group(static function (): void {
        Route::get('/', [GuardianLearningController::class, 'index'])->name('index');
    });
});
