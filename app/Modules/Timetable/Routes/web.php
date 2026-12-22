<?php

declare(strict_types=1);

use App\Modules\Timetable\Http\Controllers\ClassRequirementController;
use App\Modules\Timetable\Http\Controllers\TimetableBuilderController;
use App\Modules\Timetable\Http\Controllers\TimetableDashboardController;
use App\Modules\Timetable\Http\Controllers\TimetableExceptionController;
use App\Modules\Timetable\Http\Controllers\TimetableGeneratorController;
use App\Modules\Timetable\Http\Controllers\TimetableTemplateController;
use App\Modules\Timetable\Http\Controllers\TimetableVersionController;
use App\Modules\Timetable\Http\Controllers\TimetableViewController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth'])->prefix('timetable')->name('timetable.')->group(function (): void {
    // 1. Timetable Dashboard & Policy Settings
    Route::get('/dashboard', [TimetableDashboardController::class, 'index'])
        ->middleware('permission:timetables.view')
        ->name('dashboard');
    Route::get('/settings', [TimetableDashboardController::class, 'settings'])
        ->middleware('permission:timetable_settings.manage')
        ->name('settings.index');
    Route::put('/settings', [TimetableDashboardController::class, 'updateSettings'])
        ->middleware('permission:timetable_settings.manage')
        ->name('settings.update');

    // 2. Templates & Periods
    Route::get('/templates', [TimetableTemplateController::class, 'index'])
        ->middleware('permission:timetable_templates.view')
        ->name('templates.index');
    Route::post('/templates', [TimetableTemplateController::class, 'store'])
        ->middleware('permission:timetable_templates.create')
        ->name('templates.store');
    Route::put('/templates/{template}', [TimetableTemplateController::class, 'update'])
        ->middleware('permission:timetable_templates.update')
        ->name('templates.update');
    Route::patch('/templates/{template}/archive', [TimetableTemplateController::class, 'archive'])
        ->middleware('permission:timetable_templates.archive')
        ->name('templates.archive');
    Route::post('/templates/{template}/periods', [TimetableTemplateController::class, 'storePeriod'])
        ->middleware('permission:timetable_periods.manage')
        ->name('templates.periods.store');
    Route::patch('/periods/{period}/archive', [TimetableTemplateController::class, 'deletePeriod'])
        ->middleware('permission:timetable_periods.manage')
        ->name('periods.archive');

    // 3. Class Subject Requirements
    Route::get('/requirements', [ClassRequirementController::class, 'indexRequirements'])
        ->middleware('permission:class_subject_requirements.view')
        ->name('requirements.index');
    Route::post('/requirements', [ClassRequirementController::class, 'storeRequirement'])
        ->middleware('permission:class_subject_requirements.manage')
        ->name('requirements.store');
    Route::patch('/requirements/{requirement}/archive', [ClassRequirementController::class, 'archiveRequirement'])
        ->middleware('permission:class_subject_requirements.manage')
        ->name('requirements.archive');

    // 4. Teaching Assignments & Workload (reuses Phase 07 teaching_assignments table)
    Route::get('/assignments', [ClassRequirementController::class, 'indexAssignments'])
        ->middleware('permission:teaching_assignments.view')
        ->name('assignments.index');
    Route::post('/assignments', [ClassRequirementController::class, 'storeAssignment'])
        ->middleware('permission:teaching_assignments.manage')
        ->name('assignments.store');
    Route::post('/assignments/matrix-cell', [ClassRequirementController::class, 'upsertMatrixCell'])
        ->middleware('permission:teaching_assignments.manage')
        ->name('assignments.matrix-cell');
    Route::patch('/assignments/{assignment}/archive', [ClassRequirementController::class, 'archiveAssignment'])
        ->middleware('permission:teaching_assignments.archive')
        ->name('assignments.archive');
    Route::post('/workload-rules', [ClassRequirementController::class, 'storeWorkloadRule'])
        ->middleware('permission:teaching_assignments.manage')
        ->name('workload-rules.store');

    // 5. Timetable Versions Workspace (Versions, Compare, Validation, Approval, Publish)
    Route::get('/versions', [TimetableVersionController::class, 'index'])
        ->middleware('permission:timetables.view')
        ->name('versions.index');
    Route::post('/versions', [TimetableVersionController::class, 'store'])
        ->middleware('permission:timetables.create')
        ->name('versions.store');
    Route::post('/versions/{version}/clone', [TimetableVersionController::class, 'cloneVersion'])
        ->middleware('permission:timetables.create')
        ->name('versions.clone');
    Route::post('/versions/{version}/validate', [TimetableVersionController::class, 'validateAction'])
        ->middleware('permission:timetables.validate')
        ->name('versions.validate');
    Route::patch('/versions/{version}/approve', [TimetableVersionController::class, 'approve'])
        ->middleware('permission:timetables.approve')
        ->name('versions.approve');
    Route::patch('/versions/{version}/publish', [TimetableVersionController::class, 'publish'])
        ->middleware('permission:timetables.publish')
        ->name('versions.publish');
    Route::patch('/versions/{version}/archive', [TimetableVersionController::class, 'archive'])
        ->middleware('permission:timetables.archive')
        ->name('versions.archive');
    Route::delete('/versions/{version}', [TimetableVersionController::class, 'destroyDraft'])
        ->middleware('permission:timetables.delete_draft')
        ->name('versions.destroy');

    // 6. Manual Timetable Builder & Real-Time Slot Availability
    Route::get('/builder', [TimetableBuilderController::class, 'index'])
        ->middleware('permission:timetables.view')
        ->name('builder.index');
    Route::get('/versions/{version}/slot-availability', [TimetableBuilderController::class, 'slotAvailability'])
        ->middleware('permission:timetables.view')
        ->name('builder.slot-availability');
    Route::post('/versions/{version}/entries', [TimetableBuilderController::class, 'storeEntry'])
        ->middleware('permission:timetables.update')
        ->name('entries.store');
    Route::patch('/entries/{entry}/move', [TimetableBuilderController::class, 'moveEntry'])
        ->middleware('permission:timetables.update')
        ->name('entries.move');
    Route::delete('/entries/{entry}', [TimetableBuilderController::class, 'destroyEntry'])
        ->middleware('permission:timetables.update')
        ->name('entries.destroy');

    // 7. Assisted Generation & Results
    Route::get('/generator', [TimetableGeneratorController::class, 'index'])
        ->middleware('permission:timetables.generate')
        ->name('generator.index');
    Route::post('/generator/run', [TimetableGeneratorController::class, 'run'])
        ->middleware('permission:timetables.generate')
        ->name('generator.run');

    // 8. Timetable Views (Class, Teacher, Classroom, Branch, Daily + Native Browser Print)
    Route::get('/views', [TimetableViewController::class, 'index'])
        ->middleware('permission:timetables.view')
        ->name('views.index');

    // 9. Timetable Change History
    Route::get('/history', [TimetableExceptionController::class, 'indexHistory'])
        ->middleware('permission:timetable_changes.view')
        ->name('history.index');

    // 10. Temporary Timetable Exceptions
    Route::get('/exceptions', [TimetableExceptionController::class, 'indexExceptions'])
        ->middleware('permission:timetable_changes.view')
        ->name('exceptions.index');
    Route::post('/exceptions', [TimetableExceptionController::class, 'storeException'])
        ->middleware('permission:timetable_changes.manage')
        ->name('exceptions.store');
    Route::patch('/exceptions/{exception}/cancel', [TimetableExceptionController::class, 'cancelException'])
        ->middleware('permission:timetable_changes.manage')
        ->name('exceptions.cancel');
});
