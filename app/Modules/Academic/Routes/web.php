<?php

declare(strict_types=1);

use App\Modules\Academic\Http\Controllers\AcademicClassController;
use App\Modules\Academic\Http\Controllers\ClassRosterController;
use App\Modules\Academic\Http\Controllers\AcademicDashboardController;
use App\Modules\Academic\Http\Controllers\AcademicDepartmentController;
use App\Modules\Academic\Http\Controllers\BranchAcademicController;
use App\Modules\Academic\Http\Controllers\ClassroomController;
use App\Modules\Academic\Http\Controllers\CurriculumController;
use App\Modules\Academic\Http\Controllers\EducationalStageController;
use App\Modules\Academic\Http\Controllers\GradeLevelController;
use App\Modules\Academic\Http\Controllers\SubjectCategoryController;
use App\Modules\Academic\Http\Controllers\SubjectController;
use App\Modules\Academic\Http\Controllers\SubjectOfferingController;
use App\Modules\Academic\Http\Controllers\TeachingPlanController;
use App\Modules\SchoolSetup\Http\Middleware\ProtectHistoricalAcademicYear;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth'])->prefix('academic')->name('academic.')->group(function (): void {
    // Academic Structure Dashboard
    Route::get('/', [AcademicDashboardController::class, 'index'])->middleware('permission:educational_stages.view')->name('dashboard');

    // Educational Stages
    Route::get('/stages', [EducationalStageController::class, 'index'])->middleware('permission:educational_stages.view')->name('stages.index');
    Route::post('/stages', [EducationalStageController::class, 'store'])->middleware('permission:educational_stages.create')->name('stages.store');
    Route::put('/stages/{stage}', [EducationalStageController::class, 'update'])->middleware('permission:educational_stages.update')->name('stages.update');
    Route::delete('/stages/{stage}', [EducationalStageController::class, 'destroy'])->middleware('permission:educational_stages.archive')->name('stages.destroy');

    // Grade Levels
    Route::get('/grade-levels', [GradeLevelController::class, 'index'])->middleware('permission:grade_levels.view')->name('grade-levels.index');
    Route::post('/grade-levels', [GradeLevelController::class, 'store'])->middleware('permission:grade_levels.create')->name('grade-levels.store');
    Route::put('/grade-levels/{gradeLevel}', [GradeLevelController::class, 'update'])->middleware('permission:grade_levels.update')->name('grade-levels.update');
    Route::delete('/grade-levels/{gradeLevel}', [GradeLevelController::class, 'destroy'])->middleware('permission:grade_levels.archive')->name('grade-levels.destroy');

    // Branch Academic Availability
    Route::get('/branch-structure', [BranchAcademicController::class, 'index'])->middleware('permission:grade_levels.view')->name('branch-structure.index');
    Route::post('/branch-structure/toggle', [BranchAcademicController::class, 'toggle'])->middleware('permission:grade_levels.update')->name('branch-structure.toggle');

    // Academic Departments
    Route::get('/departments', [AcademicDepartmentController::class, 'index'])->middleware('permission:academic_departments.view')->name('departments.index');
    Route::get('/departments/{academicDepartment}', [AcademicDepartmentController::class, 'show'])->middleware('permission:academic_departments.view')->name('departments.show');
    Route::post('/departments', [AcademicDepartmentController::class, 'store'])->middleware('permission:academic_departments.create')->name('departments.store');
    Route::put('/departments/{academicDepartment}', [AcademicDepartmentController::class, 'update'])->middleware('permission:academic_departments.update')->name('departments.update');
    Route::post('/departments/{academicDepartment}/head', [AcademicDepartmentController::class, 'assignHead'])->middleware('permission:academic_department_heads.assign')->name('departments.head.assign');
    Route::post('/departments/{academicDepartment}/teachers', [AcademicDepartmentController::class, 'addTeacher'])->middleware('permission:academic_department_teachers.manage')->name('departments.teachers.add');
    Route::delete('/departments/{academicDepartment}/teachers/{teacherProfile}', [AcademicDepartmentController::class, 'removeTeacher'])->middleware('permission:academic_department_teachers.manage')->name('departments.teachers.remove');
    Route::post('/departments/{academicDepartment}/responsibilities', [AcademicDepartmentController::class, 'storeResponsibility'])->middleware('permission:academic_department_responsibilities.create')->name('departments.responsibilities.store');
    Route::patch('/department-responsibilities/{responsibility}/status', [AcademicDepartmentController::class, 'updateResponsibilityStatus'])->middleware('permission:academic_department_responsibilities.update')->name('departments.responsibilities.status');

    // Subject Categories
    Route::get('/subject-categories', [SubjectCategoryController::class, 'index'])->middleware('permission:subjects.view')->name('subject-categories.index');
    Route::post('/subject-categories', [SubjectCategoryController::class, 'store'])->middleware('permission:subjects.create')->name('subject-categories.store');
    Route::put('/subject-categories/{subjectCategory}', [SubjectCategoryController::class, 'update'])->middleware('permission:subjects.update')->name('subject-categories.update');

    // Subjects
    Route::get('/subjects', [SubjectController::class, 'index'])->middleware('permission:subjects.view')->name('subjects.index');
    Route::post('/subjects/availability', [SubjectController::class, 'bulkAvailability'])->middleware(['permission:subject_offerings.create', ProtectHistoricalAcademicYear::class])->name('subjects.availability.bulk');
    Route::get('/subjects/{subject}', [SubjectController::class, 'show'])->middleware('permission:subjects.view')->name('subjects.show');
    Route::post('/subjects', [SubjectController::class, 'store'])->middleware('permission:subjects.create')->name('subjects.store');
    Route::put('/subjects/{subject}', [SubjectController::class, 'update'])->middleware('permission:subjects.update')->name('subjects.update');

    // Subject Offerings
    Route::get('/subject-offerings', [SubjectOfferingController::class, 'index'])->middleware('permission:subject_offerings.view')->name('subject-offerings.index');
    Route::post('/subject-offerings', [SubjectOfferingController::class, 'store'])->middleware(['permission:subject_offerings.create', ProtectHistoricalAcademicYear::class])->name('subject-offerings.store');
    Route::patch('/subject-offerings/{subjectOffering}/status', [SubjectOfferingController::class, 'updateStatus'])->middleware(['permission:subject_offerings.update', ProtectHistoricalAcademicYear::class])->name('subject-offerings.status');

    // Curricula, Versions, Units & Learning Objectives
    Route::get('/curricula', [CurriculumController::class, 'index'])->middleware('permission:curricula.view')->name('curricula.index');
    Route::post('/curricula', [CurriculumController::class, 'store'])->middleware('permission:curricula.create')->name('curricula.store');
    Route::post('/curricula/{curriculum}/versions', [CurriculumController::class, 'storeVersion'])->middleware('permission:curriculum_versions.create')->name('curricula.versions.store');
    Route::post('/curriculum-versions/{version}/units', [CurriculumController::class, 'storeUnit'])->middleware('permission:curriculum_versions.update')->name('curricula.units.store');
    Route::post('/curriculum-units/{unit}/objectives', [CurriculumController::class, 'storeObjective'])->middleware('permission:curriculum_versions.update')->name('curricula.objectives.store');

    // Teaching Plans (Curriculum Coverage Plans)
    Route::get('/teaching-plans', [TeachingPlanController::class, 'index'])->middleware('permission:teaching_plans.view')->name('teaching-plans.index');
    Route::post('/teaching-plans', [TeachingPlanController::class, 'store'])->middleware(['permission:teaching_plans.create', ProtectHistoricalAcademicYear::class])->name('teaching-plans.store');
    Route::post('/teaching-plans/{teachingPlan}/items', [TeachingPlanController::class, 'storeItem'])->middleware(['permission:teaching_plans.update', ProtectHistoricalAcademicYear::class])->name('teaching-plans.items.store');

    // Academic Classes & Sections (with Bulk Generation & Previous-Year Copy)
    Route::get('/classes', [AcademicClassController::class, 'index'])->middleware('permission:academic_classes.view')->name('classes.index');
    Route::get('/classes/{schoolClass}', [ClassRosterController::class, 'show'])->middleware('permission:academic_classes.view')->name('classes.show');
    Route::get('/classes/{schoolClass}/unassigned-students', [ClassRosterController::class, 'unassignedStudents'])->middleware('permission:academic_classes.view')->name('classes.unassigned-students');
    Route::post('/classes/{schoolClass}/assign-students', [ClassRosterController::class, 'assignStudents'])->middleware(['permission:academic_classes.update', ProtectHistoricalAcademicYear::class])->name('classes.assign-students');
    Route::delete('/classes/{schoolClass}/students/{student}', [ClassRosterController::class, 'removeStudent'])->middleware(['permission:academic_classes.update', ProtectHistoricalAcademicYear::class])->name('classes.students.remove');
    Route::get('/classes/{schoolClass}/export/{format}', [ClassRosterController::class, 'export'])->middleware('permission:academic_classes.view')->name('classes.export');
    Route::post('/classes', [AcademicClassController::class, 'store'])->middleware(['permission:academic_classes.create', ProtectHistoricalAcademicYear::class])->name('classes.store');
    Route::put('/classes/{schoolClass}', [AcademicClassController::class, 'update'])->middleware(['permission:academic_classes.update', ProtectHistoricalAcademicYear::class])->name('classes.update');
    Route::post('/classes/bulk/preview', [AcademicClassController::class, 'previewBulk'])->middleware('permission:academic_classes.generate')->name('classes.bulk.preview');
    Route::post('/classes/bulk', [AcademicClassController::class, 'storeBulk'])->middleware(['permission:academic_classes.generate', ProtectHistoricalAcademicYear::class])->name('classes.bulk.store');
    Route::post('/classes/copy-year', [AcademicClassController::class, 'copyFromYear'])->middleware(['permission:academic_classes.generate', ProtectHistoricalAcademicYear::class])->name('classes.copy-year');
    Route::patch('/classes/{schoolClass}/status', [AcademicClassController::class, 'updateStatus'])->middleware(['permission:academic_classes.update', ProtectHistoricalAcademicYear::class])->name('classes.status');

    // Physical Classrooms
    Route::get('/classrooms', [ClassroomController::class, 'index'])->middleware('permission:classrooms.view')->name('classrooms.index');
    Route::post('/classrooms', [ClassroomController::class, 'store'])->middleware('permission:classrooms.create')->name('classrooms.store');
    Route::put('/classrooms/{classroom}', [ClassroomController::class, 'update'])->middleware('permission:classrooms.update')->name('classrooms.update');
    Route::patch('/classrooms/{classroom}/status', [ClassroomController::class, 'updateStatus'])->middleware('permission:classrooms.update')->name('classrooms.status');
});
