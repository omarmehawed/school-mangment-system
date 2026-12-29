<?php

declare(strict_types=1);

use App\Modules\StudentAffairs\Http\Controllers\BehavioralIncidentController;
use App\Modules\StudentAffairs\Http\Controllers\BehaviorAndSummonsHubController;
use App\Modules\StudentAffairs\Http\Controllers\FollowUpActionController;
use App\Modules\StudentAffairs\Http\Controllers\GuardianSummonsController;
use App\Modules\StudentAffairs\Http\Controllers\LostAndFoundAdminController;
use App\Modules\StudentAffairs\Http\Controllers\ParentDayController;
use App\Modules\StudentAffairs\Http\Controllers\ParentRelationsController;
use App\Modules\StudentAffairs\Http\Controllers\PortalTransferRequestController;
use App\Modules\StudentAffairs\Http\Controllers\StudentAffairsCaseController;
use App\Modules\StudentAffairs\Http\Controllers\StudentAffairsDashboardController;
use App\Modules\StudentAffairs\Http\Controllers\StudentAffairsReportController;
use App\Modules\StudentAffairs\Http\Controllers\StudentAffairsSettingsController;
use App\Modules\StudentAffairs\Http\Controllers\StudentCertificateController;
use App\Modules\StudentAffairs\Http\Controllers\StudentRequestController;
use App\Modules\StudentAffairs\Http\Controllers\TransferWithdrawalCaseController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth'])->prefix('student-affairs')->name('student-affairs.')->group(function (): void {
    // 09.15 Dashboard
    Route::get('/dashboard', [StudentAffairsDashboardController::class, 'index'])
        ->middleware('permission:student_affairs.view')
        ->name('dashboard');

    // Lost & Found Operational Management (Rehabilitation Batch 5)
    Route::get('/lost-and-found', [LostAndFoundAdminController::class, 'index'])
        ->middleware('permission:lost_and_found.manage|student_affairs.view')
        ->name('lost-and-found.index');
    Route::post('/lost-and-found', [LostAndFoundAdminController::class, 'store'])
        ->middleware('permission:lost_and_found.manage|student_affairs.cases.manage')
        ->name('lost-and-found.store');
    Route::patch('/lost-and-found/{item}', [LostAndFoundAdminController::class, 'update'])
        ->middleware('permission:lost_and_found.manage|student_affairs.cases.manage')
        ->name('lost-and-found.update');
    Route::post('/lost-and-found/{item}/return', [LostAndFoundAdminController::class, 'recordReturn'])
        ->middleware('permission:lost_and_found.manage|student_affairs.cases.manage')
        ->name('lost-and-found.return');

    // Unified Student/Parent Portal Transfer Requests Review & Execution (Rehabilitation Batch 4)
    Route::get('/transfer-requests', [PortalTransferRequestController::class, 'index'])
        ->middleware('permission:student_transfers.manage|student_affairs.view')
        ->name('transfer-requests.index');
    Route::post('/transfer-requests/{transferRequest}/approve', [PortalTransferRequestController::class, 'approve'])
        ->middleware('permission:student_transfers.manage|student_affairs.cases.manage')
        ->name('transfer-requests.approve');
    Route::post('/transfer-requests/{transferRequest}/reject', [PortalTransferRequestController::class, 'reject'])
        ->middleware('permission:student_transfers.manage|student_affairs.cases.manage')
        ->name('transfer-requests.reject');

    // 09.04 Notes & Records
    Route::get('/notes', [StudentAffairsCaseController::class, 'indexNotes'])
        ->middleware('permission:student_affairs.records.view')
        ->name('notes.index');
    Route::post('/notes', [StudentAffairsCaseController::class, 'storeNote'])
        ->middleware('permission:student_affairs.records.create')
        ->name('notes.store');
    Route::patch('/notes/{note}/archive', [StudentAffairsCaseController::class, 'archiveNote'])
        ->middleware('permission:student_affairs.records.create')
        ->name('notes.archive');

    // 09.05 Cases
    Route::get('/cases', [StudentAffairsCaseController::class, 'indexCases'])
        ->middleware('permission:student_affairs.cases.view')
        ->name('cases.index');
    Route::post('/cases', [StudentAffairsCaseController::class, 'storeCase'])
        ->middleware('permission:student_affairs.cases.manage')
        ->name('cases.store');
    Route::patch('/cases/{affairsCase}/status', [StudentAffairsCaseController::class, 'transitionCase'])
        ->middleware('permission:student_affairs.cases.manage')
        ->name('cases.status');

    // Consolidated Behavioral Incidents, Disciplinary Actions & Parent Summonses Hub
    Route::get('/behavior-hub', [BehaviorAndSummonsHubController::class, 'index'])
        ->middleware('permission:behavioral_incidents.view')
        ->name('behavior-hub.index');
    Route::post('/behavior-hub/incidents', [BehaviorAndSummonsHubController::class, 'storeIncident'])
        ->middleware('permission:behavioral_incidents.create')
        ->name('behavior-hub.incidents.store');
    Route::post('/behavior-hub/actions', [BehaviorAndSummonsHubController::class, 'storeAction'])
        ->middleware('permission:disciplinary_actions.propose')
        ->name('behavior-hub.actions.store');
    Route::get('/behavior-hub/incidents/{incident}/pdf', [BehaviorAndSummonsHubController::class, 'incidentPdf'])
        ->middleware('permission:behavioral_incidents.view')
        ->name('behavior-hub.incidents.pdf');

    // Parent Day (Email Notifications + Teacher Slot Booking)
    Route::get('/parent-days', [ParentDayController::class, 'index'])
        ->middleware('permission:parent_meetings.view')
        ->name('parent-days.index');
    Route::post('/parent-days', [ParentDayController::class, 'store'])
        ->middleware('permission:parent_meetings.manage')
        ->name('parent-days.store');
    Route::post('/parent-days/{parentDay}/publish', [ParentDayController::class, 'publishAndNotify'])
        ->middleware('permission:parent_meetings.manage')
        ->name('parent-days.publish');
    Route::post('/parent-day-slots/{slot}/book', [ParentDayController::class, 'bookSlot'])
        ->middleware('permission:parent_meetings.manage')
        ->name('parent-days.slots.book');
    Route::patch('/parent-day-slots/{slot}/status', [ParentDayController::class, 'updateSlotStatus'])
        ->middleware('permission:parent_meetings.manage')
        ->name('parent-days.slots.status');

    // 09.06 Behavioral Incidents
    Route::get('/incidents', [BehavioralIncidentController::class, 'indexIncidents'])
        ->middleware('permission:behavioral_incidents.view')
        ->name('incidents.index');
    Route::post('/incidents', [BehavioralIncidentController::class, 'storeIncident'])
        ->middleware('permission:behavioral_incidents.create')
        ->name('incidents.store');
    Route::patch('/incidents/{incident}/status', [BehavioralIncidentController::class, 'updateIncidentStatus'])
        ->middleware('permission:behavioral_incidents.review')
        ->name('incidents.status');

    // 09.07 Discipline & Appeals
    Route::get('/discipline', [BehavioralIncidentController::class, 'indexDiscipline'])
        ->middleware('permission:disciplinary_actions.view')
        ->name('discipline.index');
    Route::post('/discipline', [BehavioralIncidentController::class, 'proposeAction'])
        ->middleware('permission:disciplinary_actions.propose')
        ->name('discipline.store');
    Route::patch('/discipline/{action}/approve', [BehavioralIncidentController::class, 'approveAction'])
        ->middleware('permission:disciplinary_actions.approve')
        ->name('discipline.approve');
    Route::post('/discipline/{action}/reviews', [BehavioralIncidentController::class, 'requestReview'])
        ->middleware('permission:disciplinary_actions.review')
        ->name('discipline.reviews.store');
    Route::patch('/discipline/reviews/{review}/decide', [BehavioralIncidentController::class, 'decideReview'])
        ->middleware('permission:disciplinary_actions.review')
        ->name('discipline.reviews.decide');

    // 09.08–09.09 Parent Summons & Meetings
    Route::get('/summons', [ParentRelationsController::class, 'indexSummons'])
        ->middleware('permission:parent_summons.view')
        ->name('summons.index');
    Route::post('/summons', [ParentRelationsController::class, 'storeSummons'])
        ->middleware('permission:parent_summons.manage')
        ->name('summons.store');
    Route::patch('/summons/{summons}/status', [ParentRelationsController::class, 'updateSummonsStatus'])
        ->middleware('permission:parent_summons.manage')
        ->name('summons.status');
    Route::get('/summons/{summons}/pdf', [ParentRelationsController::class, 'summonsPdf'])
        ->middleware('permission:parent_summons.view')
        ->name('summons.pdf');

    Route::get('/meetings', [ParentRelationsController::class, 'indexMeetings'])
        ->middleware('permission:parent_meetings.view')
        ->name('meetings.index');
    Route::post('/meetings', [ParentRelationsController::class, 'storeMeeting'])
        ->middleware('permission:parent_meetings.manage')
        ->name('meetings.store');
    Route::patch('/meetings/{meeting}/close', [ParentRelationsController::class, 'closeMeeting'])
        ->middleware('permission:parent_meetings.manage')
        ->name('meetings.close');
    Route::get('/meetings/{meeting}/pdf', [ParentRelationsController::class, 'meetingMinutesPdf'])
        ->middleware('permission:parent_meetings.view')
        ->name('meetings.pdf');

    // 09.10–09.11 Student Requests
    Route::get('/requests', [StudentRequestController::class, 'index'])
        ->middleware('permission:student_requests.view')
        ->name('requests.index');
    Route::post('/requests', [StudentRequestController::class, 'store'])
        ->middleware('permission:student_requests.manage')
        ->name('requests.store');
    Route::patch('/requests/{studentRequest}/transition', [StudentRequestController::class, 'transition'])
        ->middleware('permission:student_requests.manage')
        ->name('requests.transition');

    // 09.12 Student Certificates
    Route::get('/certificates', [StudentCertificateController::class, 'index'])
        ->middleware('permission:student_certificates.view')
        ->name('certificates.index');
    Route::post('/certificates', [StudentCertificateController::class, 'store'])
        ->middleware('permission:student_certificates.issue')
        ->name('certificates.store');
    Route::patch('/certificates/{certificate}/issue', [StudentCertificateController::class, 'issue'])
        ->middleware('permission:student_certificates.issue')
        ->name('certificates.issue');
    Route::patch('/certificates/{certificate}/cancel', [StudentCertificateController::class, 'cancel'])
        ->middleware('permission:student_certificates.issue')
        ->name('certificates.cancel');
    Route::get('/certificates/{certificate}/pdf', [StudentCertificateController::class, 'pdf'])
        ->middleware('permission:student_certificates.view')
        ->name('certificates.pdf');

    // 09.13–09.14 Transfer & Withdrawal Administration Cases
    Route::get('/transfer-cases', [TransferWithdrawalCaseController::class, 'indexTransfers'])
        ->middleware('permission:student_transfer_cases.view')
        ->name('transfer-cases.index');
    Route::post('/transfer-cases', [TransferWithdrawalCaseController::class, 'storeTransfer'])
        ->middleware('permission:student_transfer_cases.manage')
        ->name('transfer-cases.store');
    Route::patch('/transfer-cases/{transferCase}/execute', [TransferWithdrawalCaseController::class, 'executeTransfer'])
        ->middleware('permission:student_transfer_cases.manage')
        ->name('transfer-cases.execute');

    Route::get('/withdrawal-cases', [TransferWithdrawalCaseController::class, 'indexWithdrawals'])
        ->middleware('permission:student_withdrawal_cases.view')
        ->name('withdrawal-cases.index');
    Route::post('/withdrawal-cases', [TransferWithdrawalCaseController::class, 'storeWithdrawal'])
        ->middleware('permission:student_withdrawal_cases.manage')
        ->name('withdrawal-cases.store');
    Route::patch('/withdrawal-clearances/{clearanceItem}', [TransferWithdrawalCaseController::class, 'updateClearance'])
        ->middleware('permission:student_withdrawal_cases.manage')
        ->name('withdrawal-clearances.update');
    Route::patch('/withdrawal-cases/{withdrawalCase}/complete', [TransferWithdrawalCaseController::class, 'completeWithdrawal'])
        ->middleware('permission:student_withdrawal_cases.manage')
        ->name('withdrawal-cases.complete');

    // 09.06 Follow-Up Actions
    Route::get('/follow-ups', [FollowUpActionController::class, 'index'])
        ->middleware('permission:follow_up_actions.view')
        ->name('follow-ups.index');
    Route::post('/follow-ups', [FollowUpActionController::class, 'store'])
        ->middleware('permission:follow_up_actions.manage')
        ->name('follow-ups.store');
    Route::patch('/follow-ups/{followUp}/complete', [FollowUpActionController::class, 'complete'])
        ->middleware('permission:follow_up_actions.manage')
        ->name('follow-ups.complete');

    // 09.09 Student Affairs Settings & 09.12 Reports & Signed Certificate Verification
    Route::get('/settings', [StudentAffairsSettingsController::class, 'edit'])
        ->middleware('permission:student_affairs.manage_settings')
        ->name('settings.index');
    Route::put('/settings', [StudentAffairsSettingsController::class, 'update'])
        ->middleware('permission:student_affairs.manage_settings')
        ->name('settings.update');
    Route::get('/reports', [StudentAffairsReportController::class, 'index'])
        ->middleware('permission:student_affairs.reports')
        ->name('reports.index');
    Route::get('/reports/export-summons', [StudentAffairsReportController::class, 'export'])
        ->middleware('permission:student_affairs.reports')
        ->name('reports.export-summons');
    Route::get('/certificates/verify/{certificate}', [StudentCertificateController::class, 'verify'])
        ->middleware(['signed', 'permission:issued_documents.verify'])
        ->name('certificates.verify');
});

// 09.07 Minimal Guardian-Facing Summons Screens (Parent role only)
Route::middleware(['web', 'auth', 'permission:guardian_summons.access'])->prefix('guardian')->name('guardian.')->group(function (): void {
    Route::get('/summons', [GuardianSummonsController::class, 'index'])->name('summons.index');
    Route::patch('/summons/{summons}/acknowledge', [GuardianSummonsController::class, 'acknowledge'])->name('summons.acknowledge');
    Route::patch('/summons/{summons}/reschedule', [GuardianSummonsController::class, 'requestReschedule'])->name('summons.reschedule');
});
