<?php

declare(strict_types=1);

namespace App\Modules\Results\Services;

use App\Models\BatchPdfJob;
use App\Modules\Results\Enums\AcademicDocumentType;
use App\Modules\Results\Enums\IssuedDocumentStatus;
use App\Modules\Results\Jobs\GenerateBatchReportCardsPdfJob;
use App\Modules\Results\Models\AnnualResult;
use App\Modules\Results\Models\IssuedAcademicDocument;
use App\Modules\Results\Models\ReportCardTemplate;
use App\Modules\Results\Models\SubjectResult;
use App\Modules\Results\Models\TermResult;
use App\Modules\SchoolSetup\Models\AcademicTerm;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\Students\Models\Student;
use App\Support\Pdf\ChromiumPdfService;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Manages report card templates, immutable issued academic documents with 64-char
 * verification tokens (zero PII in URL), single PDF downloads, queued batch PDFs,
 * and audited revoke & reissue workflows.
 */
final class ReportCardPdfService
{
    public function __construct(
        private readonly ChromiumPdfService $pdfService,
        private readonly ResultNotificationService $notificationService,
    ) {}

    /**
     * Saves layout_config updates on a ReportCardTemplate and increments its version.
     *
     * @param  array<string, mixed>  $layoutConfig
     */
    public function updateTemplateLayout(
        ReportCardTemplate $template,
        array $layoutConfig,
        ?string $nameEn = null,
        ?string $nameAr = null,
    ): ReportCardTemplate {
        if ($nameEn !== null) {
            $template->name_en = $nameEn;
        }
        if ($nameAr !== null) {
            $template->name_ar = $nameAr;
        }

        $template->layout_config = $layoutConfig;
        $template->version = $template->version + 1;
        $template->save();

        return $template;
    }

    /**
     * Issues an immutable academic document with a 64-char random verification_token.
     */
    public function issueDocument(
        int $studentId,
        int $academicYearId,
        ?int $academicTermId,
        ReportCardTemplate $template,
        int $issuerId,
        ?int $reissuedFromId = null,
    ): IssuedAcademicDocument {
        $student = Student::query()->findOrFail($studentId);
        $year = AcademicYear::query()->findOrFail($academicYearId);
        $term = $academicTermId !== null ? AcademicTerm::query()->find($academicTermId) : null;

        $subjectResults = SubjectResult::query()
            ->with('subject')
            ->where('student_id', $studentId)
            ->where('academic_year_id', $academicYearId)
            ->when($academicTermId !== null, static fn ($q) => $q->where('academic_term_id', $academicTermId))
            ->where('is_current', true)
            ->get();

        $termResult = $academicTermId !== null
            ? TermResult::query()
                ->where('student_id', $studentId)
                ->where('academic_year_id', $academicYearId)
                ->where('academic_term_id', $academicTermId)
                ->where('is_current', true)
                ->first()
            : null;

        $annualResult = AnnualResult::query()
            ->where('student_id', $studentId)
            ->where('academic_year_id', $academicYearId)
            ->where('is_current', true)
            ->first();

        $snapshot = [
            'student_code' => $student->student_number ?? '',
            'student_name_en' => trim(($student->first_name_en ?? '').' '.($student->last_name_en ?? '')),
            'student_name_ar' => trim(($student->first_name_ar ?? '').' '.($student->last_name_ar ?? '')),
            'academic_year' => $year->name_en,
            'academic_year_ar' => $year->name_ar,
            'academic_term' => $term?->name_en,
            'academic_term_ar' => $term?->name_ar,
            'subjects' => $subjectResults->map(static fn (SubjectResult $r): array => [
                'subject_name_en' => $r->subject->name_en,
                'subject_name_ar' => $r->subject->name_ar,
                'final_score' => (float) $r->final_score,
                'max_score' => (float) $r->max_score,
                'percentage' => (float) $r->percentage,
                'grade_label' => $r->grade_label,
                'passed' => $r->passed,
            ])->values()->all(),
            'term_summary' => $termResult !== null ? [
                'total_score' => (float) $termResult->total_score,
                'max_score' => (float) $termResult->max_score,
                'percentage' => (float) $termResult->percentage,
                'grade_label' => $termResult->grade_label,
                'class_rank' => $termResult->class_rank,
                'passed' => $termResult->passed,
                'academic_decision' => $termResult->academic_decision,
            ] : null,
            'annual_summary' => $annualResult !== null ? [
                'total_score' => (float) $annualResult->total_score,
                'max_score' => (float) $annualResult->max_score,
                'percentage' => (float) $annualResult->percentage,
                'grade_label' => $annualResult->grade_label,
                'class_rank' => $annualResult->class_rank,
                'passed' => $annualResult->passed,
                'academic_decision' => $annualResult->academic_decision,
            ] : null,
        ];

        $docNumber = 'DOC-'.now()->format('Ymd').'-'.Str::upper(Str::random(6));
        $verificationToken = bin2hex(random_bytes(32)); // 64 hex chars, zero PII

        $document = IssuedAcademicDocument::query()->create([
            'document_number' => $docNumber,
            'student_id' => $studentId,
            'academic_year_id' => $academicYearId,
            'academic_term_id' => $academicTermId,
            'template_id' => $template->id,
            'template_version' => $template->version,
            'document_type' => $template->document_type->value,
            'verification_token' => $verificationToken,
            'data_snapshot' => $snapshot,
            'status' => IssuedDocumentStatus::Issued->value,
            'reissued_from_id' => $reissuedFromId,
            'issued_by' => $issuerId,
            'issued_at' => now(),
        ]);

        $this->notificationService->notifyAcademicDocumentReady($document);

        return $document;
    }

