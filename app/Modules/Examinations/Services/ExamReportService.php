<?php

declare(strict_types=1);

namespace App\Modules\Examinations\Services;

use App\Modules\Examinations\Enums\ExamParticipationStatus;
use App\Modules\Examinations\Enums\ExamScoreStatus;
use App\Modules\Examinations\Models\Exam;
use App\Modules\Examinations\Models\ExamIncident;
use App\Modules\Examinations\Models\ExamScore;
use App\Modules\Examinations\Models\ExamSeatAllocation;
use App\Support\Exports\XlsxExporter;
use App\Support\Pdf\ChromiumPdfService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Response;
use Illuminate\Pagination\LengthAwarePaginator;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Generates the 6 Stage 13A examination reports with 15-row server pagination,
 * full filter support, XLSX export, and Chromium PDF export.
 */
final class ExamReportService
{
    public const array VALID_REPORT_TYPES = [
        'exam_schedule',
        'seat_committee_lists',
        'participation_completion',
        'pending_grading',
        'preliminary_scores',
        'incidents',
    ];

    public function __construct(
        private readonly ChromiumPdfService $pdfService,
    ) {}

    /**
     * @param  array<string, mixed>  $filters
     * @param  list<int>|null  $allowedExamIds
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    public function paginateReport(
        string $reportType,
        array $filters = [],
        ?array $allowedExamIds = null,
        int $perPage = 15,
    ): LengthAwarePaginator {
        $type = $this->normalizeType($reportType);

        return match ($type) {
            'seat_committee_lists' => $this->paginateSeatCommittees($filters, $allowedExamIds, $perPage),
            'participation_completion' => $this->paginateParticipationCompletion($filters, $allowedExamIds, $perPage),
            'pending_grading' => $this->paginatePendingGrading($filters, $allowedExamIds, $perPage),
            'preliminary_scores' => $this->paginatePreliminaryScores($filters, $allowedExamIds, $perPage),
            'incidents' => $this->paginateIncidents($filters, $allowedExamIds, $perPage),
            default => $this->paginateExamSchedule($filters, $allowedExamIds, $perPage),
        };
    }

    /**
     * @param  array<string, mixed>  $filters
     * @param  list<int>|null  $allowedExamIds
     */
    public function exportXlsx(string $reportType, array $filters = [], ?array $allowedExamIds = null): BinaryFileResponse
    {
        $type = $this->normalizeType($reportType);
        ['headers' => $headers, 'rows' => $rows, 'title' => $title] = $this->exportDataset($type, $filters, $allowedExamIds);

        return XlsxExporter::download("examinations-{$type}.xlsx", $title, $headers, $rows);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @param  list<int>|null  $allowedExamIds
     */
    public function exportPdf(string $reportType, array $filters = [], ?array $allowedExamIds = null): Response
    {
        $type = $this->normalizeType($reportType);
        ['headers' => $headers, 'rows' => $rows, 'title' => $title] = $this->exportDataset($type, $filters, $allowedExamIds);

        return $this->pdfService->downloadView(
            'pdf.examinations.report',
            [
                'title' => $title,
                'headers' => $headers,
                'rows' => $rows,
                'reportType' => $type,
            ],
            "examinations-{$type}.pdf",
            inline: false,
        );
    }

    private function normalizeType(string $reportType): string
    {
        return in_array($reportType, self::VALID_REPORT_TYPES, true) ? $reportType : 'exam_schedule';
    }

    /**
     * @param  Builder<Exam>  $query
     * @param  array<string, mixed>  $filters
     * @param  list<int>|null  $allowedExamIds
     */
    private function applyExamFilters(Builder $query, array $filters, ?array $allowedExamIds): void
    {
        $query->when($allowedExamIds !== null, static fn ($q) => $q->whereIn('exams.id', $allowedExamIds))
            ->when(! empty($filters['branch_id']), static fn ($q) => $q->where('exams.branch_id', (int) $filters['branch_id']))
            ->when(! empty($filters['academic_year_id']), static fn ($q) => $q->where('exams.academic_year_id', (int) $filters['academic_year_id']))
            ->when(! empty($filters['academic_term_id']), static fn ($q) => $q->where('exams.academic_term_id', (int) $filters['academic_term_id']))
            ->when(! empty($filters['exam_period_id']), static fn ($q) => $q->where('exams.exam_period_id', (int) $filters['exam_period_id']))
            ->when(! empty($filters['grade_level_id']), static fn ($q) => $q->where('exams.grade_level_id', (int) $filters['grade_level_id']))
            ->when(! empty($filters['subject_id']), static fn ($q) => $q->where('exams.subject_id', (int) $filters['subject_id']))
            ->when(! empty($filters['exam_id']), static fn ($q) => $q->where('exams.id', (int) $filters['exam_id']))
            ->when(! empty($filters['school_class_id']), static fn ($q) => $q->whereHas('targetClasses', static fn ($cq) => $cq->where('school_classes.id', (int) $filters['school_class_id'])))
            ->when(! empty($filters['search']), static function ($q) use ($filters): void {
                $term = trim((string) $filters['search']);
                $q->where(static function ($sub) use ($term): void {
                    $sub->where('exams.title', 'like', "%{$term}%")
                        ->orWhere('exams.code', 'like', "%{$term}%");
                });
            });
    }

    /**
     * @param  array<string, mixed>  $filters
     * @param  list<int>|null  $allowedExamIds
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    private function paginateExamSchedule(array $filters, ?array $allowedExamIds, int $perPage): LengthAwarePaginator
    {
        $query = Exam::query()->with(['examType', 'examPeriod', 'branch', 'subject', 'gradeLevel', 'targetClasses']);
        $this->applyExamFilters($query, $filters, $allowedExamIds);

        /** @var LengthAwarePaginator<int, array<string, mixed>> $paginator */
        $paginator = $query->orderBy('window_start_at')
            ->orderByDesc('id')
            ->paginate($perPage, ['*'], 'report_page')
            ->withQueryString()
            ->through(static fn (Exam $e): array => [
                'id' => $e->id,
                'code' => $e->code,
                'title' => $e->title,
                'exam_type' => $e->examType->name_en ?? '',
                'period' => $e->examPeriod->name_en ?? '',
                'branch' => $e->branch->name_en ?? '',
                'grade' => $e->gradeLevel->name_en ?? '',
                'subject' => $e->subject->name_en ?? '',
                'classes' => $e->targetClasses->pluck('name_en')->implode(', '),
                'window_start_at' => $e->window_start_at?->format('Y-m-d H:i') ?? '',
                'duration_minutes' => $e->duration_minutes,
                'delivery_mode' => $e->delivery_mode->value,
                'status' => $e->status->value,
            ]);

        return $paginator;
    }

