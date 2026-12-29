<?php

declare(strict_types=1);

namespace App\Modules\Finance\Services;

use App\Modules\Finance\Enums\InvoiceStatus;
use App\Modules\Finance\Models\Invoice;
use App\Modules\Finance\Models\SchoolOtherFee;
use App\Modules\Students\Enums\EnrollmentStatus;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;

/**
 * P0-5: Single server-side eligibility checker for optional school fees.
 * Used both when listing optional fees in the Parent Portal and when initiating checkout.
 */
final class OptionalFeeEligibilityService
{
    public function isEligible(SchoolOtherFee $fee, Student $student): bool
    {
        return $this->ineligibilityReason($fee, $student) === null;
    }

    public function ineligibilityReason(SchoolOtherFee $fee, Student $student): ?string
    {
        if ($fee->trashed()) {
            return 'This optional fee is no longer available.';
        }

        if ($fee->obligation_type !== SchoolOtherFee::OBLIGATION_OPTIONAL) {
            return 'Only optional fees can be purchased through optional fee checkout.';
        }

        if ($fee->isExpired()) {
            return 'This optional fee has expired.';
        }

        $enrollment = StudentEnrollment::query()
            ->where('student_id', $student->id)
            ->where('academic_year_id', $fee->academic_year_id)
            ->where('enrollment_status', EnrollmentStatus::Active->value)
            ->orderByDesc('id')
            ->first();

        if ($enrollment === null) {
            return 'Student is not actively enrolled in the academic year for this fee.';
        }

        if ($fee->branch_id !== null && (int) $enrollment->branch_id !== (int) $fee->branch_id) {
            return 'This optional fee is not available for the student\'s branch.';
        }

        $targetIds = array_map('intval', is_array($fee->target_ids) ? $fee->target_ids : []);

        if ($fee->target_scope === 'specific_students') {
            if (! in_array($student->id, $targetIds, true)) {
                return 'This optional fee is not assigned to this student.';
            }
        } elseif ($fee->target_scope === 'specific_grades') {
            if (! in_array((int) $enrollment->grade_level_id, $targetIds, true)) {
                return 'This optional fee is not available for the student\'s grade level.';
            }
        } elseif ($fee->target_scope !== 'all_grades') {
            return 'This optional fee has an unrecognized target scope.';
        }

        $alreadyPaid = Invoice::query()
            ->where('school_other_fee_id', $fee->id)
            ->where('student_id', $student->id)
            ->where('status', InvoiceStatus::Paid->value)
            ->exists();

        if ($alreadyPaid) {
            return 'This optional fee has already been paid.';
        }

        return null;
    }
}
