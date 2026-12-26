<?php

declare(strict_types=1);

namespace App\Modules\Attendance\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Attendance\Enums\EarlyDepartureStatus;
use App\Modules\Attendance\Enums\SessionType;
use App\Modules\Attendance\Models\AttendanceExcuse;
use App\Modules\Attendance\Models\AttendanceRecord;
use App\Modules\Attendance\Models\EarlyDepartureRequest;
use App\Modules\Attendance\Services\AttendancePolicyResolver;
use App\Modules\Attendance\Services\AttendanceScopeService;
use App\Modules\Attendance\Services\EarlyDepartureService;
use App\Modules\Attendance\Services\ExcuseService;
use App\Modules\Students\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Minimal Guardian Attendance portal (ParentLayout, matching Phase 09 GuardianSummonsController).
 * Strictly enforces guardian ownership: guardians can ONLY see/act on their own linked children.
 */
final class GuardianAttendanceController extends Controller
{
    public function __construct(
        private readonly AttendanceScopeService $scopeService,
        private readonly AttendancePolicyResolver $policyResolver,
        private readonly ExcuseService $excuseService,
        private readonly EarlyDepartureService $earlyDepartureService,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $childIds = $this->scopeService->guardianStudentIds($user);

        $children = Student::query()
            ->whereIn('id', $childIds)
            ->get(['id', 'student_number', 'first_name', 'father_full_name']);

        $selectedStudentId = $request->integer('student_id') ?: ($children->first()?->id ?? 0);
        if ($selectedStudentId > 0 && ! in_array($selectedStudentId, $childIds, true)) {
            abort(403, 'You can only view attendance for your own linked children.');
        }

        $month = $request->string('month')->toString() ?: $this->policyResolver->today()->format('Y-m');
        $monthStart = Carbon::parse($month.'-01')->startOfMonth();
        $monthEnd = $monthStart->copy()->endOfMonth();

        $records = $selectedStudentId > 0
            ? AttendanceRecord::query()
                ->with(['session', 'excuses'])
                ->where('student_id', $selectedStudentId)
                ->whereHas('session', static function ($q) use ($monthStart, $monthEnd): void {
                    $q->where('session_type', SessionType::Daily->value)
                        ->whereDate('session_date', '>=', $monthStart->toDateString())
                        ->whereDate('session_date', '<=', $monthEnd->toDateString());
                })
                ->orderByDesc('id')
                ->get()
            : collect();

        $earlyDepartures = $selectedStudentId > 0
            ? EarlyDepartureRequest::query()
                ->where('student_id', $selectedStudentId)
                ->orderByDesc('request_date')
                ->limit(30)
                ->get()
            : collect();

        $leftEarlyDates = $earlyDepartures
            ->where('status', EarlyDepartureStatus::Completed)
            ->map(fn (EarlyDepartureRequest $r): string => $r->request_date->toDateString())
            ->values()
            ->all();

        $excuses = $selectedStudentId > 0
            ? AttendanceExcuse::query()
                ->with('record.session')
                ->where('student_id', $selectedStudentId)
                ->orderByDesc('id')
                ->limit(30)
                ->get()
            : collect();

        $policy = $this->policyResolver->resolvePolicy(null);

        return Inertia::render('portals/parent/guardian-attendance', [
            'children' => $children->map(fn (Student $s): array => [
                'id' => $s->id,
                'student_number' => $s->student_number,
                'full_name' => trim(($s->first_name ?? '').' '.($s->father_full_name ?? '')) ?: ($s->student_number ?? ''),
            ])->values(),
            'selectedStudentId' => $selectedStudentId ?: null,
            'month' => $month,
            'records' => $records,
            'leftEarlyDates' => $leftEarlyDates,
            'excuses' => $excuses,
            'earlyDepartures' => $earlyDepartures,
            'policy' => [
                'parent_excuse_allowed' => (bool) $policy->parent_excuse_allowed,
                'parent_early_departure_allowed' => (bool) $policy->parent_early_departure_allowed,
            ],
        ]);
    }

    public function storeExcuse(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'attendance_record_id' => ['required', 'integer', 'exists:attendance_records,id'],
            'reason' => ['required', 'string', 'min:3', 'max:1000'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);

        $user = $request->user();
        $childIds = $this->scopeService->guardianStudentIds($user);
        $record = AttendanceRecord::query()->with('session')->findOrFail((int) $validated['attendance_record_id']);

        if (! in_array($record->student_id, $childIds, true)) {
            abort(403, 'You can only submit excuses for your own linked children.');
        }

        $this->excuseService->submit($record, $user, $validated['reason'], $request->file('attachment'), true);

        return back()->with('success', 'Excuse submitted for review.');
    }

    public function storeEarlyDeparture(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'request_date' => ['required', 'date'],
            'expected_exit_time' => ['required', 'date_format:H:i'],
            'reason' => ['required', 'string', 'min:3', 'max:1000'],
        ]);

        $user = $request->user();
        $childIds = $this->scopeService->guardianStudentIds($user);
        if (! in_array((int) $validated['student_id'], $childIds, true)) {
            abort(403, 'You can only request early departure for your own linked children.');
        }

        $student = Student::query()->findOrFail((int) $validated['student_id']);
        $this->earlyDepartureService->createRequest(
            $student,
            $user,
            $validated['request_date'],
            $validated['expected_exit_time'],
            $validated['reason'],
            true,
        );

        return back()->with('success', 'Early departure request submitted.');
    }
}
