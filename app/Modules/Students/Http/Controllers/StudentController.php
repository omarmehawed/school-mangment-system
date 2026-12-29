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
use App\Modules\Auth\Contracts\BranchContext;
use App\Modules\Finance\Models\BillableCategory;
use App\Modules\Finance\Models\ChargeDiscount;
use App\Modules\Finance\Models\InstallmentPlan;
use App\Modules\Finance\Models\Invoice;
use App\Modules\Finance\Models\PaymentTransaction;
use App\Modules\Finance\Models\StudentFinancialAccount;
use App\Modules\Finance\Support\FinanceCurrency;
use App\Modules\Learning\Models\LearningSpace;
use App\Modules\Learning\Services\LearningProgressService;
use App\Modules\Results\Models\StudentSubjectResult;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\SchoolSetup\Services\AcademicYearContext;
use App\Modules\StudentAffairs\Models\BehavioralIncident;
use App\Modules\Students\Enums\StudentDocumentStatus;
use App\Modules\Students\Enums\StudentStatus;
use App\Modules\Students\Models\Guardian;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentDocumentType;
use App\Modules\Students\Models\StudentEmergencyContact;
use App\Modules\Students\Models\StudentEnrollment;
use App\Modules\Students\Models\StudentGuardian;
use App\Modules\Students\Models\StudentPreviousSchool;
use App\Modules\Students\Services\IdentityUniquenessService;
use App\Modules\Students\Services\StudentBulkActionService;
use App\Modules\Students\Services\StudentFinancialStatusQueryService;
use App\Modules\Students\Services\StudentNumberService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

final class StudentController extends Controller
{
    public function __construct(
        private readonly StudentNumberService $numbers,
        private readonly StudentFinancialStatusQueryService $financialStatusQuery,
        private readonly StudentBulkActionService $bulkActions,
    ) {}

