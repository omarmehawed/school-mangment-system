<?php

declare(strict_types=1);

namespace App\Modules\Attendance\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\Attendance\Enums\CorrectionStatus;
use App\Modules\Attendance\Enums\EarlyDepartureStatus;
use App\Modules\Attendance\Enums\ExcuseStatus;
use App\Modules\Attendance\Enums\RecordedStatus;
use App\Modules\Attendance\Enums\SessionType;
use App\Modules\Attendance\Enums\SupervisionReason;
use App\Modules\Attendance\Models\AttendanceCorrection;
use App\Modules\Attendance\Models\AttendanceExcuse;
use App\Modules\Attendance\Models\AttendanceHandover;
use App\Modules\Attendance\Models\AttendanceRecord;
use App\Modules\Attendance\Models\AttendanceSession;
use App\Modules\Attendance\Models\AuthorizedPickup;
use App\Modules\Attendance\Models\ClassSupervisionSession;
use App\Modules\Attendance\Models\EarlyDepartureRequest;
use App\Modules\Attendance\Services\AttendanceCorrectionService;
use App\Modules\Attendance\Services\AttendanceRegisterService;
use App\Modules\Attendance\Services\AttendanceScopeService;
use App\Modules\Attendance\Services\AttendanceSummaryService;
use App\Modules\Attendance\Services\EarlyDepartureService;
use App\Modules\Attendance\Services\ExcuseService;
use App\Modules\Attendance\Services\FloorSupervisionService;
use App\Modules\Students\Models\Student;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

final class AttendanceActionController extends Controller
{
    public function __construct(
        private readonly AttendanceScopeService $scopeService,
        private readonly AttendanceRegisterService $registerService,
        private readonly AttendanceSummaryService $summaryService,
        private readonly ExcuseService $excuseService,
        private readonly EarlyDepartureService $earlyDepartureService,
        private readonly FloorSupervisionService $supervisionService,
        private readonly AttendanceCorrectionService $correctionService,
    ) {}

