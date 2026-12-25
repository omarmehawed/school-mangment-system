<?php

declare(strict_types=1);

namespace App\Modules\StudentAffairs\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\StudentAffairs\Enums\SummonsStatus;
use App\Modules\StudentAffairs\Models\BehavioralIncident;
use App\Modules\StudentAffairs\Models\ParentMeeting;
use App\Modules\StudentAffairs\Models\ParentSummons;
use App\Modules\StudentAffairs\Models\StudentRequest;
use App\Modules\Students\Models\Student;
use App\Support\Exports\XlsxExporter;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class StudentAffairsReportController extends Controller
{
    public function index(Request $request): Response
    {
        /** @var User $actor */
        $actor = $request->user();
        $visibleStudentIds = Student::query()->visibleTo($actor)->pluck('id');

        $summons = ParentSummons::query()->whereIn('student_id', $visibleStudentIds)->get();
        $overdueCount = $summons->filter(static fn (ParentSummons $s): bool => $s->isOverdue())->count();
        $noShowCount = $summons->where('summons_status', SummonsStatus::NoShow)->count();

        $summary = [
            'total_summons' => $summons->count(),
            'overdue_summons' => $overdueCount,
            'no_show_summons' => $noShowCount,
            'total_meetings' => ParentMeeting::query()->whereIn('student_id', $visibleStudentIds)->count(),
            'total_incidents' => BehavioralIncident::query()
                ->whereHas('students', static fn ($q) => $q->whereIn('students.id', $visibleStudentIds))
                ->count(),
            'total_requests' => StudentRequest::query()->whereIn('student_id', $visibleStudentIds)->count(),
        ];

        $summonsByStatus = $summons
            ->groupBy(static fn (ParentSummons $s): string => $s->summons_status->value)
            ->map(static fn ($group, string $status): array => ['status' => $status, 'count' => $group->count()])
            ->values()
            ->all();

        return Inertia::render('student-affairs/reports', [
            'summary' => $summary,
            'summonsByStatus' => $summonsByStatus,
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $visibleStudentIds = Student::query()->visibleTo($actor)->pluck('id');

        $rows = ParentSummons::query()
            ->whereIn('student_id', $visibleStudentIds)
            ->with('student:id,student_number,first_name_en,last_name_en')
            ->orderByDesc('scheduled_date')
            ->get();

        return response()->streamDownload(static function () use ($rows): void {
            $out = fopen('php://output', 'wb');
            if ($out === false) {
                return;
            }
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['summons_number', 'student_number', 'student_name', 'scheduled_date', 'status', 'no_show_count', 'overdue']);
            foreach ($rows as $s) {
                $student = $s->student;
                fputcsv($out, [
                    XlsxExporter::neutralizeFormula((string) $s->summons_number),
                    XlsxExporter::neutralizeFormula((string) ($student !== null ? $student->student_number : '')),
                    XlsxExporter::neutralizeFormula((string) ($student !== null ? $student->fullName('en') : '')),
                    $s->scheduled_date->toDateString(),
                    $s->summons_status->value,
                    $s->no_show_count,
                    $s->isOverdue() ? 'yes' : 'no',
                ]);
            }
            fclose($out);
        }, 'student_affairs_summons_report_'.now()->format('Ymd_His').'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
