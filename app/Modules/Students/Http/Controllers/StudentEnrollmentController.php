<?php

declare(strict_types=1);

namespace App\Modules\Students\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Academic\Models\GradeLevel;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\SchoolSetup\Services\AcademicYearContext;
use App\Modules\Students\Enums\EnrollmentStatus;
use App\Modules\Students\Enums\MovementType;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use App\Modules\Students\Models\StudentEnrollmentMovement;
use App\Modules\Students\Services\EnrollmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

final class StudentEnrollmentController extends Controller
{
    public function __construct(
        private readonly EnrollmentService $enrollments,
        private readonly AcademicYearContext $yearContext,
    ) {}

    public function index(Request $request): Response
    {
        /** @var User $actor */
        $actor = $request->user();
        $yearId = $request->has('academic_year_id')
            ? $request->query('academic_year_id')
            : ($this->yearContext->selectedYearId() !== null ? (string) $this->yearContext->selectedYearId() : null);
        $branchId = $request->query('branch_id');
        $classId = $request->query('school_class_id');

        $visibleStudentIds = Student::query()->visibleTo($actor)->pluck('id');

        $enrollments = StudentEnrollment::query()
            ->whereIn('student_id', $visibleStudentIds)
            ->with([
                'student:id,student_number,first_name_en,last_name_en,first_name_ar,last_name_ar,status',
                'academicYear:id,name_en,name_ar',
                'branch:id,name_en,name_ar',
                'gradeLevel:id,name_en,name_ar',
                'schoolClass:id,name_en,name_ar,code,capacity',
            ])
            ->when($yearId !== null && $yearId !== '', static fn ($q) => $q->where('academic_year_id', (int) $yearId))
            ->when($branchId !== null && $branchId !== '', static fn ($q) => $q->where('branch_id', (int) $branchId))
            ->when($classId === 'unassigned', static fn ($q) => $q->whereNull('school_class_id'))
            ->when($classId !== null && $classId !== '' && $classId !== 'unassigned', static fn ($q) => $q->where('school_class_id', (int) $classId))
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $classes = SchoolClass::query()
            ->where('status', 'active')
            ->orderBy('name_en')
            ->get(['id', 'academic_year_id', 'branch_id', 'grade_level_id', 'name_en', 'name_ar', 'code', 'capacity'])
            ->map(static function (SchoolClass $c): array {
                $occupied = StudentEnrollment::query()
                    ->where('school_class_id', $c->id)
                    ->where('enrollment_status', EnrollmentStatus::Active->value)
                    ->count();

                return [
                    'id' => $c->id,
                    'academic_year_id' => $c->academic_year_id,
                    'branch_id' => $c->branch_id,
                    'grade_level_id' => $c->grade_level_id,
                    'name_en' => $c->name_en,
                    'name_ar' => $c->name_ar,
                    'code' => $c->code,
                    'capacity' => $c->capacity,
                    'occupied' => $occupied,
                ];
            });

        $pendingTransfers = StudentEnrollmentMovement::query()
            ->with([
                'enrollment.student:id,student_number,first_name_en,last_name_en,first_name_ar,last_name_ar',
                'fromBranch:id,name_en,name_ar',
                'toBranch:id,name_en,name_ar',
                'fromSchoolClass:id,name_en,name_ar',
                'toSchoolClass:id,name_en,name_ar',
            ])
            ->orderByDesc('id')
            ->limit(30)
            ->get();

        return Inertia::render('students/enrollments', [
            'enrollments' => $enrollments,
            'classes' => $classes,
            'pendingTransfers' => $pendingTransfers,
            'students' => Student::query()->visibleTo($actor)->orderByDesc('id')->limit(200)->get(['id', 'student_number', 'first_name_en', 'last_name_en', 'first_name_ar', 'last_name_ar']),
            'academicYears' => AcademicYear::query()->orderByDesc('start_date')->get(['id', 'name_en', 'name_ar']),
            'branches' => Branch::query()->where('status', 'active')->orderBy('name_en')->get(['id', 'name_en', 'name_ar']),
            'gradeLevels' => GradeLevel::query()->where('status', 'active')->orderBy('display_order')->get(['id', 'name_en', 'name_ar']),
            'canDirectEnroll' => $actor->can('student_enrollments.register_directly'),
            'canApproveTransfers' => $actor->can('student_transfers.approve'),
            'filters' => [
                'academic_year_id' => $yearId ?? '',
                'branch_id' => $branchId ?? '',
                'school_class_id' => $classId ?? '',
            ],
        ]);
    }