    /**
     * Renders and returns a single PDF response for an issued document.
     */
    public function downloadDocumentPdf(IssuedAcademicDocument $document, bool $inline = true): Response
    {
        $document->loadMissing(['template']);
        $view = $this->resolveBladeView($document->document_type);
        $verifyUrl = route('results.documents.verify', ['token' => $document->verification_token]);

        return $this->pdfService->downloadView(
            $view,
            [
                'document' => $document,
                'snapshot' => $document->data_snapshot,
                'layoutConfig' => $document->template->layout_config,
                'verifyUrl' => $verifyUrl,
                'title' => $document->template->name_en,
            ],
            $document->document_number.'.pdf',
            $inline,
        );
    }

    /**
     * Revokes an issued document with a mandatory reason.
     */
    public function revokeDocument(IssuedAcademicDocument $document, int $actorId, string $reason): IssuedAcademicDocument
    {
        if (trim($reason) === '') {
            throw ValidationException::withMessages([
                'revoked_reason' => 'A mandatory reason is required to revoke an issued document.',
            ]);
        }

        $document->status = IssuedDocumentStatus::Revoked;
        $document->revoked_reason = $reason;
        $document->revoked_by = $actorId;
        $document->revoked_at = Carbon::now();
        $document->save();

        return $document;
    }

    /**
     * Revokes an existing document and reissues a fresh one linked via `reissued_from_id`.
     */
    public function reissueDocument(
        IssuedAcademicDocument $original,
        int $actorId,
        string $reason,
    ): IssuedAcademicDocument {
        return DB::transaction(function () use ($original, $actorId, $reason): IssuedAcademicDocument {
            if ($original->status !== IssuedDocumentStatus::Revoked) {
                $this->revokeDocument($original, $actorId, $reason);
            }

            $template = ReportCardTemplate::query()->findOrFail($original->template_id);

            return $this->issueDocument(
                studentId: $original->student_id,
                academicYearId: $original->academic_year_id,
                academicTermId: $original->academic_term_id,
                template: $template,
                issuerId: $actorId,
                reissuedFromId: $original->id,
            );
        });
    }

    /**
     * Queues a batch PDF generation job for all active students in a class using `batch_pdf_jobs`.
     */
    public function queueBatchClassReportCards(
        int $schoolClassId,
        int $academicYearId,
        ?int $academicTermId,
        int $templateId,
        int $userId,
    ): BatchPdfJob {
        $job = BatchPdfJob::query()->create([
            'user_id' => $userId,
            'job_type' => 'report_cards',
            'status' => 'queued',
            'title' => "Class #{$schoolClassId} Report Cards",
            'target_id' => $schoolClassId,
            'locale' => app()->getLocale(),
            'disk' => 'local',
        ]);

        GenerateBatchReportCardsPdfJob::dispatch(
            $job->id,
            $schoolClassId,
            $academicYearId,
            $academicTermId,
            $templateId,
            $userId,
        );

        return $job;
    }

    /**
     * @return view-string
     */
    public function resolveBladeView(AcademicDocumentType $type): string
    {
        return match ($type) {
            AcademicDocumentType::TermReportCard, AcademicDocumentType::AnnualReportCard => 'pdf.results.report-card',
            AcademicDocumentType::Transcript, AcademicDocumentType::StatementOfResults => 'pdf.results.transcript',
            AcademicDocumentType::PromotionCertificate, AcademicDocumentType::GraduationCertificate => 'pdf.results.certificate',
        };
    }
}
