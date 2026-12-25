<?php

declare(strict_types=1);

namespace App\Modules\Results\Services;

use App\Models\User;
use App\Modules\Results\Models\AnnualResult;
use App\Modules\Results\Models\GradeAppeal;
use App\Modules\Results\Models\IssuedAcademicDocument;
use App\Modules\Results\Models\SubjectResult;
use App\Modules\Results\Models\TermResult;
use App\Modules\Results\Notifications\AcademicDocumentReadyNotification;
use App\Modules\Results\Notifications\GradeAppealDecidedNotification;
use App\Modules\Results\Notifications\ResultsPublishedNotification;
use App\Modules\Students\Models\Student;
use Illuminate\Notifications\Notification;

/**
 * Dispatches database notifications for Results, Appeals, and Academic Documents
 * to students and guardians with `can_receive_school_communications = true`.
 */
final class ResultNotificationService
{
    public function notifyResultPublished(SubjectResult|TermResult|AnnualResult $result): int
    {
        $result->loadMissing(['student']);
        if ($result->student === null) {
            return 0;
        }

        $type = match (true) {
            $result instanceof SubjectResult => 'subject',
            $result instanceof TermResult => 'term',
            default => 'annual',
        };

        $titleEn = match ($type) {
            'subject' => 'Subject Result Published',
            'term' => 'Term Result Published',
            default => 'Annual Result Published',
        };

        $titleAr = match ($type) {
            'subject' => 'تم نشر نتيجة المادة',
            'term' => 'تم نشر نتيجة الفصل الدراسي',
            default => 'تم نشر النتيجة السنوية',
        };

        $percentage = (string) $result->percentage;
        $grade = $result->grade_label ?? '';

        $bodyEn = trim("Official {$type} result is now published ({$percentage}%".($grade !== '' ? ", Grade: {$grade}" : '').').');
        $bodyAr = trim("تم نشر النتيجة الرسمية ({$percentage}%".($grade !== '' ? "، التقدير: {$grade}" : '').').');

        return $this->notifyStudentAndGuardians(
            $result->student,
            new ResultsPublishedNotification($titleEn, $titleAr, $bodyEn, $bodyAr, [
                'result_type' => $type,
                'result_id' => $result->id,
                'student_id' => $result->student_id,
                'percentage' => (float) $result->percentage,
                'grade_label' => $result->grade_label,
                'passed' => $result->passed,
            ]),
        );
    }

    public function notifyGradeAppealDecided(GradeAppeal $appeal): int
    {
        $appeal->loadMissing(['student', 'subjectResult.subject']);
        if ($appeal->student === null) {
            return 0;
        }

        $statusVal = $appeal->status->value;
        $subjectEn = $appeal->subjectResult->subject->name_en;
        $subjectAr = $appeal->subjectResult->subject->name_ar;

        $titleEn = "Grade Appeal {$statusVal}: {$subjectEn}";
        $titleAr = $statusVal === 'approved'
            ? "تم قبول تظلم الدرجة: {$subjectAr}"
            : "تم رفض تظلم الدرجة: {$subjectAr}";

        $bodyEn = "Your grade appeal for {$subjectEn} has been {$statusVal}."
            .($appeal->decision_note !== null ? " Note: {$appeal->decision_note}" : '');
        $bodyAr = ($statusVal === 'approved'
            ? "تم قبول تظلم الدرجة لمادة {$subjectAr}."
            : "تم رفض تظلم الدرجة لمادة {$subjectAr}.")
            .($appeal->decision_note !== null ? " ملاحظة: {$appeal->decision_note}" : '');

        return $this->notifyStudentAndGuardians(
            $appeal->student,
            new GradeAppealDecidedNotification($titleEn, $titleAr, $bodyEn, $bodyAr, [
                'appeal_id' => $appeal->id,
                'subject_result_id' => $appeal->subject_result_id,
                'status' => $statusVal,
                'adjusted_score' => $appeal->adjusted_score !== null ? (float) $appeal->adjusted_score : null,
            ]),
        );
    }

    public function notifyAcademicDocumentReady(IssuedAcademicDocument $document): int
    {
        $document->loadMissing(['student']);
        if ($document->student === null) {
            return 0;
        }

        $docType = $document->document_type->value;
        $titleEn = "Academic Document Ready: {$document->document_number}";
        $titleAr = "المستند الأكاديمي جاهز: {$document->document_number}";
        $bodyEn = "Document ({$docType}) #{$document->document_number} has been issued and is ready.";
        $bodyAr = "تم إصدار المستند الأكاديمي رقم {$document->document_number} وهو جاهز للتحميل.";

        return $this->notifyStudentAndGuardians(
            $document->student,
            new AcademicDocumentReadyNotification($titleEn, $titleAr, $bodyEn, $bodyAr, [
                'document_id' => $document->id,
                'document_number' => $document->document_number,
                'document_type' => $docType,
            ]),
        );
    }

    private function notifyStudentAndGuardians(Student $student, Notification $notification): int
    {
        $notified = 0;

        /** @var int|null $studentUserId */
        $studentUserId = $student->getAttribute('user_id');
        if ($studentUserId !== null) {
            $studentUser = User::query()->find($studentUserId);
            if ($studentUser !== null) {
                $studentUser->notify($notification);
                $notified++;
            }
        }

        $guardians = $student->guardians()
            ->wherePivot('can_receive_school_communications', true)
            ->whereNotNull('user_id')
            ->get();

        foreach ($guardians as $guardian) {
            /** @var int|null $guardianUserId */
            $guardianUserId = $guardian->getAttribute('user_id');
            if ($guardianUserId === null) {
                continue;
            }
            $guardianUser = User::query()->find($guardianUserId);
            if ($guardianUser !== null) {
                $guardianUser->notify($notification);
                $notified++;
            }
        }

        return $notified;
    }
}