    public function directEnroll(Request $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $validated = $request->validate([
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'grade_level_id' => ['required', 'integer', 'exists:grade_levels,id'],
            'start_date' => ['required', 'date'],
            'reason' => ['required', 'string', 'min:3', 'max:500'],
        ]);

        /** @var Student $student */
        $student = Student::query()->findOrFail((int) $validated['student_id']);

        $this->enrollments->directEnroll($student, [
            'academic_year_id' => (int) $validated['academic_year_id'],
            'branch_id' => (int) $validated['branch_id'],
            'grade_level_id' => (int) $validated['grade_level_id'],
            'start_date' => $validated['start_date'],
            'reason' => $validated['reason'],
        ], $actor);

        return back()->with('success', __('Student directly enrolled successfully.'));
    }

    public function placeInClass(Request $request, StudentEnrollment $enrollment): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $validated = $request->validate([
            'school_class_id' => ['required', 'integer', 'exists:school_classes,id'],
            'override_capacity' => ['boolean'],
            'override_reason' => ['nullable', 'string', 'max:500'],
        ]);

        /** @var SchoolClass $class */
        $class = SchoolClass::query()->findOrFail((int) $validated['school_class_id']);
        $this->enrollments->placeInClass(
            $enrollment,
            $class,
            $actor,
            (bool) ($validated['override_capacity'] ?? false),
            $validated['override_reason'] ?? null,
        );

        return back()->with('success', __('Student placed in class successfully.'));
    }

    public function bulkPlaceInClass(Request $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $validated = $request->validate([
            'school_class_id' => ['required', 'integer', 'exists:school_classes,id'],
            'enrollment_ids' => ['required', 'array', 'min:1'],
            'enrollment_ids.*' => ['integer', 'exists:student_enrollments,id'],
        ]);

        /** @var SchoolClass $class */
        $class = SchoolClass::query()->findOrFail((int) $validated['school_class_id']);
        $ids = array_values(array_map(static fn (mixed $id): int => (int) $id, $validated['enrollment_ids']));

        $count = $this->enrollments->bulkPlaceInClass($ids, $class, $actor);

        return back()->with('success', __('Placed :count students into class successfully.', ['count' => $count]));
    }

    public function requestTransfer(Request $request, StudentEnrollment $enrollment): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $validated = $request->validate([
            'movement_type' => ['required', Rule::in(MovementType::values())],
            'to_branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'to_school_class_id' => ['nullable', 'integer', 'exists:school_classes,id'],
            'effective_date' => ['required', 'date'],
            'reason' => ['required', 'string', 'min:3', 'max:500'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->enrollments->requestTransfer($enrollment, [
            'movement_type' => $validated['movement_type'],
            'to_branch_id' => isset($validated['to_branch_id']) ? (int) $validated['to_branch_id'] : null,
            'to_school_class_id' => isset($validated['to_school_class_id']) ? (int) $validated['to_school_class_id'] : null,
            'effective_date' => $validated['effective_date'],
            'reason' => $validated['reason'],
            'notes' => $validated['notes'] ?? null,
        ], $actor);

        return back()->with('success', __('Transfer request submitted for approval.'));
    }

    public function approveTransfer(Request $request, StudentEnrollmentMovement $movement): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $this->enrollments->approveTransfer($movement, $actor);

        return back()->with('success', __('Transfer request approved and applied.'));
    }

    public function rejectTransfer(Request $request, StudentEnrollmentMovement $movement): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:3', 'max:500'],
        ]);

        $this->enrollments->rejectTransfer($movement, $validated['reason'], $actor);

        return back()->with('success', __('Transfer request rejected.'));
    }
}