    public function saveRegister(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'school_class_id' => ['required', 'integer', 'exists:school_classes,id'],
            'session_date' => ['required', 'date'],
            'session_type' => ['required', Rule::enum(SessionType::class)],
            'timetable_entry_id' => ['nullable', 'integer', 'exists:timetable_entries,id'],
            'subject_id' => ['nullable', 'integer', 'exists:subjects,id'],
            'calendar_override_reason' => ['nullable', 'string', 'max:500'],
            'submit' => ['boolean'],
            'records' => ['required', 'array', 'min:1'],
            'records.*.student_id' => ['required', 'integer', 'exists:students,id'],
            'records.*.recorded_status' => ['required', Rule::enum(RecordedStatus::class)],
            'records.*.arrival_time' => ['nullable', 'date_format:H:i'],
            'records.*.note' => ['nullable', 'string', 'max:500'],
        ]);

        $user = $request->user();
        $class = SchoolClass::query()->findOrFail((int) $validated['school_class_id']);

        if (! $this->scopeService->canAccessClass($user, $class->id, $validated['session_date'])) {
            abort(403, 'You are not authorized to record attendance for this class.');
        }

        $session = $this->registerService->openOrFindSession(
            $class,
            $validated['session_date'],
            SessionType::from($validated['session_type']),
            $user,
            $validated['timetable_entry_id'] ?? null,
            $validated['subject_id'] ?? null,
            $validated['calendar_override_reason'] ?? null,
        );

        $session = $this->registerService->saveRecords($session, $validated['records'], $user);

        if ($request->boolean('submit')) {
            if (! $user->can('attendance.submit')) {
                abort(403, 'You do not have permission to submit attendance.');
            }
            $session = $this->registerService->submitSession($session, $user);
        }

        if ($request->expectsJson() && ! $request->header('X-Inertia')) {
            return response()->json(['saved' => true, 'session_id' => $session->id, 'status' => $session->status->value]);
        }

        return back()->with('success', $request->boolean('submit') ? 'Attendance submitted.' : 'Draft saved.');
    }

    public function approveSession(Request $request, AttendanceSession $session): RedirectResponse
    {
        $this->registerService->approveSession($session, $request->user());

        return back()->with('success', 'Attendance session approved.');
    }

    public function lockSession(Request $request, AttendanceSession $session): RedirectResponse
    {
        $this->registerService->lockSession($session, $request->user());

        return back()->with('success', 'Attendance session locked.');
    }

    public function reopenSession(Request $request, AttendanceSession $session): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        $this->registerService->reopenSession($session, $request->user(), $validated['reason']);

        return back()->with('success', 'Attendance session reopened.');
    }

    public function closeDay(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'date' => ['required', 'date'],
        ]);

        $result = $this->summaryService->closeDayForBranch((int) $validated['branch_id'], $validated['date'], $request->user());
        $missing = count($result['missing_registers']);

        return back()->with(
            'success',
            $missing > 0
                ? "Day closed for {$result['closed_classes']} classes ({$missing} missing registers flagged)."
                : "Day closed cleanly for all {$result['closed_classes']} classes.",
        );
    }

    public function storeExcuse(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'attendance_record_id' => ['required', 'integer', 'exists:attendance_records,id'],
            'reason' => ['required', 'string', 'min:3', 'max:1000'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);

        $record = AttendanceRecord::query()->with('session')->findOrFail((int) $validated['attendance_record_id']);
        $this->excuseService->submit($record, $request->user(), $validated['reason'], $request->file('attachment'), false);

        return back()->with('success', 'Attendance excuse submitted.');
    }

    public function reviewExcuse(Request $request, AttendanceExcuse $excuse): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in([ExcuseStatus::Approved->value, ExcuseStatus::Rejected->value])],
            'review_note' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->excuseService->review(
            $excuse,
            $request->user(),
            ExcuseStatus::from($validated['status']),
            $validated['review_note'] ?? null,
        );

        return back()->with('success', 'Excuse review saved.');
    }

    public function storeEarlyDeparture(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'request_date' => ['required', 'date'],
            'expected_exit_time' => ['required', 'date_format:H:i'],
            'reason' => ['required', 'string', 'min:3', 'max:1000'],
        ]);

        $student = Student::query()->findOrFail((int) $validated['student_id']);
        $this->earlyDepartureService->createRequest(
            $student,
            $request->user(),
            $validated['request_date'],
            $validated['expected_exit_time'],
            $validated['reason'],
            false,
        );

        return back()->with('success', 'Early departure request created.');
    }

    public function decideEarlyDeparture(Request $request, EarlyDepartureRequest $earlyDeparture): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in([EarlyDepartureStatus::Approved->value, EarlyDepartureStatus::Rejected->value, EarlyDepartureStatus::Cancelled->value])],
            'decision_note' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->earlyDepartureService->decide(
            $earlyDeparture,
            $request->user(),
            EarlyDepartureStatus::from($validated['status']),
            $validated['decision_note'] ?? null,
        );

        return back()->with('success', 'Early departure request updated.');
    }

    public function recordEarlyDepartureExit(Request $request, EarlyDepartureRequest $earlyDeparture): RedirectResponse
    {
        $validated = $request->validate([
            'authorized_pickup_id' => ['nullable', 'integer', 'exists:authorized_pickups,id'],
            'guardian_id' => ['nullable', 'integer', 'exists:guardians,id'],
            'receiver_name' => ['required', 'string', 'max:160'],
            'id_verified' => ['required', 'boolean'],
            'verification_note' => ['nullable', 'string', 'max:500'],
            'override_reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->earlyDepartureService->recordExit(
            $earlyDeparture,
            $request->user(),
            $validated['authorized_pickup_id'] ?? null,
            $validated['guardian_id'] ?? null,
            $validated['receiver_name'],
            (bool) $validated['id_verified'],
            $validated['verification_note'] ?? null,
            $validated['override_reason'] ?? null,
        );

        return back()->with('success', 'Student early exit recorded.');
    }

    public function storeAuthorizedPickup(Request $request, Student $student): RedirectResponse
    {
        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:160'],
            'relationship' => ['required', 'string', 'max:80'],
            'phone' => ['required', 'string', 'max:40'],
            'national_id' => ['nullable', 'string', 'max:50'],
            'is_verified' => ['boolean'],
        ]);

        AuthorizedPickup::query()->create(array_merge($validated, [
            'student_id' => $student->id,
            'is_active' => true,
            'added_by' => $request->user()?->id,
        ]));

        return back()->with('success', 'Authorized pickup person added.');
    }

    public function destroyAuthorizedPickup(AuthorizedPickup $pickup): RedirectResponse
    {
        $pickup->update(['is_active' => false]);

        return back()->with('success', 'Authorized pickup person deactivated.');
    }

    public function startSupervision(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'school_class_id' => ['required', 'integer', 'exists:school_classes,id'],
            'session_date' => ['required', 'date'],
            'timetable_entry_id' => ['nullable', 'integer', 'exists:timetable_entries,id'],
            'reason' => ['required', Rule::enum(SupervisionReason::class)],
            'reason_note' => ['nullable', 'string', 'max:500'],
        ]);

        $user = $request->user();
        $class = SchoolClass::query()->findOrFail((int) $validated['school_class_id']);
        if (! $this->scopeService->canAccessClass($user, $class->id, $validated['session_date'])) {
            abort(403, 'You are not authorized to supervise this class.');
        }

        $this->supervisionService->startSupervision(
            $class,
            $user,
            $validated['session_date'],
            SupervisionReason::from($validated['reason']),
            $validated['timetable_entry_id'] ?? null,
            $validated['reason_note'] ?? null,
        );

        return back()->with('success', 'Floor supervision started.');
    }

    public function handOverSupervision(Request $request, ClassSupervisionSession $supervision): RedirectResponse
    {
        $validated = $request->validate([
            'handed_over_to_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'handover_note' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->supervisionService->handOverSupervision(
            $supervision,
            $validated['handed_over_to_user_id'] ?? null,
            $validated['handover_note'] ?? null,
        );

        return back()->with('success', 'Supervision session ended / handed over.');
    }

    public function handOverRegister(Request $request, AttendanceSession $session): RedirectResponse
    {
        $this->supervisionService->handOverRegister($session, $request->user());

        return back()->with('success', 'Attendance register handed over to Student Affairs.');
    }

    public function resolveHandover(Request $request, AttendanceHandover $handover): RedirectResponse
    {
        $validated = $request->validate([
            'action' => ['required', Rule::in(['receive', 'return'])],
            'return_note' => ['nullable', 'string', 'max:1000'],
        ]);

        if ($validated['action'] === 'receive') {
            $this->supervisionService->receiveHandover($handover, $request->user());
        } else {
            $this->supervisionService->returnHandover($handover, $request->user(), (string) ($validated['return_note'] ?? ''));
        }

        return back()->with('success', 'Attendance handover updated.');
    }

    public function storeCorrection(Request $request, AttendanceSession $session): RedirectResponse
    {
        $validated = $request->validate([
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'recorded_status' => ['required', Rule::enum(RecordedStatus::class)],
            'arrival_time' => ['nullable', 'date_format:H:i'],
            'note' => ['nullable', 'string', 'max:500'],
            'reason' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        $this->correctionService->requestCorrection(
            $session,
            (int) $validated['student_id'],
            [
                'recorded_status' => $validated['recorded_status'],
                'arrival_time' => $validated['arrival_time'] ?? null,
                'note' => $validated['note'] ?? null,
            ],
            $validated['reason'],
            $request->user(),
        );

        return back()->with('success', 'Attendance correction requested.');
    }

    public function reviewCorrection(Request $request, AttendanceCorrection $correction): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in([CorrectionStatus::Approved->value, CorrectionStatus::Rejected->value])],
            'review_note' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->correctionService->reviewCorrection(
            $correction,
            $request->user(),
            CorrectionStatus::from($validated['status']),
            $validated['review_note'] ?? null,
        );

        return back()->with('success', 'Attendance correction reviewed.');
    }
}
