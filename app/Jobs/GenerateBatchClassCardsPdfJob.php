<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\BatchPdfJob;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\Students\Enums\EnrollmentStatus;
use App\Modules\Students\Models\StudentEnrollment;
use App\Support\Pdf\ChromiumPdfService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Queued batch PDF generator for Student Class Cards per class.
 * Enforces limited concurrency (WithoutOverlapping), bounded timeout, and private-disk storage
 * with per-file temporary cleanup handled by ChromiumPdfService.
 */
final class GenerateBatchClassCardsPdfJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 2;

    public int $timeout = 120;

    public function __construct(
        public readonly int $batchPdfJobId,
    ) {}

    /**
     * Limit concurrent Chromium batch renders so workers do not exhaust memory/CPU.
     *
     * @return list<object>
     */
    public function middleware(): array
    {
        return [
            (new WithoutOverlapping('batch-pdf-render'))->releaseAfter(10)->expireAfter(180),
        ];
    }

    public function handle(ChromiumPdfService $pdfService): void
    {
        $record = BatchPdfJob::query()->find($this->batchPdfJobId);
        if ($record === null) {
            return;
        }

        $record->update([
            'status' => 'processing',
            'started_at' => now(),
            'error_message' => null,
        ]);

        $previousLocale = app()->getLocale();

        try {
            app()->setLocale($record->locale);

            $schoolClass = SchoolClass::query()->findOrFail((int) $record->target_id);
            $enrollments = StudentEnrollment::query()
                ->where('school_class_id', $schoolClass->id)
                ->where('enrollment_status', EnrollmentStatus::Active->value)
                ->with(['student', 'gradeLevel', 'schoolClass', 'academicYear'])
                ->orderBy('enrollment_number')
                ->get();

            $title = ($record->locale === 'ar' ? 'بطاقات الفصل: ' : 'Class Cards: ')
                .($record->locale === 'ar' ? $schoolClass->name_ar : $schoolClass->name_en);

            $binary = $pdfService->renderViewToPdf('pdf.student-class-cards', [
                'title' => $title,
                'enrollments' => $enrollments,
            ]);

            $storagePath = 'private/pdf-batches/'.Str::uuid().'.pdf';
            Storage::disk('local')->put($storagePath, $binary);

            $record->update([
                'status' => 'completed',
                'disk' => 'local',
                'disk_path' => $storagePath,
                'filename' => "class-cards-{$schoolClass->code}.pdf",
                'completed_at' => now(),
            ]);
        } catch (Throwable $e) {
            $record->update([
                'status' => 'failed',
                'error_message' => mb_substr($e->getMessage(), 0, 1000),
                'completed_at' => now(),
            ]);

            throw $e;
        } finally {
            app()->setLocale($previousLocale);
        }
    }
}