    /**
     * @param  array<string, mixed>  $filters
     * @param  list<int>|null  $allowedExamIds
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    private function paginateSeatCommittees(array $filters, ?array $allowedExamIds, int $perPage): LengthAwarePaginator
    {
        $examIds = $this->filteredExamIds($filters, $allowedExamIds);

        /** @var LengthAwarePaginator<int, array<string, mixed>> $paginator */
        $paginator = ExamSeatAllocation::query()
            ->with(['exam', 'committee', 'classroom', 'student'])
            ->whereIn('exam_id', $examIds)
            ->orderBy('exam_id')
            ->orderBy('exam_committee_id')
            ->orderBy('seat_number')
            ->paginate($perPage, ['*'], 'report_page')
            ->withQueryString()
            ->through(static fn (ExamSeatAllocation $a): array => [
                'id' => $a->id,
                'exam_code' => $a->exam->code ?? '',
                'exam_title' => $a->exam->title ?? '',
                'committee' => $a->committee->name_en ?? '',
                'classroom' => $a->classroom->name ?? '',
                'seat_number' => $a->seat_number,
                'student_number' => (string) ($a->student->student_number ?? ''),
                'student_name' => trim((string) ($a->student->first_name_en ?? '').' '.(string) ($a->student->last_name_en ?? '')),
            ]);