    public function index(Request $request): Response
    {
        /** @var User $actor */
        $actor = $request->user();
        $yearContext = app(AcademicYearContext::class);
        $branchContext = app(BranchContext::class);

        $search = trim((string) $request->query('search', ''));
        $status = $request->query('status');
        $branchId = $request->filled('branch_id') ? $request->integer('branch_id') : $branchContext->activeBranchId();
        $isViewingHistorical = $yearContext->isViewingDifferentYear();
        $currentYear = $yearContext->currentYear();
        $selectedYear = $yearContext->selectedYear();
        $academicYearId = $request->filled('academic_year_id')
            ? $request->integer('academic_year_id')
            : $selectedYear?->id;
        $gradeLevelId = $request->filled('grade_level_id') ? $request->integer('grade_level_id') : null;
        $schoolClassId = $request->filled('school_class_id') ? $request->integer('school_class_id') : null;
        $financialFilter = (string) $request->query('financial_filter', 'all');
        $platformFilter = (string) $request->query('platform_filter', 'all');
        $unpaidCategoryId = $request->filled('unpaid_category_id') ? $request->integer('unpaid_category_id') : null;
        $suspensionTypeFilter = (string) $request->query('suspension_type', '');

        // Backwards compatibility if legacy platform values were passed via financial_filter
        if ($platformFilter === 'all' && in_array($financialFilter, ['platform_suspended', 'unblock_requested'], true)) {
            $platformFilter = $financialFilter === 'platform_suspended' ? 'suspended' : 'unblock_requested';
            $financialFilter = 'all';
        }

        $query = $this->buildFilteredStudentsQuery(
            actor: $actor,
            search: $search,
            status: is_string($status) ? $status : null,
            branchId: $branchId,
            academicYearId: $academicYearId,
            gradeLevelId: $gradeLevelId,
            schoolClassId: $schoolClassId,
            financialFilter: $financialFilter,
            platformFilter: $platformFilter,
            unpaidCategoryId: $unpaidCategoryId,
            suspensionTypeFilter: $suspensionTypeFilter,
        );

        $students = $query
            ->with([
                'enrollments' => static function ($q) use ($academicYearId): void {
                    $q->with(['academicYear:id,name_en,name_ar', 'branch:id,name_en,name_ar', 'gradeLevel:id,name_en,name_ar', 'schoolClass:id,name_en,name_ar'])
                        ->when($academicYearId !== null, static fn ($sq) => $sq->where('academic_year_id', $academicYearId))
                        ->latest('id');
                },
            ])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(max(1, min((int) $request->integer('per_page', 20), 100)))
            ->withQueryString();

        // Batch-attach selected-year financial status (SA-1, zero N+1)
        $pageStudentIds = array_values(array_map(static fn (Student $s): int => (int) $s->id, $students->items()));
        $yearFinancialStatuses = $this->financialStatusQuery->resolveStatusesForStudents($pageStudentIds, $academicYearId);
        $students->through(static function (Student $s) use ($yearFinancialStatuses): Student {
            $s->setAttribute('year_financial_status', $yearFinancialStatuses[$s->id] ?? StudentFinancialStatusQueryService::STATUS_NO_ACCOUNT);

            return $s;
        });

        // Batch-compute current_year_status ONLY when viewing a historical academic year (zero N+1)
        if ($isViewingHistorical && $currentYear !== null) {
            $pageStudentIds = collect($students->items())->pluck('id')->all();
            $currentYearEnrollments = StudentEnrollment::query()
                ->with(['gradeLevel:id,name_en,name_ar', 'schoolClass:id,name_en,name_ar'])
                ->whereIn('student_id', $pageStudentIds)
                ->where('academic_year_id', $currentYear->id)
                ->where('enrollment_status', 'active')
                ->get()
                ->keyBy('student_id');

            $students->through(static function (Student $s) use ($currentYearEnrollments, $currentYear, $selectedYear): Student {
                $histEnr = $s->enrollments->first();
                $curEnr = $currentYearEnrollments->get($s->id);
                if ($curEnr !== null) {
                    $s->setAttribute('current_year_status', [
                        'type' => 'currently_in_grade',
                        'current_year_id' => $currentYear->id,
                        'current_year_en' => $currentYear->name_en,
                        'current_year_ar' => $currentYear->name_ar,
                        'historical_year_en' => $selectedYear?->name_en,
                        'historical_year_ar' => $selectedYear?->name_ar,
                        'historical_grade_en' => $histEnr?->gradeLevel?->name_en,
                        'historical_grade_ar' => $histEnr?->gradeLevel?->name_ar,
                        'grade_en' => $curEnr->gradeLevel?->name_en,
                        'grade_ar' => $curEnr->gradeLevel?->name_ar,
                        'class_en' => $curEnr->schoolClass?->name_en,
                        'class_ar' => $curEnr->schoolClass?->name_ar,
                    ]);
                } else {
                    $s->setAttribute('current_year_status', [
                        'type' => 'no_longer_enrolled',
                        'current_year_id' => $currentYear->id,
                        'current_year_en' => $currentYear->name_en,
                        'current_year_ar' => $currentYear->name_ar,
                        'historical_year_en' => $selectedYear?->name_en,
                        'historical_year_ar' => $selectedYear?->name_ar,
                        'historical_grade_en' => $histEnr?->gradeLevel?->name_en,
                        'historical_grade_ar' => $histEnr?->gradeLevel?->name_ar,
                        'status' => is_object($s->status) ? $s->status->value : (string) $s->status,
                    ]);
                }

                return $s;
            });
        }

        $canViewTrash = $actor->can('students.trash.view') || $actor->isSchoolAdministrator();
        $trashedCount = $canViewTrash ? Student::onlyTrashed()->count() : 0;

        return Inertia::render('students/index', [
            'students' => $students,
            'isViewingHistoricalYear' => $isViewingHistorical,
            'trashedCount' => $trashedCount,
            'statuses' => StudentStatus::values(),
            'filters' => [
                'search' => $search,
                'status' => $status ?? '',
                'branch_id' => $branchId,
                'academic_year_id' => $academicYearId,
                'grade_level_id' => $gradeLevelId,
                'school_class_id' => $schoolClassId,
                'financial_filter' => $financialFilter,
                'platform_filter' => $platformFilter,
                'unpaid_category_id' => $unpaidCategoryId,
                'suspension_type' => $suspensionTypeFilter,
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
                'feeCategories' => Schema::hasTable('billable_categories')
                    ? BillableCategory::query()->orderBy('sort_order')->get(['id', 'name_en', 'name_ar'])
                    : [],
            ],
            'can' => [
                'bulk_update' => $actor->can('students.update') || $actor->isSchoolAdministrator(),
                'manage_platform_access' => $actor->can('students.platform_access.manage') || $actor->isSchoolAdministrator(),
                'view_trash' => $canViewTrash,
                'delete' => $actor->can('students.delete') || $actor->isSchoolAdministrator(),
            ],
        ]);
    }

