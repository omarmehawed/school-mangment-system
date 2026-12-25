<?php

declare(strict_types=1);

use App\Modules\Timetable\Http\Controllers\BasicTimingsController;
use App\Modules\Timetable\Http\Controllers\ClassPlanningController;
use App\Modules\Timetable\Http\Controllers\TimetableBuilderController;
use App\Modules\Timetable\Http\Controllers\TimetableHistoryController;
use App\Modules\Timetable\Http\Controllers\TimetableOverviewController;
use App\Modules\Timetable\Http\Controllers\TimetablePublishingController;
use App\Modules\Timetable\Http\Controllers\TimetableViewsController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth'])->prefix('timetable')->name('timetable.')->group(function (): void {
    // 1. Overview (Workspace entry point)
    Route::get('/', [TimetableOverviewController::class, 'index'])->middleware('permission:timetables.view')->name('overview');

    // 2. Basic Timings & Policy Settings
    Route::get('/basic-timings', [BasicTimingsController::class, 'index'])->middleware('permission:timetable_templates.view')->name('basic-timings.index');
    Route::post('/templates', [BasicTimingsController::class, 'storeTemplate'])->middleware('permission:timetable_templates.create')->name('templates.store');
    Route::put('/templates/{template}', [BasicTimingsController::class, 'updateTemplate'])->middleware('permission:timetable_templates.update')->name('templates.update');
    Route::post('/templates/{template}/periods', [BasicTimingsController::class, 'storePeriod'])->middleware('permission:timetable_periods.manage')->name('periods.store');
    Route::put('/periods/{period}', [BasicTimingsController::class, 'updatePeriod'])->middleware('permission:timetable_periods.manage')->name('periods.update');
    Route::delete('/periods/{period}', [BasicTimingsController::class, 'destroyPeriod'])->middleware('permission:timetable_periods.manage')->name('periods.destroy');
    Route::put('/settings', [BasicTimingsController::class, 'updateSettings'])->middleware('permission:timetable_settings.manage')->name('settings.update');

    // 3. Class Planning (Tab A: Subject Load, Tab B: Department Teacher Allocation)
    Route::get('/class-planning', [ClassPlanningController::class, 'index'])->middleware('permission:timetables.view')->name('class-planning.index');
    Route::post('/requirements', [ClassPlanningController::class, 'storeRequirement'])->middleware('permission:class_subject_requirements.manage')->name('requirements.store');
    Route::delete('/requirements/{requirement}', [ClassPlanningController::class, 'destroyRequirement'])->middleware('permission:class_subject_requirements.manage')->name('requirements.destroy');
    Route::post('/allocations', [ClassPlanningController::class, 'storeAssignment'])->middleware('permission:teaching_assignments.manage')->name('allocations.store');
    Route::delete('/allocations/{assignment}', [ClassPlanningController::class, 'destroyAssignment'])->middleware('permission:teaching_assignments.manage')->name('allocations.destroy');
    Route::post('/workload-rules', [ClassPlanningController::class, 'storeWorkloadRule'])->middleware('permission:teaching_assignments.manage')->name('workload-rules.store');

    // 4. Interactive Class Timetable Builder
    Route::get('/builder', [TimetableBuilderController::class, 'index'])->middleware('permission:timetables.view')->name('builder.index');
    Route::get('/versions/{version}/available-classrooms', [TimetableBuilderController::class, 'availableClassrooms'])->middleware('permission:timetables.view')->name('builder.available-classrooms');
    Route::post('/versions/{version}/entries', [TimetableBuilderController::class, 'storeEntry'])->middleware('permission:timetables.update')->name('entries.store');
    Route::delete('/entries/{entry}', [TimetableBuilderController::class, 'destroyEntry'])->middleware('permission:timetables.update')->name('entries.destroy');
    Route::post('/entries/{entry}/change-requests', [TimetableBuilderController::class, 'storeChangeRequest'])->middleware('permission:timetables.update')->name('change-requests.store');
    Route::post('/versions/{version}/generate', [TimetableBuilderController::class, 'generateDraft'])->middleware('permission:timetables.generate')->name('builder.generate');

    // 5. Validation & Publishing
    Route::get('/publishing', [TimetablePublishingController::class, 'index'])->middleware('permission:timetables.view')->name('publishing.index');
    Route::post('/versions', [TimetablePublishingController::class, 'store'])->middleware('permission:timetables.create')->name('versions.store');
    Route::post('/versions/{version}/validate', [TimetablePublishingController::class, 'validateVersion'])->middleware('permission:timetables.validate')->name('versions.validate');
    Route::post('/versions/{version}/approve', [TimetablePublishingController::class, 'approve'])->middleware('permission:timetables.approve')->name('versions.approve');
    Route::post('/versions/{version}/publish', [TimetablePublishingController::class, 'publish'])->middleware('permission:timetables.publish')->name('versions.publish');
    Route::post('/versions/{version}/clone', [TimetablePublishingController::class, 'clone'])->middleware('permission:timetables.create')->name('versions.clone');
    Route::delete('/versions/{version}', [TimetablePublishingController::class, 'destroy'])->middleware('permission:timetables.delete_draft')->name('versions.destroy');

    // 6. Unified Timetable Views (Class, Teacher, Classroom, Availability, Daily)
    Route::get('/views', [TimetableViewsController::class, 'index'])->middleware('permission:timetables.view')->name('views.index');

    // 7. Changes, Requests & History
    Route::get('/history', [TimetableHistoryController::class, 'index'])->middleware('permission:timetable_changes.view')->name('history.index');
    Route::patch('/change-requests/{changeRequest}', [TimetableHistoryController::class, 'resolveChangeRequest'])->middleware('permission:timetables.update')->name('change-requests.resolve');
    Route::post('/exceptions', [TimetableHistoryController::class, 'storeException'])->middleware('permission:timetable_changes.manage')->name('exceptions.store');
    Route::patch('/exceptions/{exception}/status', [TimetableHistoryController::class, 'updateExceptionStatus'])->middleware('permission:timetable_changes.approve')->name('exceptions.status');

    // Role Portals: Teacher "My Timetable" & Student "Class Timetable"
    Route::get('/my', [TimetableViewsController::class, 'myTimetable'])->middleware('permission:timetable.view')->name('my');
    Route::get('/student', [TimetableViewsController::class, 'studentTimetable'])->middleware('permission:timetable.view')->name('student');
});