        return $paginator;
    }

    /**
     * @param  array<string, mixed>  $filters
     * @param  list<int>|null  $allowedExamIds
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    private function paginateParticipationCompletion(array $filters, ?array $allowedExamIds, int $perPage): LengthAwarePaginator
    {
        $query = Exam::query()
            ->with(['subject', 'gradeLevel'])
            ->withCount([
                'participations as expected_total',
                'participations as present_count' => static fn ($q) => $q->where('status', ExamParticipationStatus::Present->value),
                'participations as absent_count' => static fn ($q) => $q->where('status', ExamParticipationStatus::Absent->value),
                'participations as absent_excused_count' => static fn ($q) => $q->where('status', ExamParticipationStatus::AbsentExcused->value),
                'participations as withdrawn_count' => static fn ($q) => $q->where('status', ExamParticipationStatus::Withdrawn->value),
            ]);
        $this->applyExamFilters($query, $filters, $allowedExamIds);

        /** @var LengthAwarePaginator<int, array<string, mixed>> $paginator */
        $paginator = $query->orderByDesc('id')
            ->paginate($perPage, ['*'], 'report_page')
            ->withQueryString()
            ->through(static function (Exam $e): array {
                $total = (int) ($e->getAttribute('expected_total') ?? 0);
                $present = (int) ($e->getAttribute('present_count') ?? 0);
                $rate = $total > 0 ? round(($present / $total) * 100, 1) : 0.0;

                return [
                    'id' => $e->id,
                    'exam_code' => $e->code,
                    'exam_title' => $e->title,
                    'subject' => $e->subject->name_en ?? '',
                    'grade' => $e->gradeLevel->name_en ?? '',
                    'expected_total' => $total,
                    'present_count' => $present,
                    'absent_count' => (int) ($e->getAttribute('absent_count') ?? 0),
                    'absent_excused_count' => (int) ($e->getAttribute('absent_excused_count') ?? 0),
                    'withdrawn_count' => (int) ($e->getAttribute('withdrawn_count') ?? 0),
                    'completion_rate' => $rate,
                ];
            });

        return $paginator;
    }

    /**
     * @param  array<string, mixed>  $filters
     * @param  list<int>|null  $allowedExamIds
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    private function paginatePendingGrading(array $filters, ?array $allowedExamIds, int $perPage): LengthAwarePaginator
    {
        $query = Exam::query()
            ->with(['subject', 'gradeLevel'])
            ->withCount([
                'participations as present_count' => static fn ($q) => $q->where('status', ExamParticipationStatus::Present->value),
                'participations as expected_count',
                'scores as graded_count' => static fn ($q) => $q->whereIn('status', [
                    ExamScoreStatus::Graded->value,
                    ExamScoreStatus::Moderated->value,
                    ExamScoreStatus::Approved->value,
                ]),
                'scores as approved_count' => static fn ($q) => $q->where('status', ExamScoreStatus::Approved->value),
            ]);
        $this->applyExamFilters($query, $filters, $allowedExamIds);

        /** @var LengthAwarePaginator<int, array<string, mixed>> $paginator */
        $paginator = $query->orderByDesc('id')
            ->paginate($perPage, ['*'], 'report_page')
            ->withQueryString()
            ->through(static function (Exam $e): array {
                $target = (int) ($e->getAttribute('present_count') ?? 0);
                if ($target === 0) {
                    $target = (int) ($e->getAttribute('expected_count') ?? 0);
                }
                $graded = (int) ($e->getAttribute('graded_count') ?? 0);
                $pending = max(0, $target - $graded);

                return [
                    'id' => $e->id,
                    'exam_code' => $e->code,
                    'exam_title' => $e->title,
                    'subject' => $e->subject->name_en ?? '',
                    'grade' => $e->gradeLevel->name_en ?? '',
                    'grading_status' => $e->grading_status->value,
                    'target_students' => $target,
                    'graded_count' => $graded,
                    'approved_count' => (int) ($e->getAttribute('approved_count') ?? 0),
                    'pending_count' => $pending,
                ];
            });

        return $paginator;
    }

    /**
     * @param  array<string, mixed>  $filters
     * @param  list<int>|null  $allowedExamIds
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    private function paginatePreliminaryScores(array $filters, ?array $allowedExamIds, int $perPage): LengthAwarePaginator
    {
        $examIds = $this->filteredExamIds($filters, $allowedExamIds);

        /** @var LengthAwarePaginator<int, array<string, mixed>> $paginator */
        $paginator = ExamScore::query()
            ->with(['exam.subject', 'student'])
            ->whereIn('exam_id', $examIds)
            ->orderByDesc('id')
            ->paginate($perPage, ['*'], 'report_page')
            ->withQueryString()
            ->through(static function (ExamScore $s): array {
                $max = (float) ($s->exam->max_score ?? 100);
                $pass = (float) ($s->exam->pass_mark ?? 50);
                $norm = $s->normalized_score !== null ? (float) $s->normalized_score : null;

                return [
                    'id' => $s->id,
                    'exam_code' => $s->exam->code ?? '',
                    'exam_title' => $s->exam->title ?? '',
                    'subject' => $s->exam?->subject->name_en ?? '',
                    'student_number' => (string) ($s->student->student_number ?? ''),
                    'student_name' => trim((string) ($s->student->first_name_en ?? '').' '.(string) ($s->student->last_name_en ?? '')),
                    'anonymous_code' => $s->anonymous_code ?? '',
                    'raw_score' => $s->raw_score !== null ? (float) $s->raw_score : null,
                    'normalized_score' => $norm,
                    'max_score' => $max,
                    'passed' => $norm !== null ? $norm >= $pass : null,
                    'status' => $s->status->value,
                ];
            });

        return $paginator;
    }

    /**
     * @param  array<string, mixed>  $filters
     * @param  list<int>|null  $allowedExamIds
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    private function paginateIncidents(array $filters, ?array $allowedExamIds, int $perPage): LengthAwarePaginator
    {
        $examIds = $this->filteredExamIds($filters, $allowedExamIds);

        /** @var LengthAwarePaginator<int, array<string, mixed>> $paginator */
        $paginator = ExamIncident::query()
            ->with(['exam', 'committee', 'student', 'reporter'])
            ->whereIn('exam_id', $examIds)
            ->orderByDesc('id')
            ->paginate($perPage, ['*'], 'report_page')
            ->withQueryString()
            ->through(static fn (ExamIncident $inc): array => [
                'id' => $inc->id,
                'exam_code' => $inc->exam->code ?? '',
                'exam_title' => $inc->exam->title ?? '',
                'committee' => $inc->committee->name_en ?? '',
                'student_name' => $inc->student !== null
                    ? trim((string) ($inc->student->first_name_en ?? '').' '.(string) ($inc->student->last_name_en ?? ''))
                    : '',
                'incident_type' => $inc->incident_type,
                'status' => $inc->status->value,
                'escalated' => $inc->escalated_behavior_incident_id !== null,
                'reported_by' => $inc->reporter->name ?? '',
                'created_at' => $inc->created_at?->format('Y-m-d H:i') ?? '',
            ]);

        return $paginator;
    }

    /**
     * @param  array<string, mixed>  $filters
     * @param  list<int>|null  $allowedExamIds
     * @return list<int>
     */
    private function filteredExamIds(array $filters, ?array $allowedExamIds): array
    {
        $query = Exam::query();
        $this->applyExamFilters($query, $filters, $allowedExamIds);

        return array_values($query->pluck('id')->map(static fn ($id): int => (int) $id)->all());
    }

    /**
     * @param  array<string, mixed>  $filters
     * @param  list<int>|null  $allowedExamIds
     * @return array{title: string, headers: list<string>, rows: list<list<int|float|string>>}
     */
    private function exportDataset(string $type, array $filters, ?array $allowedExamIds): array
    {
        $paginator = $this->paginateReport($type, $filters, $allowedExamIds, 2000);
        $items = $paginator->items();

        $titles = [
            'exam_schedule' => 'Exam Schedule Report',
            'seat_committee_lists' => 'Seat & Committee Lists Report',
            'participation_completion' => 'Participation & Completion Report',
            'pending_grading' => 'Pending Grading Report',
            'preliminary_scores' => 'Preliminary Scores Report',
            'incidents' => 'Exam Incidents Report',
        ];

        $headersMap = [
            'exam_schedule' => ['Code', 'Title', 'Type', 'Period', 'Branch', 'Grade', 'Subject', 'Classes', 'Start', 'Duration (m)', 'Mode', 'Status'],
            'seat_committee_lists' => ['Exam Code', 'Exam Title', 'Committee', 'Classroom', 'Seat #', 'Student #', 'Student Name'],
            'participation_completion' => ['Exam Code', 'Exam Title', 'Subject', 'Grade', 'Expected', 'Present', 'Absent', 'Excused', 'Withdrawn', 'Completion %'],
            'pending_grading' => ['Exam Code', 'Exam Title', 'Subject', 'Grade', 'Grading Status', 'Target', 'Graded', 'Approved', 'Pending'],
            'preliminary_scores' => ['Exam Code', 'Exam Title', 'Subject', 'Student #', 'Student Name', 'Anon Code', 'Raw', 'Normalized', 'Max', 'Pass', 'Status'],
            'incidents' => ['Exam Code', 'Exam Title', 'Committee', 'Student', 'Type', 'Status', 'Escalated', 'Reported By', 'Date'],
        ];

        $rows = [];
        foreach ($items as $item) {
            $rows[] = match ($type) {
                'seat_committee_lists' => [
                    (string) $item['exam_code'], (string) $item['exam_title'], (string) $item['committee'], (string) $item['classroom'],
                    (string) $item['seat_number'], (string) $item['student_number'], (string) $item['student_name'],
                ],
                'participation_completion' => [
                    (string) $item['exam_code'], (string) $item['exam_title'], (string) $item['subject'], (string) $item['grade'],
                    (int) $item['expected_total'], (int) $item['present_count'], (int) $item['absent_count'],
                    (int) $item['absent_excused_count'], (int) $item['withdrawn_count'], (float) $item['completion_rate'],
                ],
                'pending_grading' => [
                    (string) $item['exam_code'], (string) $item['exam_title'], (string) $item['subject'], (string) $item['grade'],
                    (string) $item['grading_status'], (int) $item['target_students'], (int) $item['graded_count'],
                    (int) $item['approved_count'], (int) $item['pending_count'],
                ],
                'preliminary_scores' => [
                    (string) $item['exam_code'], (string) $item['exam_title'], (string) $item['subject'],
                    (string) $item['student_number'], (string) $item['student_name'], (string) $item['anonymous_code'],
                    $item['raw_score'] !== null ? (float) $item['raw_score'] : '',
                    $item['normalized_score'] !== null ? (float) $item['normalized_score'] : '',
                    (float) $item['max_score'],
                    $item['passed'] === null ? '' : ($item['passed'] ? 'PASS' : 'FAIL'),
                    (string) $item['status'],
                ],
                'incidents' => [
                    (string) $item['exam_code'], (string) $item['exam_title'], (string) $item['committee'], (string) $item['student_name'],
                    (string) $item['incident_type'], (string) $item['status'], $item['escalated'] ? 'Yes' : 'No',
                    (string) $item['reported_by'], (string) $item['created_at'],
                ],
                default => [
                    (string) $item['code'], (string) $item['title'], (string) $item['exam_type'], (string) $item['period'],
                    (string) $item['branch'], (string) $item['grade'], (string) $item['subject'], (string) $item['classes'],
                    (string) $item['window_start_at'], (int) $item['duration_minutes'], (string) $item['delivery_mode'], (string) $item['status'],
                ],
            };
        }

        return [
            'title' => $titles[$type],
            'headers' => $headersMap[$type],
            'rows' => $rows,
        ];
    }
}
