<?php

declare(strict_types=1);

use App\Modules\Examinations\Http\Controllers\ExamCommitteeController;
use App\Modules\Examinations\Http\Controllers\ExamController;
use App\Modules\Examinations\Http\Controllers\ExamGradingController;
use App\Modules\Examinations\Http\Controllers\ExaminationsHubController;
use App\Modules\Examinations\Http\Controllers\ExamIncidentController;
use App\Modules\Examinations\Http\Controllers\ExamPaperBuilderController;
use App\Modules\Examinations\Http\Controllers\ExamPeriodController;
use App\Modules\Examinations\Http\Controllers\ExamPrintController;
use App\Modules\Examinations\Http\Controllers\ExamReportController;
use App\Modules\Examinations\Http\Controllers\ExamTimetableController;
use App\Modules\Examinations\Http\Controllers\ExamTypeController;
use App\Modules\Examinations\Http\Controllers\InvigilatorExamDayController;
use App\Modules\Examinations\Http\Controllers\OnlineExamController;
use App\Modules\Examinations\Http\Controllers\OnlineExamMonitorController;
use App\Modules\Examinations\Http\Controllers\QuestionBankController;
use App\Modules\Portals\Http\Middleware\EnsureStudentPlatformNotSuspended;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->prefix('examinations')->name('examinations.')->group(static function (): void {
    // Unified Examinations Hub
    Route::get('/', [ExaminationsHubController::class, 'index'])
        ->middleware('permission:examinations.view')
        ->name('index');

    // Exam Timetable (Admin / Student Affairs)
    Route::get('/timetable', [ExamTimetableController::class, 'index'])
        ->middleware('permission:examinations.view')
        ->name('timetable.index');
    Route::post('/timetable', [ExamTimetableController::class, 'store'])
        ->middleware('permission:examinations.manage')
        ->name('timetable.store');
    Route::patch('/timetable/{entry}', [ExamTimetableController::class, 'update'])
        ->middleware('permission:examinations.manage')
        ->name('timetable.update');
    Route::delete('/timetable/{entry}', [ExamTimetableController::class, 'destroy'])
        ->middleware('permission:examinations.manage')
        ->name('timetable.destroy');

    // Exam Types
    Route::post('/types', [ExamTypeController::class, 'store'])
        ->middleware('permission:examinations.manage')
        ->name('types.store');
    Route::patch('/types/{examType}', [ExamTypeController::class, 'update'])
        ->middleware('permission:examinations.manage')
        ->name('types.update');
    Route::post('/types/{examType}/toggle-active', [ExamTypeController::class, 'toggleActive'])
        ->middleware('permission:examinations.manage')
        ->name('types.toggle-active');

    // Exam Periods
    Route::post('/periods', [ExamPeriodController::class, 'store'])
        ->middleware('permission:examinations.manage')
        ->name('periods.store');
    Route::patch('/periods/{examPeriod}', [ExamPeriodController::class, 'update'])
        ->middleware('permission:examinations.manage')
        ->name('periods.update');
    Route::post('/periods/{examPeriod}/status', [ExamPeriodController::class, 'updateStatus'])
        ->middleware('permission:examinations.manage')
        ->name('periods.status');

    // Exams CRUD & Lifecycle
    Route::post('/exams', [ExamController::class, 'store'])
        ->middleware('permission:examinations.create')
        ->name('exams.store');
    Route::patch('/exams/{exam}', [ExamController::class, 'update'])
        ->middleware('permission:examinations.manage')
        ->name('exams.update');
    Route::post('/exams/{exam}/transition', [ExamController::class, 'transition'])
        ->middleware('permission:examinations.manage')
        ->name('exams.transition');
    Route::post('/exams/{exam}/check-conflicts', [ExamController::class, 'checkConflicts'])
        ->middleware('permission:examinations.manage')
        ->name('exams.check-conflicts');
    Route::post('/exams/{exam}/sync-participations', [ExamController::class, 'syncParticipations'])
        ->middleware('permission:examinations.manage')
        ->name('exams.sync-participations');

    // Question Bank
    Route::get('/question-bank', [QuestionBankController::class, 'index'])
        ->middleware('permission:examinations.bank.view')
        ->name('question-bank.index');
    Route::post('/question-bank', [QuestionBankController::class, 'store'])
        ->middleware('permission:examinations.bank.manage')
        ->name('question-bank.store');
    Route::patch('/question-bank/{question}', [QuestionBankController::class, 'update'])
        ->middleware('permission:examinations.bank.manage')
        ->name('question-bank.update');
    Route::post('/question-bank/{question}/archive', [QuestionBankController::class, 'archive'])
        ->middleware('permission:examinations.bank.manage')
        ->name('question-bank.archive');
    Route::get('/question-bank/{question}/preview', [QuestionBankController::class, 'preview'])
        ->middleware('permission:examinations.bank.view')
        ->name('question-bank.preview');
    Route::post('/question-bank/tags', [QuestionBankController::class, 'storeTag'])
        ->middleware('permission:examinations.bank.manage')
        ->name('question-bank.tags.store');

    // Paper Builder Workspace
    Route::get('/exams/{exam}/paper-builder', [ExamPaperBuilderController::class, 'show'])
        ->middleware('permission:examinations.papers.manage')
        ->name('paper-builder.show');
    Route::post('/exams/{exam}/paper-builder/save', [ExamPaperBuilderController::class, 'save'])
        ->middleware('permission:examinations.papers.manage')
        ->name('paper-builder.save');
    Route::post('/exams/{exam}/paper-builder/random-pick', [ExamPaperBuilderController::class, 'randomPick'])
        ->middleware('permission:examinations.papers.manage')
        ->name('paper-builder.random-pick');
    Route::post('/exams/{exam}/paper-builder/versions/{version}/approve', [ExamPaperBuilderController::class, 'approve'])
        ->middleware('permission:examinations.papers.approve')
        ->name('paper-builder.approve');

    // Committees, Rooms, Seating & Invigilators
    Route::post('/committees', [ExamCommitteeController::class, 'store'])
        ->middleware('permission:examinations.committees.manage')
        ->name('committees.store');
    Route::patch('/committees/{committee}', [ExamCommitteeController::class, 'update'])
        ->middleware('permission:examinations.committees.manage')
        ->name('committees.update');
    Route::post('/committees/{committee}/rooms', [ExamCommitteeController::class, 'storeRoom'])
        ->middleware('permission:examinations.committees.manage')
        ->name('committees.rooms.store');
    Route::post('/exams/{exam}/seats/auto-allocate', [ExamCommitteeController::class, 'autoAllocate'])
        ->middleware('permission:examinations.committees.manage')
        ->name('seats.auto-allocate');
    Route::post('/exams/{exam}/seats/manual-allocate', [ExamCommitteeController::class, 'manualAllocate'])
        ->middleware('permission:examinations.committees.manage')
        ->name('seats.manual-allocate');
    Route::post('/seats/{allocation}/reallocate', [ExamCommitteeController::class, 'reallocate'])
        ->middleware('permission:examinations.committees.manage')
        ->name('seats.reallocate');
    Route::get('/exams/{exam}/seats/export', [ExamCommitteeController::class, 'exportSeats'])
        ->middleware('permission:examinations.committees.manage')
        ->name('seats.export');
    Route::post('/exams/{exam}/seats/import', [ExamCommitteeController::class, 'importSeats'])
        ->middleware('permission:examinations.committees.manage')
        ->name('seats.import');
    Route::post('/exams/{exam}/invigilators', [ExamCommitteeController::class, 'assignInvigilator'])
        ->middleware('permission:examinations.committees.manage')
        ->name('invigilators.assign');
    Route::post('/invigilators/{assignment}/replace', [ExamCommitteeController::class, 'replaceInvigilator'])
        ->middleware('permission:examinations.committees.manage')
        ->name('invigilators.replace');

    // Grading & Moderation Workspace
    Route::get('/exams/{exam}/grading', [ExamGradingController::class, 'show'])
        ->middleware('permission:examinations.grading.grade')
        ->name('grading.show');
    Route::post('/exams/{exam}/grading/question', [ExamGradingController::class, 'gradeQuestion'])
        ->middleware('permission:examinations.grading.grade')
        ->name('grading.question');
    Route::post('/exams/{exam}/grading/auto-grade', [ExamGradingController::class, 'autoGrade'])
        ->middleware('permission:examinations.grading.grade')
        ->name('grading.auto-grade');
    Route::post('/exams/{exam}/grading/offline-score', [ExamGradingController::class, 'recordOfflineScore'])
        ->middleware('permission:examinations.grading.grade')
        ->name('grading.offline-score');
    Route::post('/exams/{exam}/grading/import-scores', [ExamGradingController::class, 'importScores'])
        ->middleware('permission:examinations.grading.grade')
        ->name('grading.import-scores');
    Route::post('/exams/{exam}/grading/anonymous-codes', [ExamGradingController::class, 'generateAnonymousCodes'])
        ->middleware('permission:examinations.grading.moderate')
        ->name('grading.anonymous-codes');
    Route::post('/exams/{exam}/grading/submit-moderation', [ExamGradingController::class, 'submitModeration'])
        ->middleware('permission:examinations.grading.grade')
        ->name('grading.submit-moderation');
    Route::post('/scores/{score}/moderate', [ExamGradingController::class, 'moderateScore'])
        ->middleware('permission:examinations.grading.moderate')
        ->name('grading.moderate-score');
    Route::post('/exams/{exam}/grading/cancel-question', [ExamGradingController::class, 'cancelQuestion'])
        ->middleware('permission:examinations.grading.moderate')
        ->name('grading.cancel-question');
    Route::post('/exams/{exam}/grading/approve', [ExamGradingController::class, 'approveGrading'])
        ->middleware('permission:examinations.grading.moderate')
        ->name('grading.approve');
    Route::post('/exams/{exam}/grading/publish', [ExamGradingController::class, 'publish'])
        ->middleware('permission:examinations.publish')
        ->name('grading.publish');
    Route::post('/exams/{exam}/grading/withdraw', [ExamGradingController::class, 'withdraw'])
        ->middleware('permission:examinations.publish')
        ->name('grading.withdraw');

    // Invigilator Exam-Day Workspace
    Route::get('/invigilator/exam-day', [InvigilatorExamDayController::class, 'index'])
        ->middleware('permission:examinations.invigilate')
        ->name('invigilator.exam-day');
    Route::post('/invigilator/exams/{exam}/roll-call', [InvigilatorExamDayController::class, 'markRollCall'])
        ->middleware('permission:examinations.invigilate')
        ->name('invigilator.roll-call');
    Route::patch('/invigilator/participations/{participation}', [InvigilatorExamDayController::class, 'updateParticipation'])
        ->middleware('permission:examinations.invigilate')
        ->name('invigilator.participations.update');
    Route::post('/invigilator/assignments/{assignment}/quick-incident', [InvigilatorExamDayController::class, 'storeQuickIncident'])
        ->middleware('permission:examinations.invigilate')
        ->name('invigilator.quick-incident');
    Route::post('/invigilator/assignments/{assignment}/end-report', [InvigilatorExamDayController::class, 'submitEndReport'])
        ->middleware('permission:examinations.invigilate')
        ->name('invigilator.end-report');

    // Exam Incidents & Manual Student Affairs Escalation
    Route::post('/incidents', [ExamIncidentController::class, 'store'])
        ->middleware('permission:examinations.incidents.manage')
        ->name('incidents.store');
    Route::patch('/incidents/{incident}/resolve', [ExamIncidentController::class, 'resolve'])
        ->middleware('permission:examinations.incidents.manage')
        ->name('incidents.resolve');
    Route::post('/incidents/{incident}/escalate', [ExamIncidentController::class, 'escalateToStudentAffairs'])
        ->middleware('permission:examinations.incidents.manage')
        ->name('incidents.escalate');
    Route::get('/incidents/{incident}/evidence', [ExamIncidentController::class, 'downloadEvidence'])
        ->middleware('permission:examinations.incidents.manage')
        ->name('incidents.evidence');

    // Reports (View + XLSX + PDF)
    Route::get('/reports', [ExamReportController::class, 'index'])
        ->middleware('permission:examinations.reports.view')
        ->name('reports.index');
    Route::get('/reports/export/xlsx', [ExamReportController::class, 'exportXlsx'])
        ->middleware('permission:examinations.reports.export')
        ->name('reports.export.xlsx');
    Route::get('/reports/export/pdf', [ExamReportController::class, 'exportPdf'])
        ->middleware('permission:examinations.reports.export')
        ->name('reports.export.pdf');

    // Printable PDFs (Approved Paper, Committee Seat List, Seat Slips)
    Route::get('/exams/{exam}/print/paper', [ExamPrintController::class, 'examPaperPdf'])
        ->middleware('permission:examinations.view')
        ->name('print.paper');
    Route::get('/exams/{exam}/print/seat-list', [ExamPrintController::class, 'committeeSeatListPdf'])
        ->middleware('permission:examinations.committees.manage')
        ->name('print.seat-list');
    Route::get('/exams/{exam}/print/seat-slips', [ExamPrintController::class, 'seatSlipsPdf'])
        ->middleware('permission:examinations.committees.manage')
        ->name('print.seat-slips');

    // Stage 13B: Student Online Examination Engine
    Route::middleware([EnsureStudentPlatformNotSuspended::class])->group(static function (): void {
        Route::get('/online', [OnlineExamController::class, 'index'])
            ->middleware('permission:examinations.online.take')
            ->name('online.index');
        Route::get('/online/ping', [OnlineExamController::class, 'ping'])
            ->middleware('permission:examinations.online.take')
            ->name('online.ping');
        Route::get('/online/attempts/{attempt}', [OnlineExamController::class, 'take'])
            ->middleware('permission:examinations.online.take')
            ->name('online.take');
        Route::post('/online/attempts/{attempt}/autosave', [OnlineExamController::class, 'autosave'])
            ->middleware('permission:examinations.online.take')
            ->name('online.autosave');
        Route::post('/online/attempts/{attempt}/event', [OnlineExamController::class, 'event'])
            ->middleware('permission:examinations.online.take')
            ->name('online.event');
        Route::post('/online/attempts/{attempt}/events', [OnlineExamController::class, 'event'])
            ->middleware('permission:examinations.online.take')
            ->name('online.events');
        Route::post('/online/attempts/{attempt}/sync-offline', [OnlineExamController::class, 'syncOffline'])
            ->middleware('permission:examinations.online.take')
            ->name('online.sync-offline');
        Route::post('/online/attempts/{attempt}/submit', [OnlineExamController::class, 'submit'])
            ->middleware('permission:examinations.online.take')
            ->name('online.submit');
        Route::get('/online/{exam}/readiness', [OnlineExamController::class, 'readiness'])
            ->middleware('permission:examinations.online.take')
            ->name('online.readiness');
        Route::post('/online/{exam}/start', [OnlineExamController::class, 'start'])
            ->middleware('permission:examinations.online.take')
            ->name('online.start');
    });

    // Stage 13B: Online Exam Live Monitor & Audited Controls
    Route::get('/exams/{exam}/live-monitor', [OnlineExamMonitorController::class, 'show'])
        ->middleware('permission:examinations.online.monitor')
        ->name('live-monitor.show');
    Route::get('/exams/{exam}/live-monitor/poll', [OnlineExamMonitorController::class, 'poll'])
        ->middleware('permission:examinations.online.monitor')
        ->name('live-monitor.poll');
    Route::post('/attempts/{attempt}/extend', [OnlineExamMonitorController::class, 'extend'])
        ->middleware('permission:examinations.online.monitor')
        ->name('attempts.extend');
    Route::post('/attempts/{attempt}/invalidate', [OnlineExamMonitorController::class, 'invalidate'])
        ->middleware('permission:examinations.online.monitor')
        ->name('attempts.invalidate');
    Route::post('/attempts/{attempt}/reopen', [OnlineExamMonitorController::class, 'reopen'])
        ->middleware('permission:examinations.online.monitor')
        ->name('attempts.reopen');

    // Stage 13B: Student Exam Accommodations
    Route::get('/accommodations', [OnlineExamMonitorController::class, 'indexAccommodations'])
        ->middleware('permission:examinations.accommodations.manage')
        ->name('accommodations.index');
    Route::post('/accommodations', [OnlineExamMonitorController::class, 'storeAccommodation'])
        ->middleware('permission:examinations.accommodations.manage')
        ->name('accommodations.store');
    Route::delete('/accommodations/{accommodation}', [OnlineExamMonitorController::class, 'destroyAccommodation'])
        ->middleware('permission:examinations.accommodations.manage')
        ->name('accommodations.destroy');
});
