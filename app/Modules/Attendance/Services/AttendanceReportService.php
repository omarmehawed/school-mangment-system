<?php

declare(strict_types=1);

namespace App\Modules\Attendance\Services;

use App\Modules\Attendance\Models\AttendanceCorrection;
use App\Modules\Attendance\Models\AttendanceDailySummary;
use App\Modules\Attendance\Models\AttendanceExcuse;
use App\Modules\Attendance\Models\AttendanceRecord;
use App\Modules\Attendance\Models\EarlyDepartureRequest;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Implements the 6 P1 Attendance Reports (15-row pagination + CSV/Excel export):
 * 1. daily               — Daily class summaries
 * 2. monthly             — Monthly class summaries
 * 3. student_history     — Student attendance records with effective status
 * 4. late_repeated       — Late arrivals & unexcused absences
 * 5. excuses_departures  — Excuses & Early Departures combined
 * 6. corrections         — Append-only Corrections Audit Trail
 */
final class AttendanceReportService
{
    /**
     * @param  list<int>|null  $allowedClassIds
     * @return LengthAwarePaginator<int, mixed>
     */
    public function paginate(
        string $reportType,
        int $branchId,
        ?array $allowedClassIds,
        string $date,
        string $search = '',
    ): LengthAwarePaginator {
        return match ($reportType) {
            'monthly' => AttendanceDailySummary::query()
                ->with('schoolClass:id,name_en,name_ar')
                ->when($branchId > 0, fn ($q) => $q->where('branch_id', $branchId))
                ->when($allowedClassIds !== null, fn ($q) => $q->whereIn('school_class_id', $allowedClassIds))
                ->whereDate('summary_date', '>=', Carbon::parse($date)->startOfMonth()->toDateString())
                ->whereDate('summary_date', '<=', Carbon::parse($date)->endOfMonth()->toDateString())
                ->orderByDesc('summary_date')
                ->paginate(15, ['*'], 'report_page')
                ->withQueryString(),
            'student_history', 'late_repeated' => AttendanceRecord::query()
                ->with(['student:id,student_number,first_name,father_full_name', 'session.schoolClass:id,name_en,name_ar', 'approvedExcuse'])
                ->when($reportType === 'late_repeated', fn ($q) => $q->whereIn('recorded_status', ['absent', 'late']))
                ->when($branchId > 0, fn ($q) => $q->whereHas('session', fn ($sq) => $sq->where('branch_id', $branchId)))
                ->when($allowedClassIds !== null, fn ($q) => $q->whereHas('session', fn ($sq) => $sq->whereIn('school_class_id', $allowedClassIds)))
                ->when($search !== '', fn ($q) => $q->whereHas('student', fn ($sq) => $sq->where('first_name', 'like', "%{$search}%")->orWhere('student_number', 'like', "%{$search}%")))
                ->orderByDesc('id')
                ->paginate(15, ['*'], 'report_page')
                ->withQueryString(),
            'excuses_departures' => AttendanceExcuse::query()
                ->with(['student:id,student_number,first_name,father_full_name', 'record.session.schoolClass:id,name_en,name_ar', 'reviewer:id,name'])
                ->when($search !== '', fn ($q) => $q->whereHas('student', fn ($sq) => $sq->where('first_name', 'like', "%{$search}%")->orWhere('student_number', 'like', "%{$search}%")))
                ->orderByDesc('id')
                ->paginate(15, ['*'], 'report_page')
                ->withQueryString(),
            'corrections' => AttendanceCorrection::query()
                ->with(['student:id,student_number,first_name,father_full_name', 'session.schoolClass:id,name_en,name_ar', 'requester:id,name', 'reviewer:id,name'])
                ->when($branchId > 0, fn ($q) => $q->whereHas('session', fn ($sq) => $sq->where('branch_id', $branchId)))
                ->orderByDesc('id')
                ->paginate(15, ['*'], 'report_page')
                ->withQueryString(),
            default => AttendanceDailySummary::query()
                ->with('schoolClass:id,name_en,name_ar')
                ->when($branchId > 0, fn ($q) => $q->where('branch_id', $branchId))
                ->when($allowedClassIds !== null, fn ($q) => $q->whereIn('school_class_id', $allowedClassIds))
                ->whereDate('summary_date', $date)
                ->paginate(15, ['*'], 'report_page')
                ->withQueryString(),
        };
    }

