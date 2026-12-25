<?php

declare(strict_types=1);

namespace App\Modules\Finance\Contracts;

use App\Modules\Finance\Models\Charge;

/**
 * D13 Chargeable Item Contract & D14 Optional-Module Pass-Through.
 *
 * Other modules (Admissions, Transport, Activities, Library, Exams, etc.) call this contract
 * to create idempotent financial charges without coupling to Finance internals.
 */
interface FinanceChargeContract
{
    /**
     * Checks whether the optional Finance module is currently enabled.
     */
    public function isFinanceEnabled(?int $branchId = null): bool;

    /**
     * Creates (or returns existing idempotent) Charge for a chargeable event.
     *
     * Returns null when:
     * - The optional `finance` module is disabled (D14 pass-through), OR
     * - The resolved price is `0.00` (free item skip).
     *
     * @param  array<string, mixed>  $context  Optional keys: academic_year_id, branch_id, educational_stage_id,
     *                                         grade_level_id, student_enrollment_id, quantity, unit_amount,
     *                                         currency_code, due_date, effective_date, created_by,
     *                                         description_en, description_ar, study_system, student_category_code
     */
    public function createCharge(
        string $sourceType,
        string $sourceId,
        ?int $studentId,
        ?int $guardianId,
        int $billableItemId,
        array $context = [],
    ): ?Charge;
}
