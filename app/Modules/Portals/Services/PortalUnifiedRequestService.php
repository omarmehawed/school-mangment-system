<?php

declare(strict_types=1);

namespace App\Modules\Portals\Services;

use App\Models\User;
use App\Modules\Attendance\Models\AttendanceExcuse;
use App\Modules\Attendance\Models\AttendanceRecord;
use App\Modules\Attendance\Models\EarlyDepartureRequest;
use App\Modules\Attendance\Services\EarlyDepartureService;
use App\Modules\Attendance\Services\ExcuseService;
use App\Modules\Portals\Models\StudentRequestReply;
use App\Modules\Results\Models\GradeAppeal;
use App\Modules\Results\Models\SubjectResult;
use App\Modules\Results\Services\GradeAppealService;
use App\Modules\StudentAffairs\Enums\RequestStatus;
use App\Modules\StudentAffairs\Models\StudentRequest;
use App\Modules\StudentAffairs\Models\StudentRequestType;
use App\Modules\Students\Models\Guardian;
use App\Modules\Students\Models\Student;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

final class PortalUnifiedRequestService
{
    public function __construct(
        private readonly PortalAccessService $accessService,
        private readonly ExcuseService $excuseService,
        private readonly EarlyDepartureService $earlyDepartureService,
        private readonly GradeAppealService $gradeAppealService,
    ) {}

    /**
     * Unified "My Requests" list aggregating Phase 09 Student Requests, Phase 11 Excuses,
     * Phase 11 Early Departures, and Phase 14 Grade Appeals for a guardian's unblocked children.
     *
     * @return list<array<string, mixed>>
     */
    public function listForGuardian(Guardian $guardian, ?int $studentId = null): array
    {
        $links = $this->accessService->unblockedGuardianLinks($guardian);
        $allowedStudentIds = $links->pluck('student_id')->map(static fn (mixed $id): int => (int) $id)->all();

        if ($studentId !== null) {
            if (! in_array($studentId, $allowedStudentIds, true)) {
                abort(403, 'You do not have portal access to this student.');
            }
            $targetIds = [$studentId];
        } else {
            $targetIds = $allowedStudentIds;
        }

        if ($targetIds === []) {
            return [];
        }

        $items = [];

        // 1. General Student Requests (Phase 09) + threaded replies
        $studentRequests = StudentRequest::query()
            ->with(['student', 'requestType', 'replies.user'])
            ->whereIn('student_id', $targetIds)
            ->orderByDesc('created_at')
            ->limit(50)
            ->get();

        foreach ($studentRequests as $req) {
            $items[] = [
                'type' => 'student_request',
                'id' => $req->id,
                'reference' => $req->request_number,
                'student_id' => $req->student_id,
                'student_name_en' => $req->student->fullName('en'),
                'student_name_ar' => $req->student->fullName('ar'),
                'title_en' => $req->requestType->name_en ?? 'General Request',
                'title_ar' => $req->requestType->name_ar ?? 'طلب عام',
                'description' => $req->description,
                'status' => $req->status->value,
                'priority' => $req->priority,
                'resolution' => $req->resolution,
                'created_at' => $req->request_date->toIso8601String(),
                'replies' => $req->replies->map(static fn (StudentRequestReply $reply): array => [
                    'id' => $reply->id,
                    'user_id' => $reply->user_id,
                    'user_name' => $reply->user->name ?? '',
                    'body' => $reply->body,
                    'created_at' => $reply->created_at?->toIso8601String(),
                ])->values()->all(),
            ];
        }

        // 2. Attendance Excuses (Phase 11)
        $excuses = AttendanceExcuse::query()
            ->with(['student', 'record.session'])
            ->whereIn('student_id', $targetIds)
            ->orderByDesc('created_at')
            ->limit(50)
            ->get();

        foreach ($excuses as $excuse) {
            $sessionDate = $excuse->record->session->session_date->toDateString();
            $items[] = [
                'type' => 'excuse',
                'id' => $excuse->id,
                'reference' => 'EXC-'.$excuse->id,
                'student_id' => $excuse->student_id,
                'student_name_en' => $excuse->student->fullName('en'),
                'student_name_ar' => $excuse->student->fullName('ar'),
                'title_en' => 'Attendance Excuse ('.$sessionDate.')',
                'title_ar' => 'عذر غياب ('.$sessionDate.')',
                'description' => $excuse->reason,
                'status' => $excuse->status->value,
                'priority' => 'normal',
                'resolution' => $excuse->review_note,
                'created_at' => $excuse->created_at?->toIso8601String(),
                'replies' => [],
            ];
        }

        // 3. Early Departure Requests (Phase 11)
        $departures = EarlyDepartureRequest::query()
            ->with(['student'])
            ->whereIn('student_id', $targetIds)
            ->orderByDesc('created_at')
            ->limit(50)
            ->get();

        foreach ($departures as $dep) {
            $reqDate = $dep->request_date->toDateString();
            $items[] = [
                'type' => 'early_departure',
                'id' => $dep->id,
                'reference' => 'DEP-'.$dep->id,
                'student_id' => $dep->student_id,
                'student_name_en' => $dep->student->fullName('en'),
                'student_name_ar' => $dep->student->fullName('ar'),
                'title_en' => 'Early Departure ('.$reqDate.' '.$dep->expected_exit_time.')',
                'title_ar' => 'انصراف مبكر ('.$reqDate.' '.$dep->expected_exit_time.')',
                'description' => $dep->reason,
                'status' => $dep->status->value,
                'priority' => 'normal',
                'resolution' => $dep->decision_note,
                'created_at' => $dep->created_at?->toIso8601String(),
                'replies' => [],
            ];
        }

        // 4. Grade Appeals (Phase 14)
        $appeals = GradeAppeal::query()
            ->with(['student', 'subjectResult.subject'])
            ->whereIn('student_id', $targetIds)
            ->orderByDesc('created_at')
            ->limit(50)
            ->get();

        foreach ($appeals as $appeal) {
            $subjectEn = $appeal->subjectResult->subject->name_en ?? 'Subject';
            $subjectAr = $appeal->subjectResult->subject->name_ar ?? 'مادة';
            $items[] = [
                'type' => 'grade_appeal',
                'id' => $appeal->id,
                'reference' => 'APP-'.$appeal->id,
                'student_id' => $appeal->student_id,
                'student_name_en' => $appeal->student->fullName('en'),
                'student_name_ar' => $appeal->student->fullName('ar'),
                'title_en' => 'Grade Appeal: '.$subjectEn,
                'title_ar' => 'تظلم درجة: '.$subjectAr,
                'description' => $appeal->reason,
                'status' => $appeal->status->value,
                'priority' => 'normal',
                'resolution' => $appeal->decision_note,
                'created_at' => $appeal->created_at?->toIso8601String(),
                'replies' => [],
            ];
        }

        usort(
            $items,
            static fn (array $a, array $b): int => strcmp((string) ($b['created_at'] ?? ''), (string) ($a['created_at'] ?? '')),
        );

        return $items;
    }

