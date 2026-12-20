<?php

declare(strict_types=1);

namespace App\Modules\Academic\Services;

use App\Modules\Academic\Models\BranchGradeLevel;
use App\Modules\Academic\Models\GradeLevel;
use App\Modules\Academic\Models\SchoolClass;
use App\Shared\Exceptions\BusinessRuleViolationException;

final class AcademicIntegrityService
{
    public function assertGradeAvailableAtBranch(int $branchId, int $gradeLevelId): void
    {
        $available = BranchGradeLevel::query()
            ->where('branch_id', $branchId)
            ->where('grade_level_id', $gradeLevelId)
            ->where('is_available', true)
            ->exists();

        if (! $available) {
            throw new BusinessRuleViolationException(
                message: 'The selected grade level is not available at the chosen branch.',
                errorCode: 'GRADE_UNAVAILABLE_AT_BRANCH',
            );
        }
    }

    /**
     * Build a preview of bulk-generated academic classes and detect existing duplicates.
     *
     * @param  list<string>  $sections
     * @return list<array{name_en: string, name_ar: string, code: string, section_name: string, capacity: int, exists: bool}>
     */
    public function previewBulkClasses(
        int $academicYearId,
        int $branchId,
        GradeLevel $gradeLevel,
        array $sections,
        int $capacity,
    ): array {
        $existingCodes = SchoolClass::query()
            ->where('academic_year_id', $academicYearId)
            ->where('branch_id', $branchId)
            ->pluck('code')
            ->all();

        $preview = [];
        foreach ($sections as $rawSection) {
            $section = strtoupper(trim($rawSection));
            if ($section === '') {
                continue;
            }
            $code = strtoupper($gradeLevel->code).'-'.$section;
            $preview[] = [
                'name_en' => "{$gradeLevel->name_en} - {$section}",
                'name_ar' => "{$gradeLevel->name_ar} - {$section}",
                'code' => $code,
                'section_name' => $section,
                'capacity' => $capacity,
                'exists' => in_array($code, $existingCodes, true),
            ];
        }

        return $preview;
    }
}