    /**
     * Builds CSV headers + rows for any of the 6 P1 reports.
     *
     * @param  list<int>|null  $allowedClassIds
     * @return array{headers: list<string>, rows: list<list<string|int>>}
     */
    public function exportRows(
        string $reportType,
        int $branchId,
        ?array $allowedClassIds,
        string $date,
    ): array {
        if ($reportType === 'student_history' || $reportType === 'late_repeated') {
            $records = AttendanceRecord::query()
                ->with(['student:id,student_number,first_name,father_full_name', 'session.schoolClass:id,name_en', 'approvedExcuse'])
                ->when($reportType === 'late_repeated', fn ($q) => $q->whereIn('recorded_status', ['absent', 'late']))
                ->when($branchId > 0, fn ($q) => $q->whereHas('session', fn ($sq) => $sq->where('branch_id', $branchId)))
                ->when($allowedClassIds !== null, fn ($q) => $q->whereHas('session', fn ($sq) => $sq->whereIn('school_class_id', $allowedClassIds)))
                ->orderByDesc('id')
                ->limit(1000)
                ->get();

            return [
                'headers' => ['Date', 'Student Number', 'Student Name', 'Class', 'Recorded Status', 'Effective Status', 'Delay (min)'],
                'rows' => $records->map(static fn (AttendanceRecord $r): array => [
                    $r->session?->session_date?->toDateString() ?? '',
                    $r->student?->student_number ?? '',
                    trim(($r->student?->first_name ?? '').' '.($r->student?->father_full_name ?? '')),
                    $r->session?->schoolClass?->name_en ?? '',
                    $r->recorded_status->value,
                    $r->effective_status,
                    $r->delay_minutes ?? 0,
                ])->values()->all(),
            ];
        }

        if ($reportType === 'excuses_departures') {
            $excuses = AttendanceExcuse::query()
                ->with(['student:id,student_number,first_name,father_full_name', 'record.session'])
                ->orderByDesc('id')
                ->limit(500)
                ->get();
            $departures = EarlyDepartureRequest::query()
                ->with('student:id,student_number,first_name,father_full_name')
                ->when($branchId > 0, fn ($q) => $q->where('branch_id', $branchId))
                ->orderByDesc('id')
                ->limit(500)
                ->get();

            $rows = [];
            foreach ($excuses as $ex) {
                $rows[] = [
                    'Excuse',
                    $ex->record?->session?->session_date?->toDateString() ?? '',
                    $ex->student?->student_number ?? '',
                    trim(($ex->student?->first_name ?? '').' '.($ex->student?->father_full_name ?? '')),
                    $ex->status->value,
                    $ex->reason,
                ];
            }
            foreach ($departures as $ed) {
                $rows[] = [
                    'Early Departure',
                    $ed->request_date->toDateString(),
                    $ed->student?->student_number ?? '',
                    trim(($ed->student?->first_name ?? '').' '.($ed->student?->father_full_name ?? '')),
                    $ed->status->value,
                    $ed->reason,
                ];
            }

            return [
                'headers' => ['Type', 'Date', 'Student Number', 'Student Name', 'Status', 'Reason'],
                'rows' => $rows,
            ];
        }

        if ($reportType === 'corrections') {
            $corrections = AttendanceCorrection::query()
                ->with(['student:id,student_number,first_name,father_full_name', 'session', 'requester:id,name', 'reviewer:id,name'])
                ->when($branchId > 0, fn ($q) => $q->whereHas('session', fn ($sq) => $sq->where('branch_id', $branchId)))
                ->orderByDesc('id')
                ->limit(1000)
                ->get();

            return [
                'headers' => ['Date', 'Student Number', 'Student Name', 'Status', 'Requested By', 'Reviewed By', 'Reason'],
                'rows' => $corrections->map(static fn (AttendanceCorrection $c): array => [
                    $c->session?->session_date?->toDateString() ?? '',
                    $c->student?->student_number ?? '',
                    trim(($c->student?->first_name ?? '').' '.($c->student?->father_full_name ?? '')),
                    $c->status->value,
                    $c->requester?->name ?? '',
                    $c->reviewer?->name ?? '',
                    $c->reason,
                ])->values()->all(),
            ];
        }

        // Daily or Monthly summary
        /** @var Collection<int, AttendanceDailySummary> $summaries */
        $summaries = AttendanceDailySummary::query()
            ->with('schoolClass:id,name_en')
            ->when($branchId > 0, fn ($q) => $q->where('branch_id', $branchId))
            ->when($allowedClassIds !== null, fn ($q) => $q->whereIn('school_class_id', $allowedClassIds))
            ->when(
                $reportType === 'monthly',
                fn ($q) => $q->whereDate('summary_date', '>=', Carbon::parse($date)->startOfMonth()->toDateString())
                    ->whereDate('summary_date', '<=', Carbon::parse($date)->endOfMonth()->toDateString()),
                fn ($q) => $q->whereDate('summary_date', $date),
            )
            ->orderByDesc('summary_date')
            ->get();

        return [
            'headers' => ['Date', 'Class', 'Expected', 'Present', 'Absent', 'Late', 'Excused', 'Not Recorded', 'Left Early'],
            'rows' => $summaries->map(static fn (AttendanceDailySummary $s): array => [
                $s->summary_date->toDateString(),
                $s->schoolClass?->name_en ?? '',
                $s->expected,
                $s->present,
                $s->absent,
                $s->late,
                $s->excused,
                $s->not_recorded,
                $s->left_early,
            ])->values()->all(),
        ];
    }
}