    public function createStudentRequest(
        User $user,
        Student $student,
        int $requestTypeId,
        string $description,
        string $priority = 'normal',
    ): StudentRequest {
        StudentRequestType::query()->findOrFail($requestTypeId);
        $enrollment = $this->accessService->resolveActiveEnrollment($student);

        return StudentRequest::query()->create([
            'request_number' => 'REQ-'.now()->format('Ymd').'-'.strtoupper(Str::random(5)),
            'student_id' => $student->id,
            'student_enrollment_id' => $enrollment?->id,
            'requester_type' => 'guardian',
            'requester_reference' => (string) $user->id,
            'request_type_id' => $requestTypeId,
            'request_date' => now()->toDateString(),
            'description' => $description,
            'priority' => $priority,
            'status' => RequestStatus::Submitted->value,
            'created_by' => $user->id,
        ]);
    }

    public function createAttendanceExcuse(
        User $user,
        Student $student,
        int $attendanceRecordId,
        string $reason,
        ?UploadedFile $attachment = null,
    ): AttendanceExcuse {
        $record = AttendanceRecord::query()->with('session')->findOrFail($attendanceRecordId);

        if ($record->student_id !== $student->id) {
            abort(403, 'Attendance record does not belong to the selected student.');
        }

        return $this->excuseService->submit($record, $user, $reason, $attachment, true);
    }

    public function createEarlyDeparture(
        User $user,
        Student $student,
        string $requestDate,
        string $expectedExitTime,
        string $reason,
    ): EarlyDepartureRequest {
        return $this->earlyDepartureService->createRequest(
            $student,
            $user,
            $requestDate,
            $expectedExitTime,
            $reason,
            true,
        );
    }

    public function createGradeAppeal(
        User $user,
        Student $student,
        int $subjectResultId,
        string $reason,
        ?int $examScoreId = null,
    ): GradeAppeal {
        $subjectResult = SubjectResult::query()->findOrFail($subjectResultId);

        if ($subjectResult->student_id !== $student->id) {
            abort(403, 'Subject result does not belong to the selected student.');
        }

        return $this->gradeAppealService->submit(
            studentId: $student->id,
            subjectResultId: $subjectResultId,
            requestedByUserId: $user->id,
            reason: $reason,
            examScoreId: $examScoreId,
        );
    }

    public function replyToStudentRequest(User $user, StudentRequest $studentRequest, string $body): StudentRequestReply
    {
        return StudentRequestReply::query()->create([
            'student_request_id' => $studentRequest->id,
            'user_id' => $user->id,
            'body' => $body,
            'created_at' => now(),
        ]);
    }
}
