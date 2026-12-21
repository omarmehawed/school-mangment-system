<?php

declare(strict_types=1);

namespace App\Modules\StudentAffairs\Services;

use App\Models\User;
use App\Modules\SchoolSetup\Models\SchoolProfile;
use App\Modules\StudentAffairs\Enums\CertificateStatus;
use App\Modules\StudentAffairs\Models\BehavioralIncident;
use App\Modules\StudentAffairs\Models\ParentMeeting;
use App\Modules\StudentAffairs\Models\ParentSummons;
use App\Modules\StudentAffairs\Models\StudentAffairsCase;
use App\Modules\StudentAffairs\Models\StudentCertificate;
use App\Modules\StudentAffairs\Models\StudentCertificateTemplate;
use App\Modules\StudentAffairs\Models\StudentRequest;
use App\Modules\StudentAffairs\Models\StudentTransferCase;
use App\Modules\StudentAffairs\Models\StudentWithdrawalCase;
use App\Modules\Students\Enums\EnrollmentStatus;
use App\Modules\Students\Enums\StudentStatus;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use App\Modules\Students\Services\EnrollmentService;
use App\Modules\Students\Services\StudentNumberService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class StudentAffairsService
{
    public function __construct(
        private readonly EnrollmentService $enrollments,
        private readonly StudentNumberService $studentNumbers,
    ) {}

    public function nextNumber(string $prefix, string $modelClass, string $column): string
    {
        $year = now()->format('Y');
        $fullPrefix = "{$prefix}-{$year}-";
        $seq = $modelClass::query()->where($column, 'like', "{$fullPrefix}%")->count() + 1;

        do {
            $candidate = sprintf('%s%04d', $fullPrefix, $seq);
            $seq++;
        } while ($modelClass::query()->where($column, $candidate)->exists());

        return $candidate;
    }

    public function nextCaseNumber(): string
    {
        return $this->nextNumber('CASE', StudentAffairsCase::class, 'case_number');
    }

    public function nextIncidentNumber(): string
    {
        return $this->nextNumber('INC', BehavioralIncident::class, 'incident_number');
    }

    public function nextSummonsNumber(): string
    {
        return $this->nextNumber('SUM', ParentSummons::class, 'summons_number');
    }

    public function nextMeetingNumber(): string
    {
        return $this->nextNumber('MTG', ParentMeeting::class, 'meeting_number');
    }

    public function nextRequestNumber(): string
    {
        return $this->nextNumber('REQ', StudentRequest::class, 'request_number');
    }

    public function nextCertificateNumber(): string
    {
        return $this->nextNumber('CERT', StudentCertificate::class, 'certificate_number');
    }

    public function nextTransferCaseNumber(): string
    {
        return $this->nextNumber('TRF', StudentTransferCase::class, 'case_number');
    }

    public function nextWithdrawalCaseNumber(): string
    {
        return $this->nextNumber('WDL', StudentWithdrawalCase::class, 'case_number');
    }

    /**
     * Delegates transfer execution strictly to Phase 08 EnrollmentService (zero duplicate transfer engine).
     */
    public function approveAndExecuteTransferCase(StudentTransferCase $transferCase, User $actor): StudentTransferCase
    {
        if ($transferCase->phase08_movement_id !== null || in_array($transferCase->administrative_status, ['executed', 'closed'], true)) {
            throw ValidationException::withMessages([
                'administrative_status' => __('This transfer case has already been executed.'),
            ]);
        }

        return DB::transaction(function () use ($transferCase, $actor): StudentTransferCase {
            /** @var StudentEnrollment $enrollment */
            $enrollment = $transferCase->enrollment()->firstOrFail();

            $movement = $this->enrollments->requestTransfer($enrollment, [
                'movement_type' => $transferCase->transfer_type,
                'to_branch_id' => $transferCase->destination_branch_id,
                'to_school_class_id' => $transferCase->destination_school_class_id,
                'effective_date' => now()->toDateString(),
                'reason' => $transferCase->reason,
                'notes' => "Student Affairs Transfer Case {$transferCase->case_number}",
            ], $actor);

            $this->enrollments->approveTransfer($movement, $actor);

            $transferCase->update([
                'phase08_movement_id' => $movement->id,
                'administrative_status' => 'executed',
                'approved_by' => $actor->id,
                'approved_at' => now(),
                'completed_at' => now(),
            ]);

            return $transferCase->refresh();
        });
    }

    /**
     * Completes a withdrawal case by calling Phase 08 enrollment & student status lifecycle (preserves history).
     */
    public function completeWithdrawalCase(StudentWithdrawalCase $withdrawalCase, User $actor): StudentWithdrawalCase
    {
        if (in_array($withdrawalCase->administrative_status, ['completed', 'cancelled'], true)) {
            throw ValidationException::withMessages([
                'administrative_status' => __('This withdrawal case is already finalized.'),
            ]);
        }

        if ($withdrawalCase->clearanceItems()->where('status', 'blocked')->exists()) {
            throw ValidationException::withMessages([
                'clearance' => __('Cannot complete withdrawal while one or more clearance items are blocked.'),
            ]);
        }

        return DB::transaction(function () use ($withdrawalCase, $actor): StudentWithdrawalCase {
            /** @var StudentEnrollment $enrollment */
            $enrollment = $withdrawalCase->enrollment()->firstOrFail();
            /** @var Student $student */
            $student = $withdrawalCase->student()->firstOrFail();

            $effectiveDate = $withdrawalCase->effective_withdrawal_date?->toDateString() ?? now()->toDateString();

            $enrollment->update([
                'enrollment_status' => EnrollmentStatus::Withdrawn,
                'end_date' => $effectiveDate,
                'notes' => trim(($enrollment->notes ? $enrollment->notes.' | ' : '')."Withdrawal Case {$withdrawalCase->case_number}"),
            ]);

            if ($student->status !== StudentStatus::Withdrawn) {
                $this->studentNumbers->changeStatus(
                    $student,
                    StudentStatus::Withdrawn,
                    "Withdrawal Case {$withdrawalCase->case_number}: {$withdrawalCase->withdrawal_reason}",
                    $actor,
                );
            }

            $withdrawalCase->update([
                'administrative_status' => 'completed',
                'approved_by' => $withdrawalCase->approved_by ?? $actor->id,
                'approved_at' => $withdrawalCase->approved_at ?? now(),
                'completed_at' => now(),
            ]);

            return $withdrawalCase->refresh();
        });
    }

    /**
     * Renders and freezes immutable EN/AR certificate snapshots from authoritative Phase 08 data.
     */
    public function issueCertificate(StudentCertificate $certificate, User $actor): StudentCertificate
    {
        if ($certificate->status === CertificateStatus::Issued) {
            return $certificate;
        }

        $certificate->loadMissing([
            'student',
            'enrollment.academicYear',
            'enrollment.branch',
            'enrollment.gradeLevel',
            'enrollment.schoolClass',
            'template',
            'certificateType',
        ]);

        /** @var Student $student */
        $student = $certificate->student;
        $enrollment = $certificate->enrollment;
        $school = SchoolProfile::query()->first();

        /** @var StudentCertificateTemplate|null $template */
        $template = $certificate->template
            ?? StudentCertificateTemplate::query()
                ->where('certificate_type_id', $certificate->certificate_type_id)
                ->where('is_active', true)
                ->orderByDesc('version')
                ->first();

        $academicYear = $enrollment?->academicYear;
        $branch = $enrollment?->branch;
        $gradeLevel = $enrollment?->gradeLevel;
        $schoolClass = $enrollment?->schoolClass;

        $varsEn = [
            '{school_name}' => $school !== null ? $school->name_en : 'School',
            '{student_name}' => $student->fullName('en'),
            '{student_number}' => $student->student_number ?? '—',
            '{academic_year}' => $academicYear !== null ? $academicYear->name_en : '—',
            '{branch}' => $branch !== null ? $branch->name_en : '—',
            '{grade_level}' => $gradeLevel !== null ? $gradeLevel->name_en : '—',
            '{class_name}' => $schoolClass !== null ? $schoolClass->name_en : '—',
            '{issue_date}' => $certificate->issue_date->toDateString(),
            '{certificate_number}' => $certificate->certificate_number,
        ];

        $varsAr = [
            '{school_name}' => $school !== null ? $school->name_ar : 'المدرسة',
            '{student_name}' => $student->fullName('ar'),
            '{student_number}' => $student->student_number ?? '—',
            '{academic_year}' => $academicYear !== null ? $academicYear->name_ar : '—',
            '{branch}' => $branch !== null ? $branch->name_ar : '—',
            '{grade_level}' => $gradeLevel !== null ? $gradeLevel->name_ar : '—',
            '{class_name}' => $schoolClass !== null ? $schoolClass->name_ar : '—',
            '{issue_date}' => $certificate->issue_date->toDateString(),
            '{certificate_number}' => $certificate->certificate_number,
        ];

        $bodyEn = $template !== null ? $template->body_en : 'This certifies that {student_name} ({student_number}) is registered at {school_name} for {academic_year} in {grade_level}.';
        $bodyAr = $template !== null ? $template->body_ar : 'تشهد {school_name} بأن الطالب/ة {student_name} (الرقم الطلابي: {student_number}) مقيد/ة للعام الدراسي {academic_year} في {grade_level}.';

        $certificate->update([
            'template_id' => $template?->id,
            'rendered_snapshot_en' => strtr($bodyEn, $varsEn),
            'rendered_snapshot_ar' => strtr($bodyAr, $varsAr),
            'status' => CertificateStatus::Issued,
            'issued_by' => $actor->id,
        ]);

        return $certificate->refresh();
    }
}
