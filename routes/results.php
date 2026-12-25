<?php

declare(strict_types=1);

use App\Modules\Results\Http\Controllers\DocumentVerificationController;
use App\Modules\Results\Http\Controllers\PromotionWizardController;
use App\Modules\Results\Http\Controllers\ReportCardDesignerController;
use App\Modules\Results\Http\Controllers\ResultActionsController;
use App\Modules\Results\Http\Controllers\ResultsHubController;
use Illuminate\Support\Facades\Route;

// Public document verification endpoint (zero PII leak)
Route::get('/verify/document/{token}', [DocumentVerificationController::class, 'verify'])
    ->name('results.documents.verify');

Route::middleware(['auth'])->prefix('results')->name('results.')->group(static function (): void {
    // Unified Results Hub
    Route::get('/', [ResultsHubController::class, 'index'])
        ->middleware('permission:results.view')
        ->name('index');

    // Score Ingestion & Approval
    Route::post('/scores/sync', [ResultActionsController::class, 'syncScores'])
        ->middleware('permission:results.scores.enter')
        ->name('scores.sync');
    Route::post('/scores/manual', [ResultActionsController::class, 'storeManualScore'])
        ->middleware('permission:results.scores.enter')
        ->name('scores.manual');
    Route::post('/scores/approve', [ResultActionsController::class, 'approveScores'])
        ->middleware('permission:results.scores.approve')
        ->name('scores.approve');

    // Result Calculation (preview & commit)
    Route::post('/calculate', [ResultActionsController::class, 'calculate'])
        ->middleware('permission:results.calculate')
        ->name('calculate');

    // Moderation, Approval, Publication & Audited Withdrawal
    Route::post('/{type}/{id}/moderate', [ResultActionsController::class, 'moderate'])
        ->whereIn('type', ['subject', 'term', 'annual'])
        ->middleware('permission:results.moderate')
        ->name('moderate');
    Route::post('/{type}/{id}/approve', [ResultActionsController::class, 'approveResult'])
        ->whereIn('type', ['subject', 'term', 'annual'])
        ->middleware('permission:results.moderate')
        ->name('approve');
    Route::post('/{type}/{id}/publish', [ResultActionsController::class, 'publishResult'])
        ->whereIn('type', ['subject', 'term', 'annual'])
        ->middleware('permission:results.publish')
        ->name('publish');
    Route::post('/{type}/{id}/withdraw', [ResultActionsController::class, 'withdrawResult'])
        ->whereIn('type', ['subject', 'term', 'annual'])
        ->middleware('permission:results.publish')
        ->name('withdraw');

    // Report Card Template Designer
    Route::get('/templates/{template}/designer', [ReportCardDesignerController::class, 'show'])
        ->middleware('permission:report_cards.manage')
        ->name('templates.designer');
    Route::post('/templates/{template}/save', [ReportCardDesignerController::class, 'save'])
        ->middleware('permission:report_cards.manage')
        ->name('templates.save');
    Route::get('/templates/{template}/preview', [ReportCardDesignerController::class, 'preview'])
        ->middleware('permission:report_cards.manage')
        ->name('templates.preview');

    // Issued Academic Documents & Batch PDF
    Route::post('/documents/issue', [ResultActionsController::class, 'issueDocument'])
        ->middleware('permission:report_cards.issue')
        ->name('documents.issue');
    Route::get('/documents/{document}/download', [ResultActionsController::class, 'downloadDocument'])
        ->middleware('permission:results.view')
        ->name('documents.download');
    Route::post('/documents/{document}/revoke', [ResultActionsController::class, 'revokeDocument'])
        ->middleware('permission:report_cards.issue')
        ->name('documents.revoke');
    Route::post('/documents/{document}/reissue', [ResultActionsController::class, 'reissueDocument'])
        ->middleware('permission:report_cards.issue')
        ->name('documents.reissue');
    Route::post('/documents/batch-pdf', [ResultActionsController::class, 'queueBatchPdf'])
        ->middleware('permission:report_cards.issue')
        ->name('documents.batch-pdf');

    // Fee-Free Grade Appeals
    Route::post('/appeals', [ResultActionsController::class, 'submitAppeal'])
        ->middleware('permission:appeals.submit')
        ->name('appeals.submit');
    Route::post('/appeals/{appeal}/assign', [ResultActionsController::class, 'assignAppeal'])
        ->middleware('permission:appeals.review')
        ->name('appeals.assign');
    Route::post('/appeals/{appeal}/decide', [ResultActionsController::class, 'decideAppeal'])
        ->middleware('permission:appeals.review')
        ->name('appeals.decide');

    // Promotion Wizard
    Route::get('/promotion-wizard', [PromotionWizardController::class, 'index'])
        ->middleware('permission:promotion.manage')
        ->name('promotion.wizard');
    Route::post('/promotion-wizard/checklist', [PromotionWizardController::class, 'checklist'])
        ->middleware('permission:promotion.manage')
        ->name('promotion.checklist');
    Route::post('/promotion-wizard/{promotionRun}/simulate', [PromotionWizardController::class, 'simulate'])
        ->middleware('permission:promotion.manage')
        ->name('promotion.simulate');
    Route::post('/promotion-wizard/items/{item}/override', [PromotionWizardController::class, 'override'])
        ->middleware('permission:promotion.override')
        ->name('promotion.override');
    Route::post('/promotion-wizard/{promotionRun}/approve', [PromotionWizardController::class, 'approve'])
        ->middleware('permission:promotion.manage')
        ->name('promotion.approve');
    Route::post('/promotion-wizard/{promotionRun}/execute', [PromotionWizardController::class, 'execute'])
        ->middleware('permission:promotion.execute')
        ->name('promotion.execute');

    // Student Academic History & Export
    Route::get('/students/{student}/academic-history', [ResultActionsController::class, 'studentAcademicHistory'])
        ->middleware('permission:results.view')
        ->name('students.academic-history');
    Route::get('/reports/export', [ResultActionsController::class, 'exportCsv'])
        ->middleware('permission:results.export')
        ->name('reports.export');
});