    public function bulkStatus(Request $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $validated = $request->validate([
            'select_all_matching' => ['nullable', 'boolean'],
            'confirmed' => ['nullable', 'boolean'],
            'filters' => ['nullable', 'array'],
            'student_ids' => ['required_without:select_all_matching', 'array', 'max:200'],
            'student_ids.*' => ['integer'],
            'status' => ['required', 'string', Rule::in(StudentStatus::values())],
        ]);

        $selectAll = (bool) ($validated['select_all_matching'] ?? false);
        $updated = $this->bulkActions->applyBulkStatus(
            actor: $actor,
            status: (string) $validated['status'],
            selectAllMatching: $selectAll,
            confirmed: (bool) ($validated['confirmed'] ?? false),
            matchingQuery: $selectAll ? $this->buildFilteredStudentsQueryFromArray($actor, (array) ($validated['filters'] ?? [])) : null,
            studentIds: array_values(array_map('intval', (array) ($validated['student_ids'] ?? []))),
        );

        return back()->with('success', __(':count student(s) updated.', ['count' => $updated]));
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<Student>
     */
    private function buildFilteredStudentsQueryFromArray(User $actor, array $filters): Builder
    {
        return $this->buildFilteredStudentsQuery(
            actor: $actor,
            search: trim((string) ($filters['search'] ?? '')),
            status: isset($filters['status']) && $filters['status'] !== '' ? (string) $filters['status'] : null,
            branchId: isset($filters['branch_id']) && is_numeric($filters['branch_id']) ? (int) $filters['branch_id'] : null,
            academicYearId: isset($filters['academic_year_id']) && is_numeric($filters['academic_year_id']) ? (int) $filters['academic_year_id'] : null,
            gradeLevelId: isset($filters['grade_level_id']) && is_numeric($filters['grade_level_id']) ? (int) $filters['grade_level_id'] : null,
            schoolClassId: isset($filters['school_class_id']) && is_numeric($filters['school_class_id']) ? (int) $filters['school_class_id'] : null,
            financialFilter: (string) ($filters['financial_filter'] ?? 'all'),
            platformFilter: (string) ($filters['platform_filter'] ?? 'all'),
            unpaidCategoryId: isset($filters['unpaid_category_id']) && is_numeric($filters['unpaid_category_id']) ? (int) $filters['unpaid_category_id'] : null,
            suspensionTypeFilter: (string) ($filters['suspension_type'] ?? ''),
        );
    }

    /**
     * @return Builder<Student>
     */
    private function buildFilteredStudentsQuery(
        User $actor,
        string $search,
        ?string $status,
        ?int $branchId,
        ?int $academicYearId,
        ?int $gradeLevelId,
        ?int $schoolClassId,
        string $financialFilter,
        string $platformFilter,
        ?int $unpaidCategoryId,
        string $suspensionTypeFilter,
    ): Builder {
        $query = Student::query()
            ->visibleTo($actor)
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
            ->when($status !== null && $status !== '', static fn ($q) => $q->where('status', $status))
            ->when($platformFilter === 'active', static fn ($q) => $q->where('is_platform_suspended', false))
            ->when($platformFilter === 'suspended', static fn ($q) => $q->where('is_platform_suspended', true))
            ->when($platformFilter === 'unblock_requested', static fn ($q) => $q->where('is_platform_suspended', true)->whereNotNull('unblock_requested_at'))
            ->when($suspensionTypeFilter !== '' && in_array($suspensionTypeFilter, Student::SUSPENSION_TYPES, true), static fn ($q) => $q->where('is_platform_suspended', true)->where('platform_suspension_type', $suspensionTypeFilter))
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
            });

        $this->financialStatusQuery->applyFilter($query, $financialFilter, $academicYearId, $unpaidCategoryId);

