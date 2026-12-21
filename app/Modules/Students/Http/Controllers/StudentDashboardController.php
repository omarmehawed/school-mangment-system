<?php

declare(strict_types=1);

namespace App\Modules\Students\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Academic\Models\GradeLevel;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\Students\Enums\AdmissionApplicationStatus;
use App\Modules\Students\Enums\EnrollmentStatus;
use App\Modules\Students\Enums\StudentStatus;
use App\Modules\Students\Models\AdmissionApplication;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class StudentDashboardController extends Controller
{
    public function index(Request $request): Response
    {
        /** @var User $actor */
        $actor = $request->user();
        $yearId = $request->query('academic_year_id');
        $branchId = $request->query('branch_id');

        $visibleStudents = Student::query()->visibleTo($actor);
        $visibleIds = (clone $visibleStudents)->pluck('id');

        $appQuery = AdmissionApplication::query()
            ->whereIn('student_id', $visibleIds)
            ->when($yearId !== null && $yearId !== '', static fn ($q) => $q->where('academic_year_id', (int) $yearId))
            ->when($branchId !== null && $branchId !== '', static fn ($q) => $q->where('branch_id', (int) $branchId));

        $enrollQuery = StudentEnrollment::query()
            ->whereIn('student_id', $visibleIds)
            ->when($yearId !== null && $yearId !== '', static fn ($q) => $q->where('academic_year_id', (int) $yearId))
            ->when($branchId !== null && $branchId !== '', static fn ($q) => $q->where('branch_id', (int) $branchId));

        $metrics = [
            'total_students' => $visibleIds->count(),
            'active_students' => (clone $visibleStudents)->where('status', StudentStatus::Active->value)->count(),
            'prospective_students' => (clone $visibleStudents)->where('status', StudentStatus::Prospective->value)->count(),
            'new_admissions' => (clone $appQuery)->count(),
            'pending_applications' => (clone $appQuery)->whereIn('status', [
                AdmissionApplicationStatus::Submitted->value,
                AdmissionApplicationStatus::UnderReview->value,
                AdmissionApplicationStatus::PendingDocuments->value,
            ])->count(),
            'accepted_applications' => (clone $appQuery)->where('status', AdmissionApplicationStatus::Accepted->value)->count(),
            'rejected_applications' => (clone $appQuery)->where('status', AdmissionApplicationStatus::Rejected->value)->count(),
            'active_enrollments' => (clone $enrollQuery)->where('enrollment_status', EnrollmentStatus::Active->value)->count(),
            'unassigned_students' => (clone $enrollQuery)
                ->where('enrollment_status', EnrollmentStatus::Active->value)
                ->whereNull('school_class_id')
                ->count(),
        ];

        $byBranch = Branch::query()
            ->orderBy('name_en')
            ->get(['id', 'name_en', 'name_ar', 'code'])
            ->map(static function (Branch $branch) use ($enrollQuery): array {
                return [
                    'id' => $branch->id,
                    'name_en' => $branch->name_en,
                    'name_ar' => $branch->name_ar,
                    'count' => (clone $enrollQuery)
                        ->where('enrollment_status', EnrollmentStatus::Active->value)
                        ->where('branch_id', $branch->id)
                        ->count(),
                ];
            });

        $byGrade = GradeLevel::query()
            ->orderBy('display_order')
            ->get(['id', 'name_en', 'name_ar', 'code'])
            ->map(static function (GradeLevel $grade) use ($enrollQuery): array {
                return [
                    'id' => $grade->id,
                    'name_en' => $grade->name_en,
                    'name_ar' => $grade->name_ar,
                    'count' => (clone $enrollQuery)
                        ->where('enrollment_status', EnrollmentStatus::Active->value)
                        ->where('grade_level_id', $grade->id)
                        ->count(),
                ];
            });

        return Inertia::render('students/dashboard', [
            'metrics' => $metrics,
            'byBranch' => $byBranch,
            'byGrade' => $byGrade,
            'academicYears' => AcademicYear::query()->orderByDesc('start_date')->get(['id', 'name_en', 'name_ar', 'is_current']),
            'branches' => Branch::query()->orderBy('name_en')->get(['id', 'name_en', 'name_ar']),
            'filters' => [
                'academic_year_id' => $yearId ?? '',
                'branch_id' => $branchId ?? '',
            ],
        ]);
    }
}
