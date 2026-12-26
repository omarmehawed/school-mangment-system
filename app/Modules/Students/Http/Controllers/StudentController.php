<?php

declare(strict_types=1);

namespace App\Modules\Students\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Academic\Models\GradeLevel;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\Attendance\Enums\EarlyDepartureStatus;
use App\Modules\Attendance\Enums\SessionType;
use App\Modules\Attendance\Models\AttendanceRecord;
use App\Modules\Attendance\Models\AuthorizedPickup;
use App\Modules\Attendance\Models\EarlyDepartureRequest;
use App\Modules\Learning\Models\LearningSpace;
use App\Modules\Learning\Services\LearningProgressService;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\Students\Enums\StudentDocumentStatus;
use App\Modules\Students\Enums\StudentStatus;
use App\Modules\Students\Models\Guardian;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentDocumentType;
use App\Modules\Students\Models\StudentEmergencyContact;
use App\Modules\Students\Models\StudentGuardian;
use App\Modules\Students\Models\StudentPreviousSchool;
use App\Modules\Students\Services\StudentNumberService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

final class StudentController extends Controller
{
    public function __construct(
        private readonly StudentNumberService $numbers,
    ) {}

    public function index(Request $request): Response
    {
        /** @var User $actor */
        $actor = $request->user();
        $search = trim((string) $request->query('search', ''));
        $status = $request->query('status');
        $branchId = $request->filled('branch_id') ? $request->integer('branch_id') : null;
        $academicYearId = $request->filled('academic_year_id') ? $request->integer('academic_year_id') : null;
        $gradeLevelId = $request->filled('grade_level_id') ? $request->integer('grade_level_id') : null;
        $schoolClassId = $request->filled('school_class_id') ? $request->integer('school_class_id') : null;

        $students = Student::query()
            ->visibleTo($actor)
            ->with(['enrollments' => static fn ($q) => $q->with(['academicYear:id,name_en,name_ar', 'branch:id,name_en,name_ar', 'gradeLevel:id,name_en,name_ar', 'schoolClass:id,name_en,name_ar'])->limit(1)])
            ->when($search !== '', static function ($q) use ($search): void {
                $q->where(static function ($sub) use ($search): void {
                    $sub->where('student_number', 'like', "%{$search}%")
                        ->orWhere('first_name', 'like', "%{$search}%")
                        ->orWhere('father_full_name', 'like', "%{$search}%")
                        ->orWhere('first_name_en', 'like', "%{$search}%")
                        ->orWhere('last_name_en', 'like', "%{$search}%")
                        ->orWhere('first_name_ar', 'like', "%{$search}%")
                        ->orWhere('last_name_ar', 'like', "%{$search}%");
                });
            })
            ->when($status !== null && $status !== '', static fn ($q) => $q->where('status', (string) $status))
            ->when($branchId !== null || $academicYearId !== null || $gradeLevelId !== null || $schoolClassId !== null, static function ($q) use ($branchId, $academicYearId, $gradeLevelId, $schoolClassId): void {
                $q->whereHas('enrollments', static function ($e) use ($branchId, $academicYearId, $gradeLevelId, $schoolClassId): void {
                    if ($branchId !== null) {
                        $e->where('branch_id', $branchId);
                    }
                    if ($academicYearId !== null) {
                        $e->where('academic_year_id', $academicYearId);
                    }
                    if ($gradeLevelId !== null) {
                        $e->where('grade_level_id', $gradeLevelId);
                    }
                    if ($schoolClassId !== null) {
                        $e->where('school_class_id', $schoolClassId);
                    }
                });
            })
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('students/index', [
            'students' => $students,
            'statuses' => StudentStatus::values(),
            'filters' => [
                'search' => $search,
                'status' => $status ?? '',
                'branch_id' => $branchId,
                'academic_year_id' => $academicYearId,
                'grade_level_id' => $gradeLevelId,
                'school_class_id' => $schoolClassId,
            ],
            'options' => [
                'branches' => Branch::query()->orderBy('name_en')->get(['id', 'name_en', 'name_ar']),
                'academicYears' => AcademicYear::query()->orderByDesc('is_current')->orderByDesc('start_date')->get(['id', 'name_en', 'name_ar', 'is_current']),
                'grades' => GradeLevel::query()->orderBy('name_en')->get(['id', 'name_en', 'name_ar']),
                'classes' => SchoolClass::query()
                    ->when($academicYearId !== null, static fn ($q) => $q->where('academic_year_id', $academicYearId))
                    ->when($branchId !== null, static fn ($q) => $q->where('branch_id', $branchId))
                    ->when($gradeLevelId !== null, static fn ($q) => $q->where('grade_level_id', $gradeLevelId))
                    ->orderBy('name_en')
                    ->get(['id', 'name_en', 'name_ar']),
            ],
            'can' => [
                'bulk_update' => $actor->can('students.update') || $actor->isSchoolAdministrator(),
            ],
        ]);
    }

