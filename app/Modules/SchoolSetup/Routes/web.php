<?php

declare(strict_types=1);

use App\Modules\SchoolSetup\Http\Controllers\AcademicYearController;
use App\Modules\SchoolSetup\Http\Controllers\AttendancePolicyController;
use App\Modules\SchoolSetup\Http\Controllers\BranchController;
use App\Modules\SchoolSetup\Http\Controllers\DepartmentController;
use App\Modules\SchoolSetup\Http\Controllers\GradingPolicyController;
use App\Modules\SchoolSetup\Http\Controllers\ModuleSettingsController;
use App\Modules\SchoolSetup\Http\Controllers\SchoolBrandingController;
use App\Modules\SchoolSetup\Http\Controllers\SchoolCalendarController;
use App\Modules\SchoolSetup\Http\Controllers\SchoolLocalizationController;
use App\Modules\SchoolSetup\Http\Controllers\SchoolProfileController;
use App\Modules\SchoolSetup\Http\Controllers\SchoolScheduleController;
use App\Modules\SchoolSetup\Http\Controllers\SetupWizardController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'verified'])->prefix('school-setup')->name('school-setup.')->group(function (): void {
    // School Profile
    Route::get('/profile', [SchoolProfileController::class, 'show'])->middleware('permission:school_profile.view')->name('profile');
    Route::put('/profile', [SchoolProfileController::class, 'update'])->middleware('permission:school_profile.update')->name('profile.update');

    // School Branding
    Route::get('/branding', [SchoolBrandingController::class, 'show'])->middleware('permission:school_branding.view')->name('branding');
    Route::put('/branding', [SchoolBrandingController::class, 'update'])->middleware('permission:school_branding.update')->name('branding.update');
    Route::post('/branding/logo', [SchoolBrandingController::class, 'uploadLogo'])->middleware('permission:school_branding.update')->name('branding.logo');
    Route::post('/branding/reset', [SchoolBrandingController::class, 'reset'])->middleware('permission:school_branding.update')->name('branding.reset');

    // Localization Settings
    Route::get('/localization', [SchoolLocalizationController::class, 'show'])->middleware('permission:school.settings.view')->name('localization');
    Route::put('/localization', [SchoolLocalizationController::class, 'update'])->middleware('permission:school.settings.update')->name('localization.update');

    // Branches
    Route::get('/branches', [BranchController::class, 'index'])->middleware('permission:branches.view')->name('branches');
    Route::post('/branches', [BranchController::class, 'store'])->middleware('permission:branches.create')->name('branches.store');
    Route::put('/branches/{branch}', [BranchController::class, 'update'])->middleware('permission:branches.update')->name('branches.update');
    Route::patch('/branches/{branch}/status', [BranchController::class, 'updateStatus'])->middleware('permission:branches.deactivate|branches.activate')->name('branches.status');
    Route::post('/branches/{branch}/default', [BranchController::class, 'setDefault'])->middleware('permission:branches.update')->name('branches.default');
    Route::put('/branches/{branch}/users', [BranchController::class, 'assignUsers'])->middleware('permission:branches.update')->name('branches.users');
    Route::post('/branches/switch', [BranchController::class, 'switchActive'])->name('branches.switch');

    // Departments
    Route::get('/departments', [DepartmentController::class, 'index'])->middleware('permission:departments.view')->name('departments');
    Route::post('/departments', [DepartmentController::class, 'store'])->middleware('permission:departments.create')->name('departments.store');
    Route::put('/departments/{department}', [DepartmentController::class, 'update'])->middleware('permission:departments.update')->name('departments.update');

    // Academic Years & Terms
    Route::get('/academic-years', [AcademicYearController::class, 'index'])->middleware('permission:academic_years.view')->name('academic-years');
    Route::post('/academic-years', [AcademicYearController::class, 'store'])->middleware('permission:academic_years.create')->name('academic-years.store');
    Route::put('/academic-years/{academicYear}', [AcademicYearController::class, 'update'])->middleware('permission:academic_years.update')->name('academic-years.update');
    Route::post('/academic-years/{academicYear}/current', [AcademicYearController::class, 'setCurrent'])->middleware('permission:academic_years.activate')->name('academic-years.current');
    Route::post('/academic-years/{academicYear}/view', [AcademicYearController::class, 'viewContext'])->middleware('permission:academic_years.view')->name('academic-years.view');
    Route::post('/academic-years/reset-context', [AcademicYearController::class, 'resetContext'])->name('academic-years.reset-context');
    Route::post('/academic-years/{academicYear}/terms', [AcademicYearController::class, 'storeTerm'])->middleware('permission:academic_terms.create')->name('academic-terms.store');
    Route::put('/academic-terms/{term}', [AcademicYearController::class, 'updateTerm'])->middleware('permission:academic_terms.update')->name('academic-terms.update');

    // School Calendar
    Route::get('/calendar', [SchoolCalendarController::class, 'index'])->middleware('permission:school_calendar.view')->name('calendar');
    Route::post('/calendar', [SchoolCalendarController::class, 'store'])->middleware('permission:school_calendar.manage')->name('calendar.store');
    Route::patch('/calendar/{event}/status', [SchoolCalendarController::class, 'updateStatus'])->middleware('permission:school_calendar.manage')->name('calendar.status');
    Route::delete('/calendar/{event}', [SchoolCalendarController::class, 'destroy'])->middleware('permission:school_calendar.manage')->name('calendar.destroy');

    // Working Days & Operating Hours
    Route::get('/schedule', [SchoolScheduleController::class, 'show'])->middleware('permission:school.settings.view')->name('schedule');
    Route::put('/schedule', [SchoolScheduleController::class, 'update'])->middleware('permission:school.settings.update')->name('schedule.update');

    // Grading Policies
    Route::get('/grading', [GradingPolicyController::class, 'index'])->middleware('permission:grading_policies.view')->name('grading');
    Route::post('/grading', [GradingPolicyController::class, 'store'])->middleware('permission:grading_policies.manage')->name('grading.store');

    // Attendance Policies
    Route::get('/attendance', [AttendancePolicyController::class, 'index'])->middleware('permission:attendance_policies.view')->name('attendance');
    Route::post('/attendance', [AttendancePolicyController::class, 'store'])->middleware('permission:attendance_policies.manage')->name('attendance.store');

    // Optional Modules Registry
    Route::get('/modules', [ModuleSettingsController::class, 'index'])->middleware('permission:modules.view')->name('modules');
    Route::patch('/modules/{moduleKey}', [ModuleSettingsController::class, 'toggle'])->middleware('permission:modules.manage')->name('modules.toggle');

    // Initial School Setup Wizard (13 Steps)
    Route::get('/wizard', [SetupWizardController::class, 'show'])->middleware('permission:school_setup.wizard')->name('wizard');
    Route::post('/wizard/step', [SetupWizardController::class, 'saveStep'])->middleware('permission:school_setup.wizard')->name('wizard.step');
    Route::post('/wizard/complete', [SetupWizardController::class, 'complete'])->middleware('permission:school_setup.wizard')->name('wizard.complete');
});
