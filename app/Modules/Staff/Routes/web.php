<?php

declare(strict_types=1);

use App\Modules\Staff\Http\Controllers\EmploymentRecordController;
use App\Modules\Staff\Http\Controllers\StaffClassificationController;
use App\Modules\Staff\Http\Controllers\StaffContractController;
use App\Modules\Staff\Http\Controllers\StaffDashboardController;
use App\Modules\Staff\Http\Controllers\StaffDocumentController;
use App\Modules\Staff\Http\Controllers\StaffProfileController;
use App\Modules\Staff\Http\Controllers\StaffSelfServiceController;
use App\Modules\Staff\Http\Controllers\TeacherManagementController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth'])->prefix('staff')->name('staff.')->group(function (): void {
    // Staff Dashboard (07.17)
    Route::get('/dashboard', [StaffDashboardController::class, 'index'])
        ->middleware('permission:staff.view')
        ->name('dashboard');

    // Dedicated Teachers Management Directory & Workload (Rehabilitation Batch 7)
    Route::get('/teachers', [TeacherManagementController::class, 'index'])
        ->middleware('permission:staff.view|teachers.view')
        ->name('teachers.index');
    Route::patch('/teachers/{staffProfile}', [TeacherManagementController::class, 'update'])
        ->middleware('permission:staff.update|teachers.manage')
        ->name('teachers.update');
    Route::delete('/teachers/{staffProfile}/archive', [TeacherManagementController::class, 'archive'])
        ->middleware('permission:staff.archive|teachers.manage')
        ->name('teachers.archive');

    // Staff Self-Service (Contact Info & My Payslips)
    Route::get('/self-service', [StaffSelfServiceController::class, 'index'])
        ->middleware('permission:staff_self_service.access')
        ->name('self-service.index');
    Route::patch('/self-service/contact', [StaffSelfServiceController::class, 'updateContact'])
        ->middleware('permission:staff_self_service.access')
        ->name('self-service.contact');
    Route::get('/my-payslips', [\App\Modules\Finance\Http\Controllers\PayrollController::class, 'myPayslips'])
        ->name('my-payslips');
    Route::get('/my-payslips/{item}/pdf', [\App\Modules\Finance\Http\Controllers\PayrollController::class, 'myPayslipPdf'])
        ->name('my-payslips.pdf');

    // Configurable Classifications & Document Types (07.03 & 07.14)
    Route::get('/classifications', [StaffClassificationController::class, 'index'])
        ->middleware('permission:staff_categories.view|job_positions.view|employment_types.view')
        ->name('classifications.index');
    Route::post('/classifications/categories', [StaffClassificationController::class, 'storeCategory'])
        ->middleware('permission:staff_categories.manage')
        ->name('classifications.categories.store');
    Route::put('/classifications/categories/{category}', [StaffClassificationController::class, 'updateCategory'])
        ->middleware('permission:staff_categories.manage')
        ->name('classifications.categories.update');
    Route::delete('/classifications/categories/{category}', [StaffClassificationController::class, 'destroyCategory'])
        ->middleware('permission:staff_categories.manage')
        ->name('classifications.categories.destroy');

    Route::post('/classifications/positions', [StaffClassificationController::class, 'storePosition'])
        ->middleware('permission:job_positions.manage')
        ->name('classifications.positions.store');
    Route::put('/classifications/positions/{position}', [StaffClassificationController::class, 'updatePosition'])
        ->middleware('permission:job_positions.manage')
        ->name('classifications.positions.update');
    Route::delete('/classifications/positions/{position}', [StaffClassificationController::class, 'destroyPosition'])
        ->middleware('permission:job_positions.manage')
        ->name('classifications.positions.destroy');

    Route::post('/classifications/employment-types', [StaffClassificationController::class, 'storeEmploymentType'])
        ->middleware('permission:employment_types.manage')
        ->name('classifications.employment-types.store');
    Route::put('/classifications/employment-types/{employmentType}', [StaffClassificationController::class, 'updateEmploymentType'])
        ->middleware('permission:employment_types.manage')
        ->name('classifications.employment-types.update');
    Route::delete('/classifications/employment-types/{employmentType}', [StaffClassificationController::class, 'destroyEmploymentType'])
        ->middleware('permission:employment_types.manage')
        ->name('classifications.employment-types.destroy');

    Route::post('/classifications/document-types', [StaffClassificationController::class, 'storeDocumentType'])
        ->middleware('permission:staff_documents.manage')
        ->name('classifications.document-types.store');
    Route::delete('/classifications/document-types/{documentType}', [StaffClassificationController::class, 'destroyDocumentType'])
        ->middleware('permission:staff_documents.manage')
        ->name('classifications.document-types.destroy');

    // Employment Record, Branch Assignment, Specialization, Qualification, Certification, Availability Transitions
    Route::patch('/employment-records/{employmentRecord}/status', [EmploymentRecordController::class, 'transitionEmploymentRecord'])
        ->middleware('permission:employment_records.manage')
        ->name('employment-records.status');
    Route::patch('/branch-assignments/{assignment}/end', [EmploymentRecordController::class, 'endBranchAssignment'])
        ->middleware('permission:employee_branch_assignments.manage')
        ->name('branch-assignments.end');
    Route::delete('/specializations/{specialization}', [EmploymentRecordController::class, 'destroySpecialization'])
        ->middleware('permission:teacher_specializations.manage')
        ->name('specializations.destroy');
    Route::patch('/qualifications/{qualification}/verify', [EmploymentRecordController::class, 'verifyQualification'])
        ->middleware('permission:employee_qualifications.manage')
        ->name('qualifications.verify');
    Route::patch('/certifications/{certification}/verify', [EmploymentRecordController::class, 'verifyCertification'])
        ->middleware('permission:employee_certifications.manage')
        ->name('certifications.verify');
    Route::delete('/availability/{availabilityRule}', [EmploymentRecordController::class, 'destroyAvailability'])
        ->middleware('permission:teacher_availability.manage')
        ->name('availability.destroy');

    // Private Document Download, Safe Replacement & Archival (07.14)
    Route::get('/documents/{document}/download', [StaffDocumentController::class, 'download'])
        ->middleware('permission:staff_documents.download')
        ->name('documents.download');
    Route::post('/documents/{document}/replace', [StaffDocumentController::class, 'replace'])
        ->middleware('permission:staff_documents.manage')
        ->name('documents.replace');
    Route::delete('/documents/{document}', [StaffDocumentController::class, 'destroy'])
        ->middleware('permission:staff_documents.manage')
        ->name('documents.destroy');

    // Contract Termination (07.13)
    Route::patch('/contracts/{contract}/terminate', [StaffContractController::class, 'terminate'])
        ->middleware('permission:staff_contracts.manage')
        ->name('contracts.terminate');

    // Employee Directory & Profile Tabs (07.04–07.16)
    Route::get('/', [StaffProfileController::class, 'index'])
        ->middleware('permission:staff.view')
        ->name('index');
    Route::get('/create', [StaffProfileController::class, 'create'])
        ->middleware('permission:staff.create')
        ->name('create');
    Route::post('/', [StaffProfileController::class, 'store'])
        ->middleware('permission:staff.create')
        ->name('store');
    Route::get('/{staff}', [StaffProfileController::class, 'show'])
        ->middleware('permission:staff.view')
        ->name('show');
    Route::get('/{staff}/edit', [StaffProfileController::class, 'edit'])
        ->middleware('permission:staff.update')
        ->name('edit');
    Route::put('/{staff}', [StaffProfileController::class, 'update'])
        ->middleware('permission:staff.update')
        ->name('update');
    Route::patch('/{staff}/status', [StaffProfileController::class, 'changeStatus'])
        ->middleware('permission:staff.change_status')
        ->name('status');

    // User Account Linking & Unlinking (07.15)
    Route::post('/{staff}/link-account', [StaffProfileController::class, 'linkAccount'])
        ->middleware('permission:staff.link_account')
        ->name('link-account');
    Route::delete('/{staff}/unlink-account', [StaffProfileController::class, 'unlinkAccount'])
        ->middleware('permission:staff.unlink_account')
        ->name('unlink-account');
    Route::post('/{staff}/create-account', [StaffProfileController::class, 'createAccount'])
        ->middleware('permission:staff.link_account')
        ->name('create-account');

    // Employment Records, Branch Assignments, Teacher Profile, Specializations, Qualifications, Experience, Certifications, Availability
    Route::post('/{staff}/employment-records', [EmploymentRecordController::class, 'storeEmploymentRecord'])
        ->middleware('permission:employment_records.manage')
        ->name('employment-records.store');
    Route::post('/{staff}/branch-assignments', [EmploymentRecordController::class, 'storeBranchAssignment'])
        ->middleware('permission:employee_branch_assignments.manage')
        ->name('branch-assignments.store');
    Route::put('/{staff}/teacher-details', [StaffProfileController::class, 'updateTeacherDetails'])
        ->middleware('permission:teachers.update')
        ->name('teacher-details');
    Route::put('/{staff}/teachable-subjects', [StaffProfileController::class, 'syncTeachableSubjects'])
        ->middleware('permission:teachers.update')
        ->name('teachable-subjects');
    Route::post('/{staff}/specializations', [EmploymentRecordController::class, 'storeSpecialization'])
        ->middleware('permission:teacher_specializations.manage')
        ->name('specializations.store');
    Route::post('/{staff}/employee-qualifications', [EmploymentRecordController::class, 'storeQualification'])
        ->middleware('permission:employee_qualifications.manage')
        ->name('employee-qualifications.store');
    Route::post('/{staff}/employee-experiences', [EmploymentRecordController::class, 'storeExperience'])
        ->middleware('permission:employee_experiences.manage')
        ->name('employee-experiences.store');
    Route::post('/{staff}/employee-certifications', [EmploymentRecordController::class, 'storeCertification'])
        ->middleware('permission:employee_certifications.manage')
        ->name('employee-certifications.store');
    Route::post('/{staff}/availability', [EmploymentRecordController::class, 'storeAvailability'])
        ->middleware('permission:teacher_availability.manage')
        ->name('availability.store');
    Route::post('/{staff}/contracts', [StaffContractController::class, 'store'])
        ->middleware('permission:staff_contracts.manage')
        ->name('contracts.store');
    Route::post('/{staff}/documents', [StaffDocumentController::class, 'store'])
        ->middleware('permission:staff_documents.manage')
        ->name('documents.store');
});