    public function bulkStatus(Request $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $validated = $request->validate([
            'student_ids' => ['required', 'array', 'min:1', 'max:200'],
            'student_ids.*' => ['integer'],
            'status' => ['required', 'string', Rule::in(StudentStatus::values())],
        ]);

        // Strictly enforce fail-closed scope: only students visible to the actor can be updated
        $updated = Student::query()
            ->visibleTo($actor)
            ->whereIn('id', $validated['student_ids'])
            ->update(['status' => $validated['status']]);

        return back()->with('success', __(':count student(s) updated.', ['count' => $updated]));
    }

    public function checkDuplicates(Request $request): JsonResponse
    {
        $matches = $this->numbers->findPotentialDuplicates([
            'first_name_en' => $request->input('first_name_en'),
            'last_name_en' => $request->input('last_name_en'),
            'first_name_ar' => $request->input('first_name_ar'),
            'last_name_ar' => $request->input('last_name_ar'),
            'date_of_birth' => $request->input('date_of_birth'),
            'guardian_phone' => $request->input('guardian_phone'),
        ]);

        return response()->json([
            'matches' => $matches->map(static fn (Student $s): array => [
                'id' => $s->id,
                'student_number' => $s->student_number,
                'first_name_en' => $s->first_name_en,
                'last_name_en' => $s->last_name_en,
                'first_name_ar' => $s->first_name_ar,
                'last_name_ar' => $s->last_name_ar,
                'date_of_birth' => $s->date_of_birth?->toDateString(),
                'status' => $s->status->value,
            ]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $validated = $request->validate([
            'student_number' => ['nullable', 'string', 'max:64', 'unique:students,student_number'],
            'first_name_ar' => ['nullable', 'string', 'max:120', 'required_without:first_name_en'],
            'middle_name_ar' => ['nullable', 'string', 'max:120'],
            'last_name_ar' => ['nullable', 'string', 'max:120'],
            'first_name_en' => ['nullable', 'string', 'max:120', 'required_without:first_name_ar'],
            'middle_name_en' => ['nullable', 'string', 'max:120'],
            'last_name_en' => ['nullable', 'string', 'max:120'],
            'date_of_birth' => ['nullable', 'date'],
            'gender' => ['nullable', Rule::in(['male', 'female'])],
            'nationality' => ['nullable', 'string', 'max:100'],
            'preferred_locale' => ['nullable', Rule::in(['ar', 'en'])],
            'place_of_birth' => ['nullable', 'string', 'max:150'],
            'identification_type' => ['nullable', 'string', 'max:64'],
            'identification_number' => ['nullable', 'string', 'max:100'],
            'primary_phone' => ['nullable', 'string', 'max:40'],
            'personal_email' => ['nullable', 'email', 'max:191'],
            'address' => ['nullable', 'string', 'max:500'],
            'city' => ['nullable', 'string', 'max:120'],
            'country' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $studentNumber = trim((string) ($validated['student_number'] ?? ''));

        $student = Student::query()->create([
            ...$validated,
            'student_number' => $studentNumber !== '' ? $studentNumber : null,
            'preferred_locale' => $validated['preferred_locale'] ?? 'ar',
            'status' => StudentStatus::Prospective,
            'created_by' => $actor->id,
            'updated_by' => $actor->id,
        ]);

        return redirect()->route('students.show', $student)->with('success', __('Student profile created successfully.'));
    }

    public function show(Request $request, Student $student): Response
    {
        /** @var User $actor */
        $actor = $request->user();
        $this->authorize('view', $student);

        $student->load([
            'guardianLinks.guardian',
            'emergencyContacts',
            'previousSchools',
            'admissionApplications.admissionPeriod:id,name_en,name_ar',
            'admissionApplications.requestedGradeLevel:id,name_en,name_ar',
            'documents.documentType:id,name_en,name_ar,code,is_sensitive',
            'enrollments.academicYear:id,name_en,name_ar',
            'enrollments.branch:id,name_en,name_ar',
            'enrollments.gradeLevel:id,name_en,name_ar',
            'enrollments.schoolClass:id,name_en,name_ar,code',
            'enrollments.movements.fromBranch:id,name_en,name_ar',
            'enrollments.movements.toBranch:id,name_en,name_ar',
            'enrollments.movements.fromSchoolClass:id,name_en,name_ar',
            'enrollments.movements.toSchoolClass:id,name_en,name_ar',
            'statusHistories.actor:id,name,username',
        ]);

        $canViewSensitive = $actor->can('students.view_sensitive');
        $canViewMedical = $actor->can('students.view_medical');
        $studentData = $student->toArray();
        $studentData['identification_number_masked'] = $student->identification_number !== null
            ? ($canViewSensitive
                ? $student->identification_number
                : str_repeat('*', max(4, strlen($student->identification_number) - 4)).substr($student->identification_number, -4))
            : null;
        $studentData['medical_summary'] = $canViewMedical
            ? [
                'allergies' => $student->medical_allergies,
                'has_chronic_conditions' => $student->has_chronic_conditions,
                'emergency_notes' => $student->medical_emergency_notes,
            ]
            : null;

        $canViewAttendance = $actor->can('attendance.view');
        $attendanceMonth = $request->string('attendance_month')->toString() ?: now()->format('Y-m');
        $attendanceData = null;
        if ($canViewAttendance) {
            $mStart = Carbon::parse($attendanceMonth.'-01')->startOfMonth();
            $mEnd = $mStart->copy()->endOfMonth();
            $attRecords = AttendanceRecord::query()
                ->with(['session', 'approvedExcuse'])
                ->where('student_id', $student->id)
                ->whereHas('session', static function ($q) use ($mStart, $mEnd): void {
                    $q->where('session_type', SessionType::Daily->value)
                        ->whereDate('session_date', '>=', $mStart->toDateString())
                        ->whereDate('session_date', '<=', $mEnd->toDateString());
                })
                ->orderByDesc('id')
                ->get();

            $leftEarlyDates = EarlyDepartureRequest::query()
                ->where('student_id', $student->id)
                ->where('status', EarlyDepartureStatus::Completed->value)
                ->whereDate('request_date', '>=', $mStart->toDateString())
                ->whereDate('request_date', '<=', $mEnd->toDateString())
                ->pluck('request_date')
                ->map(static fn ($d): string => Carbon::parse($d)->toDateString())
                ->values()
                ->all();

            $pickups = AuthorizedPickup::query()
                ->where('student_id', $student->id)
                ->where('is_active', true)
                ->orderBy('full_name')
                ->get(['id', 'full_name', 'relationship', 'phone', 'is_verified']);

            $attendanceData = [
                'month' => $attendanceMonth,
                'records' => $attRecords,
                'left_early_dates' => $leftEarlyDates,
                'authorized_pickups' => $pickups,
                'can_manage_pickups' => $actor->can('attendance.pickups.manage'),
            ];
        }

        $learningData = null;
        if (($actor->can('learning_progress.view_student') || $actor->can('learning_progress.view')) && Schema::hasTable('learning_spaces')) {
            $activeEnr = $student->enrollments->firstWhere('enrollment_status', 'active');
            $subjectsProgress = [];
            if ($activeEnr !== null) {
                $progService = app(LearningProgressService::class);
                $spaces = LearningSpace::query()
                    ->with('subject')
                    ->where('school_class_id', $activeEnr->school_class_id)
                    ->where('academic_year_id', $activeEnr->academic_year_id)
                    ->where('status', 'active')
                    ->get();
                foreach ($spaces as $sp) {
                    $subjectsProgress[] = [
                        'space_id' => $sp->id,
                        'subject_name_en' => $sp->subject->name_en ?? '',
                        'subject_name_ar' => $sp->subject->name_ar ?? '',
                        'progress' => $progService->spaceProgressForStudent($sp, $student),
                    ];
                }
            }
            $learningData = [
                'subjects' => $subjectsProgress,
            ];
        }

        return Inertia::render('students/show', [
            'student' => $studentData,
            'attendanceData' => $attendanceData,
            'learningData' => $learningData,
            'allowedTransitions' => array_map(static fn (StudentStatus $s): string => $s->value, $student->status->allowedTransitions()),
            'guardians' => Guardian::query()->orderBy('first_name_en')->limit(200)->get(['id', 'first_name_en', 'last_name_en', 'first_name_ar', 'last_name_ar', 'primary_phone']),
            'documentTypes' => StudentDocumentType::query()->where('status', 'active')->orderBy('name_en')->get(['id', 'name_en', 'name_ar', 'code', 'requires_expiry_date', 'is_sensitive']),
            'documentStatuses' => StudentDocumentStatus::values(),
            'academicYears' => AcademicYear::query()->orderByDesc('start_date')->get(['id', 'name_en', 'name_ar']),
            'branches' => Branch::query()->where('status', 'active')->orderBy('name_en')->get(['id', 'name_en', 'name_ar']),
            'gradeLevels' => GradeLevel::query()->where('status', 'active')->orderBy('display_order')->get(['id', 'name_en', 'name_ar']),
            'classes' => SchoolClass::query()->where('status', 'active')->orderBy('name_en')->get(['id', 'academic_year_id', 'branch_id', 'grade_level_id', 'name_en', 'name_ar', 'code', 'capacity']),
            'canDirectEnroll' => $actor->can('student_enrollments.register_directly'),
        ]);
    }

    public function update(Request $request, Student $student): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $this->authorize('update', $student);

        $validated = $request->validate([
            'first_name_ar' => ['nullable', 'string', 'max:120', 'required_without:first_name_en'],
            'middle_name_ar' => ['nullable', 'string', 'max:120'],
            'last_name_ar' => ['nullable', 'string', 'max:120'],
            'first_name_en' => ['nullable', 'string', 'max:120', 'required_without:first_name_ar'],
            'middle_name_en' => ['nullable', 'string', 'max:120'],
            'last_name_en' => ['nullable', 'string', 'max:120'],
            'date_of_birth' => ['nullable', 'date'],
            'gender' => ['nullable', Rule::in(['male', 'female'])],
            'nationality' => ['nullable', 'string', 'max:100'],
            'preferred_locale' => ['nullable', Rule::in(['ar', 'en'])],
            'identification_type' => ['nullable', 'string', 'max:64'],
            'identification_number' => ['nullable', 'string', 'max:100'],
            'primary_phone' => ['nullable', 'string', 'max:40'],
            'personal_email' => ['nullable', 'email', 'max:191'],
            'address' => ['nullable', 'string', 'max:500'],
            'city' => ['nullable', 'string', 'max:120'],
            'country' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        if (($validated['identification_number'] ?? '') === '') {
            unset($validated['identification_number']);
        }

        $student->update([
            ...$validated,
            'updated_by' => $actor->id,
        ]);

        return back()->with('success', __('Student profile updated successfully.'));
    }

    public function changeStatus(Request $request, Student $student): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $this->authorize('update', $student);

        $validated = $request->validate([
            'status' => ['required', Rule::in(StudentStatus::values())],
            'reason' => ['required', 'string', 'min:3', 'max:500'],
        ]);

        $this->numbers->changeStatus($student, StudentStatus::from($validated['status']), $validated['reason'], $actor);

        return back()->with('success', __('Student status updated successfully.'));
    }

    public function attachGuardian(Request $request, Student $student): RedirectResponse
    {
        $this->authorize('view', $student);

        $validated = $request->validate([
            'guardian_id' => ['required', 'integer', 'exists:guardians,id'],
            'relationship_type' => ['required', 'string', 'max:64'],
            'is_primary_contact' => ['boolean'],
            'has_legal_custody' => ['boolean'],
            'can_receive_school_communications' => ['boolean'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $duplicate = StudentGuardian::query()
            ->where('student_id', $student->id)
            ->where('guardian_id', (int) $validated['guardian_id'])
            ->whereNull('effective_to')
            ->exists();

        if ($duplicate) {
            return back()->withErrors(['guardian_id' => __('This guardian is already actively linked to the student.')]);
        }

        StudentGuardian::query()->create([
            'student_id' => $student->id,
            'guardian_id' => (int) $validated['guardian_id'],
            'relationship_type' => $validated['relationship_type'],
            'is_primary_contact' => (bool) ($validated['is_primary_contact'] ?? false),
            'has_legal_custody' => (bool) ($validated['has_legal_custody'] ?? true),
            'can_receive_school_communications' => (bool) ($validated['can_receive_school_communications'] ?? true),
            'effective_from' => now()->toDateString(),
            'notes' => $validated['notes'] ?? null,
        ]);

        return back()->with('success', __('Guardian linked to student successfully.'));
    }

    public function endGuardianLink(Request $request, StudentGuardian $link): RedirectResponse
    {
        /** @var Student $student */
        $student = $link->student()->firstOrFail();
        $this->authorize('view', $student);

        $link->update(['effective_to' => now()->toDateString()]);

        return back()->with('success', __('Guardian relationship ended cleanly (history preserved).'));
    }

    public function storeEmergencyContact(Request $request, Student $student): RedirectResponse
    {
        $this->authorize('view', $student);

        $validated = $request->validate([
            'guardian_id' => ['nullable', 'integer', 'exists:guardians,id'],
            'contact_name' => ['required', 'string', 'max:191'],
            'relationship' => ['required', 'string', 'max:80'],
            'primary_phone' => ['required', 'string', 'max:40'],
            'secondary_phone' => ['nullable', 'string', 'max:40'],
            'priority_order' => ['nullable', 'integer', 'min:1', 'max:99'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $student->emergencyContacts()->create([
            ...$validated,
            'priority_order' => $validated['priority_order'] ?? ($student->emergencyContacts()->count() + 1),
            'status' => 'active',
        ]);

        return back()->with('success', __('Emergency contact added successfully.'));
    }

    public function archiveEmergencyContact(Request $request, StudentEmergencyContact $contact): RedirectResponse
    {
        /** @var Student $student */
        $student = $contact->student()->firstOrFail();
        $this->authorize('view', $student);

        $contact->update(['status' => 'archived']);

        return back()->with('success', __('Emergency contact archived.'));
    }

    public function storePreviousSchool(Request $request, Student $student): RedirectResponse
    {
        $this->authorize('view', $student);

        $validated = $request->validate([
            'school_name' => ['required', 'string', 'max:191'],
            'school_type' => ['nullable', 'string', 'max:64'],
            'country' => ['nullable', 'string', 'max:100'],
            'city' => ['nullable', 'string', 'max:120'],
            'last_stage_name' => ['nullable', 'string', 'max:120'],
            'last_grade_name' => ['nullable', 'string', 'max:120'],
            'last_academic_year' => ['nullable', 'string', 'max:64'],
            'leaving_date' => ['nullable', 'date'],
            'leaving_reason' => ['nullable', 'string', 'max:255'],
            'previous_education_system' => ['nullable', 'string', 'max:120'],
            'transfer_certificate_reference' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $student->previousSchools()->create($validated);

        return back()->with('success', __('Previous school record added successfully.'));
    }

    public function destroyPreviousSchool(Request $request, StudentPreviousSchool $previousSchool): RedirectResponse
    {
        /** @var Student $student */
        $student = $previousSchool->student()->firstOrFail();
        $this->authorize('view', $student);

        $previousSchool->delete();

        return back()->with('success', __('Previous school record removed.'));
    }
}
