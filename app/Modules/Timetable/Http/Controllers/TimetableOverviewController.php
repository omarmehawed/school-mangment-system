<?php

declare(strict_types=1);

namespace App\Modules\Timetable\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Academic\Enums\RecordStatus;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\Staff\Models\TeachingAssignment;
use App\Modules\Timetable\Enums\ChangeRequestStatus;
use App\Modules\Timetable\Enums\TimetableVersionStatus;
use App\Modules\Timetable\Models\ClassSubjectRequirement;
use App\Modules\Timetable\Models\TimetableChangeLog;
use App\Modules\Timetable\Models\TimetableChangeRequest;
use App\Modules\Timetable\Models\TimetableVersion;
use App\Modules\Timetable\Services\TimetableValidationService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class TimetableOverviewController extends Controller
{
    public function __construct(
        private readonly TimetableValidationService $validationService,
    ) {}

    public function index(Request $request): Response
    {
        $branches = Branch::query()->where('status', 'active')->orderByDesc('is_default')->orderBy('name_en')->get(['id', 'name_en', 'name_ar', 'is_default']);
        $academicYears = AcademicYear::query()->orderByDesc('is_current')->orderByDesc('start_date')->get(['id', 'name_en', 'name_ar', 'is_current']);

        $selectedBranchId = $request->integer('branch_id') ?: ($branches->first()?->id ?? 0);
        $selectedYearId = $request->integer('academic_year_id') ?: ($academicYears->first()?->id ?? 0);

        $latestVersion = TimetableVersion::query()
            ->with(['branch', 'academicYear', 'academicTerm', 'template'])
            ->when($selectedBranchId > 0, fn ($q) => $q->where('branch_id', $selectedBranchId))
            ->when($selectedYearId > 0, fn ($q) => $q->where('academic_year_id', $selectedYearId))
            ->orderByDesc('id')
            ->first();

        $publishedVersion = TimetableVersion::query()
            ->with(['branch', 'academicYear', 'academicTerm'])
            ->when($selectedBranchId > 0, fn ($q) => $q->where('branch_id', $selectedBranchId))
            ->when($selectedYearId > 0, fn ($q) => $q->where('academic_year_id', $selectedYearId))
            ->where('status', TimetableVersionStatus::Published->value)
            ->orderByDesc('published_at')
            ->first();

        $validation = $latestVersion ? $this->validationService->validate($latestVersion) : null;

        $activeClassesCount = SchoolClass::query()
            ->when($selectedBranchId > 0, fn ($q) => $q->where('branch_id', $selectedBranchId))
            ->when($selectedYearId > 0, fn ($q) => $q->where('academic_year_id', $selectedYearId))
            ->where('status', RecordStatus::Active->value)
            ->count();

        $totalRequirements = ClassSubjectRequirement::query()
            ->whereHas('schoolClass', function ($q) use ($selectedBranchId, $selectedYearId): void {
                $q->when($selectedBranchId > 0, fn ($sq) => $sq->where('branch_id', $selectedBranchId))
                    ->when($selectedYearId > 0, fn ($sq) => $sq->where('academic_year_id', $selectedYearId))
                    ->where('status', RecordStatus::Active->value);
            })
            ->where('status', 'active')
            ->count();

        $allocatedTeachersCount = TeachingAssignment::query()
            ->when($selectedYearId > 0, fn ($q) => $q->where('academic_year_id', $selectedYearId))
            ->where('is_active', true)
            ->distinct('teacher_profile_id')
            ->count('teacher_profile_id');

        $allocatedAssignmentsCount = TeachingAssignment::query()
            ->when($selectedYearId > 0, fn ($q) => $q->where('academic_year_id', $selectedYearId))
            ->where('is_active', true)
            ->count();

        $teacherConflictsCount = $validation
            ? collect($validation['hard_conflicts'])->filter(fn ($c) => str_starts_with((string) $c['code'], 'teacher_'))->count()
            : 0;
        $roomConflictsCount = $validation
            ? collect($validation['hard_conflicts'])->filter(fn ($c) => str_starts_with((string) $c['code'], 'classroom_'))->count()
            : 0;

        $completedClasses = $validation
            ? ($validation['total_classes_count'] - $validation['incomplete_classes_count'])
            : 0;

        $pendingChangeRequestsCount = TimetableChangeRequest::query()
            ->where('status', ChangeRequestStatus::Pending->value)
            ->count();

        $recentChanges = TimetableChangeLog::query()
            ->with(['actor:id,name', 'version:id,name_en,name_ar,version_number'])
            ->orderByDesc('id')
            ->limit(10)
            ->get();

        return Inertia::render('timetable/overview', [
            'branches' => $branches,
            'academicYears' => $academicYears,
            'filters' => [
                'branch_id' => $selectedBranchId ?: null,
                'academic_year_id' => $selectedYearId ?: null,
            ],
            'kpis' => [
                'classes_needing_timetable' => $activeClassesCount,
                'completed_classes' => $completedClasses,
                'incomplete_classes' => max(0, $activeClassesCount - $completedClasses),
                'allocated_teachers' => $allocatedTeachersCount,
                'allocated_assignments' => $allocatedAssignmentsCount,
                'total_requirements' => $totalRequirements,
                'scheduled_periods' => $validation['total_filled_slots'] ?? 0,
                'remaining_periods' => $validation['missing_cells_count'] ?? 0,
                'total_required_slots' => $validation['total_required_slots'] ?? 0,
                'teacher_conflicts' => $teacherConflictsCount,
                'classroom_conflicts' => $roomConflictsCount,
                'pending_change_requests' => $pendingChangeRequestsCount,
            ],
            'latestVersion' => $latestVersion,
            'publishedVersion' => $publishedVersion,
            'classesSummary' => $validation['classes_summary'] ?? [],
            'recentChanges' => $recentChanges,
        ]);
    }
}
