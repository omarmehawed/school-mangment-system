<?php

declare(strict_types=1);

use App\Modules\Students\Http\Controllers\AdmissionApplicationController;
use App\Modules\Students\Http\Controllers\AdmissionPeriodController;
use App\Modules\Students\Http\Controllers\AdmissionSettingsController;
use App\Modules\Students\Http\Controllers\ClassDistributionController;
use App\Modules\Students\Http\Controllers\GuardianController;
use App\Modules\Students\Http\Controllers\PublicAdmissionController;
use App\Modules\Students\Http\Controllers\StudentClassCardController;
use App\Modules\Students\Http\Controllers\StudentController;
use App\Modules\Students\Http\Controllers\StudentDashboardController;
use App\Modules\Students\Http\Controllers\StudentTrashController;
use App\Modules\Students\Http\Controllers\StudentDocumentController;
use App\Modules\Students\Http\Controllers\StudentEnrollmentController;
use App\Modules\Students\Http\Controllers\StudentImportExportController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth'])->prefix('students')->name('students.')->group(function (): void {
    // 08.19 Student Dashboard
    Route::get('/dashboard', [StudentDashboardController::class, 'index'])
        ->middleware('permission:students.view')
        ->name('dashboard');

    // Students Trash (Permission-Gated, Separate from students.delete)
    Route::get('/trash', [StudentTrashController::class, 'index'])
        ->middleware('permission:students.trash.view')
        ->name('trash.index');
    Route::delete('/{student}', [StudentTrashController::class, 'destroy'])
        ->whereNumber('student')
        ->middleware('permission:students.delete|students.archive|students.update')
        ->name('destroy');
    Route::post('/{student}/restore', [StudentTrashController::class, 'restore'])
        ->whereNumber('student')
        ->middleware('permission:students.trash.restore')
        ->name('trash.restore');
    Route::delete('/trash/{student}/force-delete', [StudentTrashController::class, 'forceDelete'])
        ->whereNumber('student')
        ->middleware('permission:students.trash.force_delete')
        ->name('trash.force-delete');

    // Bulk Student Status Action (Rehabilitation Batch 4)
    Route::post('/bulk-status', [StudentController::class, 'bulkStatus'])
        ->middleware('permission:students.update')
        ->name('bulk-status');

    // 08.05 Guardians Directory
    Route::get('/guardians', [GuardianController::class, 'index'])
        ->middleware('permission:guardians.view')
        ->name('guardians.index');
    Route::post('/guardians', [GuardianController::class, 'store'])
        ->middleware('permission:guardians.create')
        ->name('guardians.store');
    Route::put('/guardians/{guardian}', [GuardianController::class, 'update'])
        ->middleware('permission:guardians.update')
        ->name('guardians.update');
    Route::delete('/guardians/{guardian}', [GuardianController::class, 'destroy'])
        ->middleware('permission:guardians.archive')
        ->name('guardians.destroy');

    // 08.09 Admission Periods & Document Requirements
    Route::get('/admission-periods', [AdmissionPeriodController::class, 'index'])
        ->middleware('permission:admission_periods.view')
        ->name('admission-periods.index');
    Route::post('/admission-periods', [AdmissionPeriodController::class, 'store'])
        ->middleware('permission:admission_periods.manage')
        ->name('admission-periods.store');
    Route::patch('/admission-periods/{period}/status', [AdmissionPeriodController::class, 'changeStatus'])
        ->middleware('permission:admission_periods.manage')
        ->name('admission-periods.status');
    Route::post('/admission-periods/{period}/requirements', [AdmissionPeriodController::class, 'storeRequirement'])
        ->middleware('permission:admission_periods.manage')
        ->name('admission-periods.requirements.store');

    // 08.10–08.11 & 08.14 Admission Applications, Review, Settings & Registration
    Route::get('/applications/settings', [AdmissionSettingsController::class, 'index'])
        ->middleware('permission:admission_applications.view')
        ->name('applications.settings');
    Route::put('/applications/settings', [AdmissionSettingsController::class, 'updateSettings'])
        ->middleware('permission:admission_applications.review')
        ->name('applications.settings.update');
    Route::post('/applications/settings/systems', [AdmissionSettingsController::class, 'storeEducationalSystem'])
        ->middleware('permission:admission_applications.review')
        ->name('applications.settings.systems.store');
    Route::delete('/applications/settings/systems/{educationalSystem}', [AdmissionSettingsController::class, 'destroyEducationalSystem'])
        ->middleware('permission:admission_applications.review')
        ->name('applications.settings.systems.destroy');
    Route::put('/applications/settings/open-grades', [AdmissionSettingsController::class, 'updateOpenGrades'])
        ->middleware('permission:admission_applications.review')
        ->name('applications.settings.open-grades.update');

    Route::get('/applications', [AdmissionApplicationController::class, 'index'])
        ->middleware('permission:admission_applications.view')
        ->name('applications.index');
    Route::get('/applications/{application}', [AdmissionApplicationController::class, 'show'])
        ->middleware('permission:admission_applications.view')
        ->name('applications.show');
    Route::post('/applications/{application}/accept', [AdmissionApplicationController::class, 'accept'])
        ->middleware('permission:admission_applications.accept')
        ->name('applications.accept');
    Route::get('/applications/{application}/photo', [AdmissionApplicationController::class, 'photo'])
        ->middleware('permission:admission_applications.view')
        ->name('applications.photo');
    Route::get('/application-documents/{document}/download', [AdmissionApplicationController::class, 'downloadDocument'])
        ->middleware('permission:admission_applications.view')
        ->name('applications.documents.download');
    Route::post('/applications', [AdmissionApplicationController::class, 'store'])
        ->middleware('permission:admission_applications.create')
        ->name('applications.store');
    Route::patch('/applications/{application}/transition', [AdmissionApplicationController::class, 'transition'])
        ->middleware('permission:admission_applications.review')
        ->name('applications.transition');
    Route::post('/applications/{application}/register', [AdmissionApplicationController::class, 'register'])
        ->middleware('permission:student_enrollments.create')
        ->name('applications.register');
    Route::post('/applications/{application}/interviews', [AdmissionApplicationController::class, 'scheduleInterview'])
        ->middleware('permission:admission_applications.review')
        ->name('applications.interviews.store');
    Route::patch('/applications/{application}/promote-waitlist', [AdmissionApplicationController::class, 'promoteFromWaitlist'])
        ->middleware('permission:admission_applications.accept')
        ->name('applications.promote-waitlist');

    // Class Distribution & Excel Export
    Route::get('/class-distribution', [ClassDistributionController::class, 'index'])
        ->middleware('permission:student_enrollments.view')
        ->name('class-distribution.index');
    Route::post('/class-distribution/classes', [ClassDistributionController::class, 'createClasses'])
        ->middleware('permission:student_class_placements.assign')
        ->name('class-distribution.classes.store');
    Route::post('/class-distribution/assign', [ClassDistributionController::class, 'assignStudents'])
        ->middleware('permission:student_class_placements.assign')
        ->name('class-distribution.assign');
    Route::get('/class-distribution/export', [ClassDistributionController::class, 'exportExcel'])
        ->middleware('permission:student_enrollments.view')
        ->name('class-distribution.export');

    // 08.07 Student Class Cards (بطاقة الفصل) & Signed QR Verification
    Route::get('/cards/verify/{enrollment}', [StudentClassCardController::class, 'verify'])
        ->middleware(['signed', 'permission:student_cards.view'])
        ->name('cards.verify');
    Route::get('/cards/enrollment/{enrollment}', [StudentClassCardController::class, 'show'])
        ->middleware('permission:student_cards.view')
        ->name('cards.show');
    Route::get('/cards/enrollment/{enrollment}/pdf', [StudentClassCardController::class, 'pdfSingle'])
        ->middleware('permission:student_cards.view')
        ->name('cards.show.pdf');
    Route::get('/cards/class/{schoolClass}', [StudentClassCardController::class, 'batchByClass'])
        ->middleware('permission:student_cards.print')
        ->name('cards.batch');
    Route::get('/cards/class/{schoolClass}/pdf', [StudentClassCardController::class, 'pdfBatchByClass'])
        ->middleware('permission:student_cards.print')
        ->name('cards.batch.pdf');
    Route::post('/cards/class/{schoolClass}/queue-pdf', [StudentClassCardController::class, 'queueBatchByClass'])
        ->middleware('permission:student_cards.print')
        ->name('cards.batch.queue');
    Route::get('/cards/batch-jobs', [StudentClassCardController::class, 'batchJobsIndex'])
        ->middleware('permission:student_cards.print')
        ->name('cards.batch-jobs.index');
    Route::get('/cards/batch-jobs/{batchPdfJob}/download', [StudentClassCardController::class, 'downloadBatchJob'])
        ->middleware('permission:student_cards.print')
        ->name('cards.batch-jobs.download');

    // 08.09 Excel/CSV Import Wizard (Template -> Preview -> Confirm) & Export
    Route::get('/import', [StudentImportExportController::class, 'index'])
        ->middleware('permission:students.import')
        ->name('import.index');
    Route::get('/import/template', [StudentImportExportController::class, 'template'])
        ->middleware('permission:students.import')
        ->name('import.template');
    Route::post('/import/preview', [StudentImportExportController::class, 'preview'])
        ->middleware('permission:students.import')
        ->name('import.preview');
    Route::post('/import/confirm', [StudentImportExportController::class, 'confirm'])
        ->middleware('permission:students.import')
        ->name('import.confirm');
    Route::get('/export', [StudentImportExportController::class, 'export'])
        ->middleware('permission:students.export')
        ->name('export');

    // 08.15–08.17 Enrollments, Class Placement, Bulk Placement & Transfers
    Route::get('/enrollments', [StudentEnrollmentController::class, 'index'])
        ->middleware('permission:student_enrollments.view')
        ->name('enrollments.index');
    Route::post('/enrollments/direct', [StudentEnrollmentController::class, 'directEnroll'])
        ->middleware('permission:student_enrollments.register_directly')
        ->name('enrollments.direct');
    Route::post('/enrollments/bulk-place', [StudentEnrollmentController::class, 'bulkPlaceInClass'])
        ->middleware('permission:student_class_placements.bulk_assign')
        ->name('enrollments.bulk-place');
    Route::patch('/enrollments/{enrollment}/place', [StudentEnrollmentController::class, 'placeInClass'])
        ->middleware('permission:student_class_placements.assign')
        ->name('enrollments.place');
    Route::post('/enrollments/{enrollment}/transfers', [StudentEnrollmentController::class, 'requestTransfer'])
        ->middleware('permission:student_transfers.create')
        ->name('enrollments.transfers.store');
    Route::patch('/transfers/{movement}/approve', [StudentEnrollmentController::class, 'approveTransfer'])
        ->middleware('permission:student_transfers.approve')
        ->name('transfers.approve');
    Route::patch('/transfers/{movement}/reject', [StudentEnrollmentController::class, 'rejectTransfer'])
        ->middleware('permission:student_transfers.approve')
        ->name('transfers.reject');

    // 08.13 Private Student Document Endpoints
    Route::get('/documents/{document}/download', [StudentDocumentController::class, 'download'])
        ->middleware('permission:student_documents.view|students.documents.view')
        ->name('documents.download');
    Route::patch('/documents/{document}/verify', [StudentDocumentController::class, 'verify'])
        ->middleware('permission:student_documents.verify|students.documents.edit')
        ->name('documents.verify');
    Route::post('/documents/{document}/replace', [StudentDocumentController::class, 'replace'])
        ->middleware('permission:student_documents.manage|students.documents.edit')
        ->name('documents.replace');
    Route::delete('/documents/{document}', [StudentDocumentController::class, 'destroy'])
        ->middleware('permission:student_documents.manage|students.documents.delete')
        ->name('documents.destroy');

    // 08.06–08.08 Sub-resource Management
    Route::patch('/guardian-links/{link}/end', [StudentController::class, 'endGuardianLink'])
        ->middleware('permission:student_guardians.manage|students.guardians.delete')
        ->name('guardian-links.end');
    Route::patch('/emergency-contacts/{contact}/archive', [StudentController::class, 'archiveEmergencyContact'])
        ->middleware('permission:emergency_contacts.manage')
        ->name('emergency-contacts.archive');
    Route::delete('/previous-schools/{previousSchool}', [StudentController::class, 'destroyPreviousSchool'])
        ->middleware('permission:previous_schools.manage')
        ->name('previous-schools.destroy');

    // 08.04 & 08.18 Student Directory, Duplicate Check, Profile & Status
    Route::post('/check-duplicates', [StudentController::class, 'checkDuplicates'])
        ->middleware('permission:students.create')
        ->name('check-duplicates');
    Route::get('/', [StudentController::class, 'index'])
        ->middleware('permission:students.view')
        ->name('index');
    Route::post('/', [StudentController::class, 'store'])
        ->middleware('permission:students.create')
        ->name('store');
    Route::get('/{student}', [StudentController::class, 'show'])
        ->middleware('permission:students.view|students.profile.view')
        ->name('show');
    Route::put('/{student}', [StudentController::class, 'update'])
        ->middleware('permission:students.update|students.profile.edit')
        ->name('update');
    Route::post('/bulk-platform-access', [StudentController::class, 'bulkPlatformAccess'])
        ->middleware('permission:students.platform_access.manage')
        ->name('bulk-platform-access');
    Route::patch('/{student}/platform-access', [StudentController::class, 'togglePlatformAccess'])
        ->middleware('permission:students.platform_access.manage')
        ->name('platform-access');
    Route::patch('/{student}/status', [StudentController::class, 'changeStatus'])
        ->middleware('permission:students.update|students.profile.edit')
        ->name('status');
    Route::post('/{student}/guardians', [StudentController::class, 'attachGuardian'])
        ->middleware('permission:student_guardians.manage|students.guardians.create')
        ->name('guardians.attach');
    Route::post('/{student}/emergency-contacts', [StudentController::class, 'storeEmergencyContact'])
        ->middleware('permission:emergency_contacts.manage|students.guardians.create')
        ->name('emergency-contacts.store');
    Route::post('/{student}/previous-schools', [StudentController::class, 'storePreviousSchool'])
        ->middleware('permission:previous_schools.manage|students.affairs.view')
        ->name('previous-schools.store');
    Route::post('/{student}/documents', [StudentDocumentController::class, 'store'])
        ->middleware('permission:student_documents.upload|students.documents.create')
        ->name('documents.store');
});

// Public & Internal Multi-Step Admission Application Form (no login required for public link)
Route::middleware(['web'])->prefix('apply')->name('admissions.apply.')->group(function (): void {
    Route::post('/draft', [PublicAdmissionController::class, 'saveDraft'])->name('draft');
    Route::post('/check-duplicate', [PublicAdmissionController::class, 'checkDuplicate'])->name('check-duplicate');
    Route::post('/resume', [PublicAdmissionController::class, 'resume'])->name('resume');
    Route::post('/sibling-lookup', [PublicAdmissionController::class, 'lookupSibling'])->name('sibling-lookup');
    Route::post('/{application}/documents', [PublicAdmissionController::class, 'uploadDocument'])->name('documents');
    Route::post('/{application}/submit', [PublicAdmissionController::class, 'submit'])->name('submit');
    Route::get('/{application}/pdf', [PublicAdmissionController::class, 'pdf'])->name('pdf');
    Route::get('/{academicYearCode?}', [PublicAdmissionController::class, 'show'])->name('show');
});