        return $query;
    }

    public function bulkPlatformAccess(Request $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $validated = $request->validate([
            'select_all_matching' => ['nullable', 'boolean'],
            'confirmed' => ['nullable', 'boolean'],
            'filters' => ['nullable', 'array'],
            'student_ids' => ['required_without:select_all_matching', 'array', 'max:200'],
            'student_ids.*' => ['integer'],
            'suspend' => ['required', 'boolean'],
            'suspension_type' => ['nullable', 'string', Rule::in(Student::SUSPENSION_TYPES)],
            'reason' => ['nullable', 'string', 'max:500'],
            'suspended_until' => ['nullable', 'date'],
        ]);

        $suspend = (bool) $validated['suspend'];
        $selectAll = (bool) ($validated['select_all_matching'] ?? false);
        $updated = $this->bulkActions->applyBulkPlatformAccess(
            actor: $actor,
            suspend: $suspend,
            type: (string) ($validated['suspension_type'] ?? 'financial'),
            reason: isset($validated['reason']) ? (string) $validated['reason'] : null,
            suspendedUntil: isset($validated['suspended_until']) ? (string) $validated['suspended_until'] : null,
            selectAllMatching: $selectAll,
            confirmed: (bool) ($validated['confirmed'] ?? false),
            matchingQuery: $selectAll ? $this->buildFilteredStudentsQueryFromArray($actor, (array) ($validated['filters'] ?? [])) : null,
            studentIds: array_values(array_map('intval', (array) ($validated['student_ids'] ?? []))),
        );

        return back()->with('success', $suspend
            ? __('Suspended platform access for :count student(s).', ['count' => $updated])
            : __('Reactivated platform access for :count student(s).', ['count' => $updated]));
    }

    public function togglePlatformAccess(Request $request, Student $student): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $this->authorize('view', $student);

        $validated = $request->validate([
            'suspend' => ['required', 'boolean'],
            'suspension_type' => ['nullable', 'string', Rule::in(Student::SUSPENSION_TYPES)],
            'reason' => ['nullable', 'string', 'max:500'],
            'suspended_until' => ['nullable', 'date'],
        ]);

        $suspend = (bool) $validated['suspend'];
        $type = $validated['suspension_type'] ?? 'financial';
        $student->forceFill($suspend
            ? [
                'is_platform_suspended' => true,
                'platform_suspension_type' => $type,
                'platform_suspended_reason' => $validated['reason'] ?: null,
                'platform_suspended_until' => ! empty($validated['suspended_until']) ? Carbon::parse((string) $validated['suspended_until']) : null,
                'platform_suspended_at' => now(),
                'platform_suspended_by' => $actor->id,
                'unblock_requested_at' => null,
                'unblock_request_note' => null,
            ]
            : [
                'is_platform_suspended' => false,
                'platform_suspension_type' => null,
                'platform_suspended_reason' => null,
                'platform_suspended_until' => null,
                'platform_suspended_at' => null,
                'platform_suspended_by' => null,
                'unblock_requested_at' => null,
                'unblock_request_note' => null,
            ])->save();

        return back()->with('success', $suspend
            ? __('Platform access suspended for this student.')
            : __('Platform access reactivated for this student.'));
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

        app(IdentityUniquenessService::class)->assertUniqueForStudent(
            nationalId: $validated['identification_number'] ?? null,
            email: $validated['personal_email'] ?? null,
            phone: $validated['primary_phone'] ?? null,
        );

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

        $isAdmin = $actor->isSchoolAdministrator();

        $can = [
            'overview_view' => $isAdmin || $actor->can('students.profile.view') || $actor->can('students.view'),
            'profile_edit' => $isAdmin || $actor->can('students.profile.edit') || $actor->can('students.update'),
            'academic_view' => $isAdmin || $actor->can('students.academic.view') || $actor->can('results.view') || $actor->can('learning_progress.view') || $actor->can('learning_progress.view_student'),
            'finance_view' => $isAdmin || $actor->can('students.finance.view') || $actor->can('finance.view'),
            'affairs_view' => $isAdmin || $actor->can('students.affairs.view') || $actor->can('attendance.view') || $actor->can('student_affairs.cases.view') || $actor->can('student_affairs.incidents.view'),
            'documents_view' => $isAdmin || $actor->can('students.documents.view') || $actor->can('student_documents.view'),
            'documents_create' => $isAdmin || $actor->can('students.documents.create') || $actor->can('student_documents.upload'),
            'documents_edit' => $isAdmin || $actor->can('students.documents.edit') || $actor->can('student_documents.verify') || $actor->can('student_documents.manage'),
            'documents_delete' => $isAdmin || $actor->can('students.documents.delete') || $actor->can('student_documents.manage'),
            'guardians_view' => $isAdmin || $actor->can('students.guardians.view') || $actor->can('guardians.view') || $actor->can('student_guardians.manage'),
            'guardians_create' => $isAdmin || $actor->can('students.guardians.create') || $actor->can('student_guardians.manage'),
            'guardians_edit' => $isAdmin || $actor->can('students.guardians.edit') || $actor->can('student_guardians.manage'),
            'guardians_delete' => $isAdmin || $actor->can('students.guardians.delete') || $actor->can('student_guardians.manage'),
            'manage_platform_access' => $isAdmin || $actor->can('students.platform_access.manage'),
        ];

        // Load only relations permitted for this actor (Zero Data Leakage)
        $relations = [
            'creator:id,name',
            'updater:id,name',
            'platformSuspender:id,name',
            'enrollments.academicYear:id,name_en,name_ar',
            'enrollments.branch:id,name_en,name_ar',
            'enrollments.gradeLevel:id,name_en,name_ar',
            'enrollments.schoolClass:id,name_en,name_ar,code',
        ];
        if ($can['guardians_view']) {
            $relations[] = 'guardianLinks.guardian';
            $relations[] = 'guardianLinks.creator:id,name';
            $relations[] = 'guardianLinks.updater:id,name';
            $relations[] = 'emergencyContacts';
        }
        if ($can['documents_view']) {
            $relations[] = 'documents.documentType:id,name_en,name_ar,code,is_sensitive';
            $relations[] = 'documents.uploader:id,name';
            $relations[] = 'documents.verifier:id,name';
            $relations[] = 'documents.updater:id,name';
        }
        if ($can['affairs_view']) {
            $relations[] = 'previousSchools';
            $relations[] = 'admissionApplications.admissionPeriod:id,name_en,name_ar';
            $relations[] = 'admissionApplications.requestedGradeLevel:id,name_en,name_ar';
            $relations[] = 'enrollments.movements.fromBranch:id,name_en,name_ar';
            $relations[] = 'enrollments.movements.toBranch:id,name_en,name_ar';
            $relations[] = 'enrollments.movements.fromSchoolClass:id,name_en,name_ar';
            $relations[] = 'enrollments.movements.toSchoolClass:id,name_en,name_ar';
            $relations[] = 'statusHistories.actor:id,name,username';
        }
        $student->load($relations);

        $enParts = trim(implode(' ', array_filter([$student->first_name_en, $student->middle_name_en, $student->last_name_en])));
        $arParts = trim(implode(' ', array_filter([$student->first_name_ar, $student->middle_name_ar, $student->last_name_ar])));
        $primaryName = trim(implode(' ', array_filter([$student->first_name, $student->father_full_name])));
        $fallbackName = $student->full_four_part_name ?: ($primaryName !== '' ? $primaryName : ($student->student_number ?: "#{$student->id}"));
        $displayEn = $enParts !== '' ? $enParts : ($arParts !== '' ? $arParts : $fallbackName);
        $displayAr = $arParts !== '' ? $arParts : ($enParts !== '' ? $enParts : $fallbackName);

        $canViewSensitive = $isAdmin || $actor->can('students.view_sensitive');
        $canViewMedical = $isAdmin || $actor->can('students.view_medical');

        $ageYears = $student->date_of_birth !== null ? (int) $student->date_of_birth->age : null;

        $studentData = $student->toArray();
        $studentData['display_name_en'] = $displayEn;
        $studentData['display_name_ar'] = $displayAr;
        $studentData['age_years'] = $ageYears;
        $studentData['is_legal_id_age'] = $ageYears !== null && $ageYears >= 15;
        $studentData['avatar_url'] = $student->profile_photo_path
            ? Storage::url($student->profile_photo_path)
            : null;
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
        $studentData['audit_attribution'] = [
            'created_by' => $student->creator ? ['id' => $student->creator->id, 'name' => $student->creator->name] : null,
            'created_at' => $student->created_at?->toIso8601String(),
            'updated_by' => $student->updater ? ['id' => $student->updater->id, 'name' => $student->updater->name] : null,
            'updated_at' => $student->updated_at?->toIso8601String(),
            'suspended_by' => $student->platformSuspender ? ['id' => $student->platformSuspender->id, 'name' => $student->platformSuspender->name] : null,
            'suspended_at' => $student->platform_suspended_at?->toIso8601String(),
        ];

        // Explicitly strip unauthorized nested arrays so they are never leaked
        if (! $can['guardians_view']) {
            $studentData['guardian_links'] = [];
            $studentData['emergency_contacts'] = [];
        }
        if (! $can['documents_view']) {
            $studentData['documents'] = [];
        }
        if (! $can['affairs_view']) {
            $studentData['previous_schools'] = [];
            $studentData['admission_applications'] = [];
            $studentData['status_histories'] = [];
        }

        // Attendance & Affairs data (strictly gated)
        $attendanceData = null;
        $attendanceRate = null;
        $affairsIncidents = [];
        if ($can['affairs_view']) {
            $attendanceMonth = $request->string('attendance_month')->toString() ?: now()->format('Y-m');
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

            $totalDaily = $attRecords->count();
            if ($totalDaily > 0) {
                $presentCount = $attRecords->filter(static fn ($r): bool => in_array((string) ($r->status->value ?? $r->status), ['present', 'late'], true))->count();
                $attendanceRate = (int) round(($presentCount / $totalDaily) * 100);
            }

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
                'attendance_rate' => $attendanceRate,
                'records' => $attRecords,
                'left_early_dates' => $leftEarlyDates,
                'authorized_pickups' => $pickups,
                'can_manage_pickups' => $isAdmin || $actor->can('attendance.pickups.manage'),
            ];

            if (Schema::hasTable('behavioral_incidents') && Schema::hasTable('behavioral_incident_students') && class_exists(BehavioralIncident::class)) {
                $affairsIncidents = BehavioralIncident::query()
                    ->with('reporter:id,name')
                    ->whereHas('students', static fn ($q) => $q->where('students.id', $student->id))
                    ->orderByDesc('id')
                    ->limit(25)
                    ->get()
                    ->map(static function ($inc): array {
                        $actorUser = $inc->reporter;

                        return [
                            'id' => $inc->id,
                            'incident_number' => $inc->incident_number ?? "#{$inc->id}",
                            'severity' => is_object($inc->severity) ? $inc->severity->value : (string) ($inc->severity ?? 'low'),
                            'status' => is_object($inc->status) ? $inc->status->value : (string) ($inc->status ?? 'open'),
                            'description' => $inc->description ?? '',
                            'incident_date' => $inc->incident_date ? Carbon::parse($inc->incident_date)->toDateString() : null,
                            'actor' => $actorUser ? ['id' => $actorUser->id, 'name' => $actorUser->name] : null,
                            'updated_at' => $inc->updated_at?->toIso8601String(),
                        ];
                    })
                    ->values()
                    ->all();
            }
        }

        // Academic & Exams data (strictly gated)
        $learningData = null;
        $examResultsData = null;
        $latestExamAverage = null;
        if ($can['academic_view']) {
            if (Schema::hasTable('learning_spaces')) {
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
                $learningData = ['subjects' => $subjectsProgress];
            }

            $examResultsData = [];
            if (Schema::hasTable('student_subject_results') && class_exists(StudentSubjectResult::class)) {
                $rows = StudentSubjectResult::query()
                    ->with(['subject:id,name_en,name_ar'])
                    ->where('student_id', $student->id)
                    ->orderByDesc('id')
                    ->limit(30)
                    ->get();

                $percentages = [];
                foreach ($rows as $row) {
                    $pct = $row->percentage !== null ? (float) $row->percentage : null;
                    if ($pct !== null) {
                        $percentages[] = $pct;
                    }
                    $updatedById = $row->updated_by ?? $row->created_by ?? null;
                    $actorUser = $updatedById !== null ? User::query()->find($updatedById, ['id', 'name']) : null;
                    $examResultsData[] = [
                        'id' => $row->id,
                        'subject_name_en' => $row->subject?->name_en ?? '—',
                        'subject_name_ar' => $row->subject?->name_ar ?? '—',
                        'obtained_score' => (string) ($row->total_score ?? $row->final_score ?? '0'),
                        'max_score' => (string) ($row->max_score ?? '100'),
                        'percentage' => $pct,
                        'grade_band' => $row->grade_band ?? null,
                        'actor' => $actorUser ? ['id' => $actorUser->id, 'name' => $actorUser->name] : null,
                        'updated_at' => $row->updated_at?->toIso8601String(),
                    ];
                }
                if ($percentages !== []) {
                    $latestExamAverage = round(array_sum($percentages) / count($percentages), 1);
                }
            }
        }

        // Finance data (strictly gated — omitted completely if user lacks finance permission)
        $financeData = null;
        if ($can['finance_view'] && Schema::hasTable('student_financial_accounts')) {
            $account = StudentFinancialAccount::query()
                ->where('student_id', $student->id)
                ->first();

            $invoices = Invoice::query()
                ->where('student_id', $student->id)
                ->orderByDesc('id')
                ->limit(20)
                ->get(['id', 'invoice_number', 'total_amount', 'paid_amount', 'outstanding_amount', 'currency_code', 'status', 'issue_date', 'due_date']);

            $plans = $account !== null
                ? InstallmentPlan::query()
                    ->with('installments:id,installment_plan_id,sequence_number,due_date,amount_due,paid_amount,remaining_amount,status')
                    ->where('student_financial_account_id', $account->id)
                    ->orderByDesc('id')
                    ->limit(10)
                    ->get(['id', 'plan_number', 'name_en', 'name_ar', 'total_planned_amount', 'installment_count', 'status'])
                : collect();

            $discounts = ChargeDiscount::query()
                ->whereHas('charge', static fn ($q) => $q->where('student_id', $student->id))
                ->orderByDesc('id')
                ->limit(15)
                ->get(['id', 'discount_name_en_snapshot', 'discount_name_ar_snapshot', 'calculated_amount', 'status', 'reason']);

            $payments = $account !== null
                ? PaymentTransaction::query()
                    ->with('paymentMethod:id,name_en,name_ar')
                    ->where('student_financial_account_id', $account->id)
                    ->orderByDesc('id')
                    ->limit(20)
                    ->get(['id', 'reference', 'amount', 'currency_code', 'status', 'payment_method_id', 'confirmed_at', 'created_at'])
                : collect();

            $financeData = [
                'currency_code' => $account?->currency_code ?? FinanceCurrency::defaultCode(),
                'account' => $account ? [
                    'account_number' => $account->account_number,
                    'total_charged' => (string) $account->total_charged,
                    'total_discounted' => (string) $account->total_discounted,
                    'total_paid' => (string) $account->total_paid,
                    'balance' => (string) $account->balance,
                ] : null,
                'invoices' => $invoices,
                'installment_plans' => $plans,
                'discounts' => $discounts,
                'payments' => $payments,
            ];
        }

        return Inertia::render('students/show', [
            'student' => $studentData,
            'can' => $can,
            'kpis' => [
                'attendance_rate' => $can['affairs_view'] ? $attendanceRate : null,
                'fee_balance' => $can['finance_view'] ? ($financeData['account']['balance'] ?? '0.00') : null,
                'fee_currency' => $can['finance_view'] ? ($financeData['currency_code'] ?? 'EGP') : null,
                'latest_exam_average' => $can['academic_view'] ? $latestExamAverage : null,
            ],
            'attendanceData' => $attendanceData,
            'affairsIncidents' => $can['affairs_view'] ? $affairsIncidents : null,
            'learningData' => $learningData,
            'examResultsData' => $examResultsData,
            'financeData' => $financeData,
            'allowedTransitions' => $can['profile_edit']
                ? array_map(static fn (StudentStatus $s): string => $s->value, $student->status->allowedTransitions())
                : [],
            'guardians' => $can['guardians_view']
                ? Guardian::query()->orderBy('first_name_en')->limit(200)->get(['id', 'first_name_en', 'last_name_en', 'first_name_ar', 'last_name_ar', 'primary_phone'])
                : [],
            'documentTypes' => $can['documents_view']
                ? StudentDocumentType::query()->where('status', 'active')->orderBy('name_en')->get(['id', 'name_en', 'name_ar', 'code', 'requires_expiry_date', 'is_sensitive'])
                : [],
            'documentStatuses' => $can['documents_view'] ? StudentDocumentStatus::values() : [],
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

        app(IdentityUniquenessService::class)->assertUniqueForStudent(
            nationalId: $validated['identification_number'] ?? null,
            email: $validated['personal_email'] ?? null,
            phone: $validated['primary_phone'] ?? null,
            ignoreStudentId: $student->id,
            ignoreUserId: $student->user_id,
        );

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
