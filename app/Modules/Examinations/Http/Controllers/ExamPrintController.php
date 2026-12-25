<?php

declare(strict_types=1);

namespace App\Modules\Examinations\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Examinations\Models\Exam;
use App\Modules\Examinations\Models\ExamCommittee;
use App\Modules\Examinations\Models\ExamPaperVersion;
use App\Modules\Examinations\Models\ExamSeatAllocation;
use App\Modules\Examinations\Services\ExamScopeService;
use App\Support\Pdf\ChromiumPdfService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

final class ExamPrintController extends Controller
{
    public function __construct(
        private readonly ExamScopeService $scopeService,
        private readonly ChromiumPdfService $pdfService,
    ) {}

    public function examPaperPdf(Request $request, Exam $exam): Response
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($this->scopeService->canAccessExam($user, $exam), 403);

        $version = ExamPaperVersion::query()
            ->where('exam_id', $exam->id)
            ->where('status', 'approved')
            ->orderByDesc('version_number')
            ->first();

        abort_if($version === null || ! is_array($version->frozen_snapshot), 422, 'No approved exam paper snapshot available to print.');

        $exam->load(['subject', 'gradeLevel']);

        return $this->pdfService->downloadView(
            'pdf.examinations.exam-paper',
            [
                'title' => $exam->title,
                'exam' => $exam,
                'version' => $version,
                'snapshot' => $version->frozen_snapshot,
            ],
            "exam-paper-{$exam->code}-v{$version->version_number}.pdf",
            inline: true,
        );
    }

    public function committeeSeatListPdf(Request $request, Exam $exam): Response
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($this->scopeService->canAccessExam($user, $exam), 403);

        $committeeId = $request->integer('committee_id') ?: null;
        $committee = $committeeId !== null ? ExamCommittee::query()->find($committeeId) : null;

        $allocations = ExamSeatAllocation::query()
            ->with(['student', 'committee', 'classroom'])
            ->where('exam_id', $exam->id)
            ->when($committeeId !== null, static fn ($q) => $q->where('exam_committee_id', $committeeId))
            ->orderBy('exam_committee_id')
            ->orderBy('classroom_id')
            ->orderBy('seat_number')
            ->get();

        return $this->pdfService->downloadView(
            'pdf.examinations.committee-seat-list',
            [
                'title' => "Seat List — {$exam->title}",
                'exam' => $exam,
                'committee' => $committee,
                'allocations' => $allocations,
            ],
            "exam-seat-list-{$exam->code}.pdf",
            inline: true,
        );
    }

    public function seatSlipsPdf(Request $request, Exam $exam): Response
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($this->scopeService->canAccessExam($user, $exam), 403);

        $committeeId = $request->integer('committee_id') ?: null;

        $allocations = ExamSeatAllocation::query()
            ->with(['student', 'committee', 'classroom'])
            ->where('exam_id', $exam->id)
            ->when($committeeId !== null, static fn ($q) => $q->where('exam_committee_id', $committeeId))
            ->orderBy('seat_number')
            ->get();

        return $this->pdfService->downloadView(
            'pdf.examinations.seat-slips',
            [
                'title' => "Seat Slips — {$exam->title}",
                'exam' => $exam,
                'allocations' => $allocations,
            ],
            "exam-seat-slips-{$exam->code}.pdf",
            inline: true,
        );
    }
}
