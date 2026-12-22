<?php

declare(strict_types=1);

namespace App\Modules\SchoolSetup\Services;

use App\Modules\SchoolSetup\Enums\AcademicYearStatus;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\SchoolProfile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Session;

/**
 * Centralized Global Academic Year View Context.
 *
 * Strictly separates "Viewing Academic Year" (session-scoped browsing context)
 * from "Current Academic Year" (school-level is_current flag).
 */
final class AcademicYearContext
{
    public const SESSION_KEY = 'selected_academic_year_id';

    public function currentYear(): ?AcademicYear
    {
        if (! Schema::hasTable('academic_years')) {
            return null;
        }

        $schoolId = SchoolProfile::query()->where('singleton_key', 1)->value('id');
        if ($schoolId === null) {
            return null;
        }

        return AcademicYear::query()
            ->where('school_profile_id', $schoolId)
            ->orderByDesc('is_current')
            ->orderByDesc('start_date')
            ->first();
    }

    /**
     * Resolve the active Academic Year for the current session (falls back to current year).
     * Always validates that the selected year belongs to this school's own academic years.
     */
    public function selectedYear(): ?AcademicYear
    {
        if (! Schema::hasTable('academic_years')) {
            return null;
        }

        $schoolId = SchoolProfile::query()->where('singleton_key', 1)->value('id');
        if ($schoolId === null) {
            return null;
        }

        $selectedId = Session::get(self::SESSION_KEY);
        if (is_numeric($selectedId)) {
            $year = AcademicYear::query()
                ->where('school_profile_id', $schoolId)
                ->where('id', (int) $selectedId)
                ->first();

            if ($year !== null) {
                return $year;
            }

            // Invalid or cross-school ID: purge from session safely
            Session::forget(self::SESSION_KEY);
        }

        return $this->currentYear();
    }

    public function selectedYearId(): ?int
    {
        return $this->selectedYear()?->id;
    }

    /**
     * Switch the viewing context in session ONLY (never modifies is_current or status).
     */
    public function setSelectedYear(AcademicYear $academicYear): void
    {
        $schoolId = SchoolProfile::query()->where('singleton_key', 1)->value('id');
        if ($schoolId === null || (int) $academicYear->school_profile_id !== (int) $schoolId) {
            abort(403, 'Academic year does not belong to this school.');
        }

        Session::put(self::SESSION_KEY, $academicYear->id);
    }

    public function resetToCurrent(): void
    {
        Session::forget(self::SESSION_KEY);
    }

    public function isViewingDifferentYear(): bool
    {
        $selected = $this->selectedYear();
        $current = $this->currentYear();

        return $selected !== null && $current !== null && $selected->id !== $current->id;
    }

    public function isHistoricalReadOnly(): bool
    {
        $selected = $this->selectedYear();
        if ($selected === null) {
            return false;
        }

        return in_array($selected->status, [AcademicYearStatus::Closed, AcademicYearStatus::Archived], true);
    }

    /** @return array<string, mixed>|null */
    public function toInertiaProp(): ?array
    {
        if (! Schema::hasTable('academic_years')) {
            return null;
        }

        $selected = $this->selectedYear();
        $current = $this->currentYear();
        if ($selected === null) {
            return null;
        }

        $isViewingDifferent = $current !== null && $selected->id !== $current->id;
        $isReadOnly = in_array($selected->status, [AcademicYearStatus::Closed, AcademicYearStatus::Archived], true);

        return [
            'selected' => [
                'id' => $selected->id,
                'code' => $selected->code,
                'name_en' => $selected->name_en,
                'name_ar' => $selected->name_ar,
                'status' => $selected->status->value,
                'is_current' => $selected->is_current,
            ],
            'current' => $current !== null ? [
                'id' => $current->id,
                'code' => $current->code,
                'name_en' => $current->name_en,
                'name_ar' => $current->name_ar,
            ] : null,
            'is_viewing_different' => $isViewingDifferent,
            'is_read_only' => $isReadOnly,
            'is_historical_read_only' => $isReadOnly,
        ];
    }
}
