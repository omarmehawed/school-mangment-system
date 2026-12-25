<?php

declare(strict_types=1);

namespace App\Modules\Results\Jobs;

use App\Models\BatchPdfJob;
use App\Modules\Results\Models\ReportCardTemplate;
use App\Modules\Results\Services\ReportCardPdfService;
use App\Modules\Students\Enums\EnrollmentStatus;
use App\Modules\Students\Models\StudentEnrollment;
use App\Support\Pdf\ChromiumPdfService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

final class GenerateBatchReportCardsPdfJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public function __construct(
        public readonly int $batchPdfJobId,
        public readonly int $schoolClassId,
        public readonly int $academicYearId,
        public readonly ?int $academicTermId,
        public readonly int $templateId,
        public readonly int $issuerId,
    ) {}

    public function handle(
        ReportCardPdfService $reportCardPdfService,
        ChromiumPdfService $pdfService,
    ): void {
        $batchJob = BatchPdfJob::query()->find($this->batchPdfJobId);
        if ($batchJob === null) {
            return;
        }

        $batchJob->status = 'processing';
        $batchJob->started_at = Carbon::now();
        $batchJob->save();

        try {
            $template = ReportCardTemplate::query()->findOrFail($this->templateId);
            $enrollments = StudentEnrollment::query()
                ->where('school_class_id', $this->schoolClassId)
                ->where('academic_year_id', $this->academicYearId)
                ->where('enrollment_status', EnrollmentStatus::Active->value)
                ->get();

            $documents = [];
            foreach ($enrollments as $enrollment) {
                $documents[] = $reportCardPdfService->issueDocument(
                    studentId: $enrollment->student_id,
                    academicYearId: $this->academicYearId,
                    academicTermId: $this->academicTermId,
                    template: $template,
                    issuerId: $this->issuerId,
                );
            }

            $pdfBytes = $pdfService->renderViewToPdf('pdf.results.batch-report-cards', [
                'documents' => $documents,
                'template' => $template,
                'title' => $batchJob->title,
            ]);

            $filename = "class-{$this->schoolClassId}-report-cards-{$batchJob->id}.pdf";
            $diskPath = "batch-pdfs/report-cards/{$filename}";
            Storage::disk($batchJob->disk)->put($diskPath, $pdfBytes);

            $batchJob->status = 'completed';
            $batchJob->disk_path = $diskPath;
            $batchJob->filename = $filename;
            $batchJob->completed_at = Carbon::now();
            $batchJob->save();
        } catch (\Throwable $e) {
            $batchJob->status = 'failed';
            $batchJob->error_message = $e->getMessage();
            $batchJob->completed_at = Carbon::now();
            $batchJob->save();

            throw $e;
        }
    }
}
