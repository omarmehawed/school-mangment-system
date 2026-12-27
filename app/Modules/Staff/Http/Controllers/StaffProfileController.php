<?php

declare(strict_types=1);

namespace App\Modules\Staff\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Academic\Models\AcademicDepartment;
use App\Modules\Academic\Models\EducationalStage;
use App\Modules\Academic\Models\GradeLevel;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\Academic\Models\Subject;
use App\Modules\Auth\Models\Role;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\SchoolSetup\Models\SchoolDepartment;
use App\Modules\Staff\Enums\AvailabilityType;
use App\Modules\Staff\Enums\ContractStatus;
use App\Modules\Staff\Enums\ContractType;
use App\Modules\Staff\Enums\DocumentCategory;
use App\Modules\Staff\Enums\EmploymentRecordStatus;
use App\Modules\Staff\Enums\LeaveRequestStatus;
use App\Modules\Staff\Enums\StaffStatus;
use App\Modules\Staff\Enums\StaffType;
use App\Modules\Staff\Enums\VerificationStatus;
use App\Modules\Staff\Models\EmployeeDocumentType;
use App\Modules\Staff\Models\EmploymentType;
use App\Modules\Staff\Models\JobPosition;
use App\Modules\Staff\Models\LeaveRequest;
use App\Modules\Staff\Models\StaffCategory;
use App\Modules\Staff\Models\StaffContract;
use App\Modules\Staff\Models\StaffDocument;
use App\Modules\Staff\Models\StaffProfile;
use App\Modules\Staff\Models\TeacherProfile;
use App\Modules\Staff\Services\StaffAuditService;
use App\Modules\Staff\Services\StaffLifecycleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

final class StaffProfileController extends Controller
{
    public function __construct(
        private readonly StaffLifecycleService $lifecycle,
        private readonly StaffAuditService $audit,
    ) {}

    public function index(Request $request): Response
    {
        /** @var User $actor */
        $actor = $request->user();
        $yearContext = app(\App\Modules\SchoolSetup\Services\AcademicYearContext::class);
        $branchContext = app(\App\Modules\Auth\Contracts\BranchContext::class);

        $search = trim((string) $request->query('search', ''));
        $branchId = $request->filled('branch_id') ? $request->query('branch_id') : $branchContext->activeBranchId();
        $isViewingHistorical = $yearContext->isViewingDifferentYear();
        $selectedYear = $yearContext->selectedYear();
        $currentYear = $yearContext->currentYear();
        $deptId = $request->query('department_id');
        $staffType = $request->query('staff_type');
        $status = $request->query('status');
        $hasAccount = $request->query('has_account');
        $expiringDays = (int) $request->query('expiring_days', 60);
        if (! in_array($expiringDays, [30, 60, 90], true)) {
            $expiringDays = 60;
        }

        $baseQuery = StaffProfile::query()->visibleTo($actor);
        $visibleIds = (clone $baseQuery)->pluck('id');

        $query = (clone $baseQuery)
            ->with(['branch:id,name_en,name_ar,code', 'department:id,name_en,name_ar', 'user:id,username,status', 'teacherProfile:id,staff_profile_id'])
            ->when($search !== '', static function ($q) use ($search): void {
                $q->where(static function ($sub) use ($search): void {
                    $sub->where('employee_number', 'like', "%{$search}%")
                        ->orWhere('first_name', 'like', "%{$search}%")
                        ->orWhere('last_name', 'like', "%{$search}%")
                        ->orWhere('first_name_en', 'like', "%{$search}%")
                        ->orWhere('last_name_en', 'like', "%{$search}%")
                        ->orWhere('first_name_ar', 'like', "%{$search}%")
                        ->orWhere('last_name_ar', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });
            })
            ->when($branchId !== null && $branchId !== '', static fn ($q) => $q->where('branch_id', (int) $branchId))
            ->when($deptId !== null && $deptId !== '', static fn ($q) => $q->where('school_department_id', (int) $deptId))
            ->when($staffType !== null && $staffType !== '', static fn ($q) => $q->where('staff_type', (string) $staffType))
            ->when($status !== null && $status !== '', static fn ($q) => $q->where('status', (string) $status))
            ->when(in_array($hasAccount, ['yes', 'with_account'], true), static fn ($q) => $q->whereNotNull('user_id'))
            ->when($isViewingHistorical && $selectedYear?->end_date !== null, static function ($q) use ($selectedYear): void {
                $q->where(static function ($sub) use ($selectedYear): void {
                    $sub->whereNull('hire_date')->orWhereDate('hire_date', '<=', $selectedYear->end_date->toDateString());
                });
            })
            ->when(in_array($hasAccount, ['no', 'without_account'], true), static fn ($q) => $q->whereNull('user_id'));

        $staff = $query->orderByDesc('id')->paginate(15)->withQueryString();

        if ($isViewingHistorical && $currentYear !== null) {
            $staff->through(static function (StaffProfile $sp) use ($currentYear): StaffProfile {
                $stVal = is_object($sp->status) ? $sp->status->value : (string) $sp->status;
                $sp->setAttribute('current_employment_status', [
                    'type' => $stVal === StaffStatus::Active->value ? 'currently_active' : 'no_longer_employed',
                    'current_year_en' => $currentYear->name_en,
                    'current_year_ar' => $currentYear->name_ar,
                    'status' => $stVal,
                ]);

                return $sp;
            });
        }

        $cutoff = now()->addDays($expiringDays)->toDateString();
        $today = now()->toDateString();

        return Inertia::render('staff/index', [
            'staff' => $staff,
            'stats' => [
                'total' => $visibleIds->count(),
                'active' => (clone $baseQuery)->where('status', StaffStatus::Active->value)->count(),
                'teachers' => (clone $baseQuery)->where('staff_type', StaffType::Teacher->value)->count(),
                'on_leave_today' => (clone $baseQuery)->onApprovedLeaveOnDate($today)->count(),
                'expiring_contracts' => StaffContract::query()
                    ->whereIn('staff_profile_id', $visibleIds)
                    ->where('status', ContractStatus::Active->value)
                    ->whereNotNull('end_date')
                    ->whereDate('end_date', '<=', $cutoff)
                    ->count(),
                'expiring_documents' => StaffDocument::query()
                    ->whereIn('staff_profile_id', $visibleIds)
                    ->whereNotNull('expires_at')
                    ->whereDate('expires_at', '<=', $cutoff)
                    ->count(),
                'pending_leave_requests' => LeaveRequest::query()
                    ->whereIn('staff_profile_id', $visibleIds)
                    ->where('status', LeaveRequestStatus::Submitted->value)
                    ->count(),
            ],
            'branches' => Branch::query()->orderBy('name_en')->get(['id', 'name_en', 'name_ar', 'code']),
            'departments' => SchoolDepartment::query()->orderBy('name_en')->get(['id', 'name_en', 'name_ar']),
            'staffTypes' => StaffType::values(),
            'statuses' => StaffStatus::values(),
            'filters' => [
                'search' => $search,
                'branch_id' => $branchId ?? '',
                'department_id' => $deptId ?? '',
                'staff_type' => $staffType ?? '',
                'status' => $status ?? '',
                'has_account' => $hasAccount ?? '',
                'expiring_days' => $expiringDays,
            ],
        ]);
    }

    public function create(): Response
    {
        $branches = Branch::query()->where('status', 'active')->orderByDesc('is_default')->orderBy('name_en')->get(['id', 'name_en', 'name_ar', 'is_default']);

        return Inertia::render('staff/create', [
            'suggestedEmployeeNumber' => $this->lifecycle->generateEmployeeNumber(StaffType::Administrative),
            'suggestedTeacherNumber' => $this->lifecycle->generateEmployeeNumber(StaffType::Teacher),
            'branches' => $branches,
            'defaultBranchId' => $branches->first()?->id,
            'departments' => SchoolDepartment::query()->orderBy('name_en')->get(['id', 'name_en', 'name_ar', 'code', 'is_academic_affairs']),
            'academicDepartments' => AcademicDepartment::query()->where('status', 'active')->orderBy('name_en')->get(['id', 'name_en', 'name_ar']),
            'jobTitles' => StaffCategory::query()->where('status', 'active')->orderBy('display_order')->orderBy('name_en')->get(['id', 'code', 'name_en', 'name_ar', 'staff_type']),
            'availableRoles' => Role::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'display_name_en', 'display_name_ar']),
            'staffTypes' => StaffType::values(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $validated = $request->validate([
            'employee_number' => ['nullable', 'string', 'max:64', 'unique:staff_profiles,employee_number'],
            'first_name' => ['nullable', 'string', 'max:120'],
            'last_name' => ['nullable', 'string', 'max:120'],
            'first_name_en' => ['nullable', 'string', 'max:120'],
            'last_name_en' => ['nullable', 'string', 'max:120'],
            'first_name_ar' => ['nullable', 'string', 'max:120'],
            'last_name_ar' => ['nullable', 'string', 'max:120'],
            'gender' => ['nullable', Rule::in(['male', 'female'])],
            'date_of_birth' => ['nullable', 'date'],
            'nationality' => ['nullable', 'string', 'max:100'],
            'marital_status' => ['nullable', 'string', 'max:32'],
            'national_id' => ['nullable', 'string', 'max:64'],
            'phone' => ['nullable', 'string', 'max:40'],
            'alternative_phone' => ['nullable', 'string', 'max:40'],
            'personal_email' => ['nullable', 'email', 'max:191'],
            'address' => ['nullable', 'string', 'max:500'],
            'emergency_contact_name' => ['nullable', 'string', 'max:150'],
            'emergency_contact_phone' => ['nullable', 'string', 'max:40'],
            'emergency_contact_relation' => ['nullable', 'string', 'max:80'],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'school_department_id' => ['nullable', 'integer', 'exists:school_departments,id'],
            'staff_category_id' => ['nullable', 'integer', 'exists:staff_categories,id'],
            'job_title_en' => ['nullable', 'string', 'max:150'],
            'job_title_ar' => ['nullable', 'string', 'max:150'],
            'staff_type' => ['nullable', Rule::in(StaffType::values())],
            'hire_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'academic_department_id' => ['nullable', 'integer', 'exists:academic_departments,id'],
            'activate_as_user' => ['nullable', 'boolean'],
            'account_password' => ['nullable', 'required_if:activate_as_user,true', 'string', 'min:8', 'confirmed'],
            'account_role' => ['nullable', 'string', 'exists:roles,name'],
        ]);

        // Resolve single first/last name (compatible with both new single fields & legacy EN/AR fields)
        $firstName = trim((string) ($validated['first_name'] ?? $validated['first_name_en'] ?? $validated['first_name_ar'] ?? ''));
        $lastName = trim((string) ($validated['last_name'] ?? $validated['last_name_en'] ?? $validated['last_name_ar'] ?? ''));
        if ($firstName === '') {
            return back()->withErrors(['first_name' => __('First name is required.')])->withInput();
        }

        // Resolve branch (auto-default to Main Branch if omitted)
        $branchId = $validated['branch_id'] ?? Branch::query()->where('status', 'active')->orderByDesc('is_default')->value('id');
        if ($branchId === null) {
            return back()->withErrors(['branch_id' => __('An active branch is required.')])->withInput();
        }

        // Resolve Job Title (StaffCategory) -> staff_type + job_title_en/ar
        $category = isset($validated['staff_category_id'])
            ? StaffCategory::query()->find((int) $validated['staff_category_id'])
            : null;
        $staffTypeValue = $category?->staff_type ?? ($validated['staff_type'] ?? StaffType::Administrative->value);
        $staffType = StaffType::tryFrom($staffTypeValue) ?? StaffType::Administrative;
        $jobTitleEn = $category?->name_en ?? ($validated['job_title_en'] ?? $staffType->label('en'));
        $jobTitleAr = $category?->name_ar ?? ($validated['job_title_ar'] ?? $staffType->label('ar'));

        // Validate email uniqueness if activating as user
        $activateAsUser = (bool) ($validated['activate_as_user'] ?? false);
        if ($activateAsUser) {
            $email = trim((string) ($validated['personal_email'] ?? ''));
            if ($email === '') {
                return back()->withErrors(['personal_email' => __('Email address is required when activating as a user.')])->withInput();
            }
            if (User::query()->where('email', $email)->exists()) {
                return back()->withErrors(['personal_email' => __('This email address is already linked to another user account.')])->withInput();
            }
        }

        $employeeNumber = trim((string) ($validated['employee_number'] ?? ''));
        if ($employeeNumber === '') {
            $employeeNumber = $this->lifecycle->generateEmployeeNumber($staffType);
        }

        // Only attach academic_department_id if department is Academic Affairs (or teacher)
        $dept = isset($validated['school_department_id'])
            ? SchoolDepartment::query()->find((int) $validated['school_department_id'])
            : null;
        $isAcademicAffairs = $dept !== null && ($dept->is_academic_affairs || str_contains(strtolower($dept->name_en), 'academic'));
        $academicDeptId = $isAcademicAffairs || $staffType === StaffType::Teacher
            ? ($validated['academic_department_id'] ?? null)
            : null;

        $staff = DB::transaction(function () use (
            $validated,
            $firstName,
            $lastName,
            $branchId,
            $category,
            $staffType,
            $jobTitleEn,
            $jobTitleAr,
            $employeeNumber,
            $academicDeptId,
            $activateAsUser,
            $actor
        ): StaffProfile {
            $profile = StaffProfile::query()->create([
                'employee_number' => $employeeNumber,
                'first_name' => $firstName,
                'last_name' => $lastName,
                'first_name_en' => $validated['first_name_en'] ?? $firstName,
                'last_name_en' => $validated['last_name_en'] ?? $lastName,
                'first_name_ar' => $validated['first_name_ar'] ?? $firstName,
                'last_name_ar' => $validated['last_name_ar'] ?? $lastName,
                'gender' => $validated['gender'] ?? null,
                'date_of_birth' => $validated['date_of_birth'] ?? null,
                'nationality' => $validated['nationality'] ?? null,
                'marital_status' => $validated['marital_status'] ?? null,
                'national_id' => $validated['national_id'] ?? null,
                'phone' => $validated['phone'] ?? null,
                'alternative_phone' => $validated['alternative_phone'] ?? null,
                'personal_email' => $validated['personal_email'] ?? null,
                'address' => $validated['address'] ?? null,
                'emergency_contact_name' => $validated['emergency_contact_name'] ?? null,
                'emergency_contact_phone' => $validated['emergency_contact_phone'] ?? null,
                'emergency_contact_relation' => $validated['emergency_contact_relation'] ?? null,
                'branch_id' => $branchId,
                'school_department_id' => $validated['school_department_id'] ?? null,
                'staff_category_id' => $category?->id,
                'job_title_en' => $jobTitleEn,
                'job_title_ar' => $jobTitleAr,
                'staff_type' => $staffType,
                'hire_date' => $validated['hire_date'],
                'notes' => $validated['notes'] ?? null,
                'status' => StaffStatus::Active,
            ]);

            if ($profile->staff_type === StaffType::Teacher) {
                TeacherProfile::query()->create([
                    'staff_profile_id' => $profile->id,
                    'academic_department_id' => $academicDeptId,
                ]);
            }

            if ($activateAsUser) {
                $email = trim((string) $validated['personal_email']);
                $baseUsername = strtolower(preg_replace('/[^a-zA-Z0-9._-]/', '', strstr($email, '@', true) ?: $employeeNumber) ?: $employeeNumber);
                $username = $baseUsername;
                $suffix = 1;
                while (User::query()->where('username', $username)->exists()) {
                    $username = $baseUsername.$suffix;
                    $suffix++;
                }

                $defaultRole = $validated['account_role']
                    ?? ($staffType === StaffType::Teacher ? 'Teacher' : 'HR Officer');

                $this->lifecycle->createAndLinkAccount($profile, [
                    'username' => $username,
                    'email' => $email,
                    'preferred_locale' => app()->getLocale() === 'ar' ? 'ar' : 'en',
                    'password' => (string) $validated['account_password'],
                    'must_change_password' => true,
                    'roles' => [$defaultRole],
                ], $actor);
            }

            $this->audit->log($profile, 'profile_created', "Created staff profile {$profile->employee_number}", $actor);

            return $profile;
        });

        return redirect()->route('staff.show', $staff)->with('success', __('Staff profile created successfully.'));
    }

    public function show(Request $request, StaffProfile $staff): Response
    {
        /** @var User $actor */
        $actor = $request->user();
        $this->authorize('view', $staff);

        $staff->load([
            'branch:id,name_en,name_ar,code',
            'department:id,name_en,name_ar',
            'user:id,name,username,email,status,preferred_locale',
            'user.roles:id,name,display_name_en,display_name_ar',
            'teacherProfile.academicDepartment:id,name_en,name_ar',
            'teacherProfile.qualifications',
            'teacherProfile.certifications',
            'teacherProfile.workExperiences',
            'teacherProfile.teachableSubjects:id,name_en,name_ar,code',
            'teacherProfile.subjectSpecializations.subject:id,name_en,name_ar,code',
            'teacherProfile.subjectSpecializations.gradeLevel:id,name_en,name_ar,code',
            'teacherProfile.subjectSpecializations.educationalStage:id,name_en,name_ar,code',
            'teacherProfile.availabilityRules',
            'employmentRecords.jobPosition:id,name_en,name_ar,code',
            'employmentRecords.employmentType:id,name_en,name_ar,code',
            'employmentRecords.department:id,name_en,name_ar',
            'branchAssignments.branch:id,name_en,name_ar,code',
            'employeeQualifications',
            'employeeExperiences',
            'employeeCertifications',
            'contracts',
            'documents.documentType:id,name_en,name_ar,code,is_sensitive',
            'activityLogs.actor:id,name,username',
        ]);

        $canViewSensitive = $actor->can('staff.view_sensitive');
        $staffData = $staff->toArray();
        $staffData['effective_status'] = $staff->effectiveStatus()->value;
        $staffData['national_id_masked'] = $staff->national_id !== null
            ? ($canViewSensitive ? $staff->national_id : str_repeat('*', max(4, strlen($staff->national_id) - 4)).substr($staff->national_id, -4))
            : null;
        if (! $canViewSensitive) {
            $staffData['notes'] = null;
        }

        $linkedUserIds = StaffProfile::query()->whereNotNull('user_id')->pluck('user_id');

        return Inertia::render('staff/show', [
            'staff' => $staffData,
            'canViewSensitive' => $canViewSensitive,
            'allowedTransitions' => array_map(static fn (StaffStatus $s): string => $s->value, $staff->status->allowedTransitions()),
            'unlinkedUsers' => User::query()->whereNotIn('id', $linkedUserIds)->orderBy('name')->limit(100)->get(['id', 'name', 'username', 'email']),
            'availableRoles' => Role::query()
                ->with('permissions:id,name')
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name', 'display_name_en', 'display_name_ar', 'description_en', 'description_ar'])
                ->map(static fn (Role $r): array => [
                    'id' => $r->id,
                    'name' => $r->name,
                    'display_name_en' => $r->display_name_en,
                    'display_name_ar' => $r->display_name_ar,
                    'description_en' => $r->description_en,
                    'description_ar' => $r->description_ar,
                    'permissions' => $r->permissions->pluck('name')->values()->all(),
                ])->values()->all(),
            'availablePermissions' => \App\Modules\Auth\Models\Permission::query()
                ->orderBy('module')
                ->orderBy('name')
                ->get(['id', 'name', 'module', 'display_name_en', 'display_name_ar']),
            'subjects' => Subject::query()->where('status', 'active')->orderBy('name_en')->get(['id', 'name_en', 'name_ar', 'code']),
            'academicDepartments' => AcademicDepartment::query()->where('status', 'active')->orderBy('name_en')->get(['id', 'name_en', 'name_ar']),
            'academicYears' => AcademicYear::query()->orderByDesc('start_date')->get(['id', 'name_en', 'name_ar', 'is_current']),
            'classes' => SchoolClass::query()->where('status', 'active')->orderBy('name_en')->get(['id', 'name_en', 'name_ar', 'code', 'branch_id', 'academic_year_id']),
            'branches' => Branch::query()->where('status', 'active')->orderBy('name_en')->get(['id', 'name_en', 'name_ar', 'code']),
            'departments' => SchoolDepartment::query()->orderBy('name_en')->get(['id', 'name_en', 'name_ar']),
            'jobPositions' => JobPosition::query()->where('status', 'active')->orderBy('name_en')->get(['id', 'name_en', 'name_ar', 'code']),
            'employmentTypes' => EmploymentType::query()->where('status', 'active')->orderBy('name_en')->get(['id', 'name_en', 'name_ar', 'code']),
            'educationalStages' => EducationalStage::query()->where('status', 'active')->orderBy('display_order')->get(['id', 'name_en', 'name_ar', 'code']),
            'gradeLevels' => GradeLevel::query()->where('status', 'active')->orderBy('display_order')->get(['id', 'educational_stage_id', 'name_en', 'name_ar', 'code']),
            'documentTypes' => EmployeeDocumentType::query()->where('status', 'active')->orderBy('name_en')->get(['id', 'name_en', 'name_ar', 'code', 'requires_expiry_date', 'is_sensitive']),
            'employmentStatuses' => EmploymentRecordStatus::values(),
            'verificationStatuses' => VerificationStatus::values(),
            'availabilityTypes' => AvailabilityType::values(),
            'contractTypes' => ContractType::values(),
            'documentCategories' => DocumentCategory::values(),
        ]);
    }

    public function edit(Request $request, StaffProfile $staff): Response
    {
        $this->authorize('update', $staff);
        $staff->load('teacherProfile:id,staff_profile_id,academic_department_id');
        $branches = Branch::query()->orderByDesc('is_default')->orderBy('name_en')->get(['id', 'name_en', 'name_ar', 'is_default']);

        return Inertia::render('staff/edit', [
            'staff' => $staff,
            'branches' => $branches,
            'departments' => SchoolDepartment::query()->orderBy('name_en')->get(['id', 'name_en', 'name_ar', 'code', 'is_academic_affairs']),
            'academicDepartments' => AcademicDepartment::query()->where('status', 'active')->orderBy('name_en')->get(['id', 'name_en', 'name_ar']),
            'jobTitles' => StaffCategory::query()->where('status', 'active')->orderBy('display_order')->orderBy('name_en')->get(['id', 'code', 'name_en', 'name_ar', 'staff_type']),
            'staffTypes' => StaffType::values(),
        ]);
    }

    public function update(Request $request, StaffProfile $staff): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $this->authorize('update', $staff);

        $validated = $request->validate([
            'first_name' => ['nullable', 'string', 'max:120'],
            'last_name' => ['nullable', 'string', 'max:120'],
            'first_name_en' => ['nullable', 'string', 'max:120'],
            'last_name_en' => ['nullable', 'string', 'max:120'],
            'first_name_ar' => ['nullable', 'string', 'max:120'],
            'last_name_ar' => ['nullable', 'string', 'max:120'],
            'gender' => ['nullable', Rule::in(['male', 'female'])],
            'date_of_birth' => ['nullable', 'date'],
            'nationality' => ['nullable', 'string', 'max:100'],
            'marital_status' => ['nullable', 'string', 'max:32'],
            'national_id' => ['nullable', 'string', 'max:64'],
            'phone' => ['nullable', 'string', 'max:40'],
            'alternative_phone' => ['nullable', 'string', 'max:40'],
            'personal_email' => ['nullable', 'email', 'max:191'],
            'address' => ['nullable', 'string', 'max:500'],
            'emergency_contact_name' => ['nullable', 'string', 'max:150'],
            'emergency_contact_phone' => ['nullable', 'string', 'max:40'],
            'emergency_contact_relation' => ['nullable', 'string', 'max:80'],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'school_department_id' => ['nullable', 'integer', 'exists:school_departments,id'],
            'staff_category_id' => ['nullable', 'integer', 'exists:staff_categories,id'],
            'job_title_en' => ['nullable', 'string', 'max:150'],
            'job_title_ar' => ['nullable', 'string', 'max:150'],
            'staff_type' => ['nullable', Rule::in(StaffType::values())],
            'hire_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'academic_department_id' => ['nullable', 'integer', 'exists:academic_departments,id'],
        ]);

        if (($validated['national_id'] ?? '') === '') {
            unset($validated['national_id']);
        }

        $firstName = trim((string) ($validated['first_name'] ?? $validated['first_name_en'] ?? $validated['first_name_ar'] ?? $staff->first_name ?? ''));
        $lastName = trim((string) ($validated['last_name'] ?? $validated['last_name_en'] ?? $validated['last_name_ar'] ?? $staff->last_name ?? ''));

        $category = isset($validated['staff_category_id'])
            ? StaffCategory::query()->find((int) $validated['staff_category_id'])
            : null;
        $staffTypeValue = $category?->staff_type ?? ($validated['staff_type'] ?? $staff->staff_type->value);
        $staffType = StaffType::tryFrom($staffTypeValue) ?? $staff->staff_type;

        $updatePayload = [
            ...$validated,
            'first_name' => $firstName,
            'last_name' => $lastName,
            'first_name_en' => $validated['first_name_en'] ?? $firstName,
            'last_name_en' => $validated['last_name_en'] ?? $lastName,
            'first_name_ar' => $validated['first_name_ar'] ?? $firstName,
            'last_name_ar' => $validated['last_name_ar'] ?? $lastName,
            'branch_id' => $validated['branch_id'] ?? $staff->branch_id,
            'staff_category_id' => $category?->id ?? $staff->staff_category_id,
            'job_title_en' => $category?->name_en ?? ($validated['job_title_en'] ?? $staff->job_title_en),
            'job_title_ar' => $category?->name_ar ?? ($validated['job_title_ar'] ?? $staff->job_title_ar),
            'staff_type' => $staffType,
        ];
        unset($updatePayload['academic_department_id']);

        $staff->update($updatePayload);

        if ($staff->teacherProfile !== null && array_key_exists('academic_department_id', $validated)) {
            $staff->teacherProfile->update([
                'academic_department_id' => $validated['academic_department_id'],
            ]);
        }

        if ($staff->staff_type === StaffType::Teacher && $staff->teacherProfile === null) {
            TeacherProfile::query()->create(['staff_profile_id' => $staff->id]);
        }

        $this->audit->log($staff, 'profile_updated', 'Updated staff profile information', $actor);

        return redirect()->route('staff.show', $staff)->with('success', __('Staff profile updated successfully.'));
    }

    public function changeStatus(Request $request, StaffProfile $staff): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $this->authorize('changeStatus', $staff);

        $validated = $request->validate([
            'status' => ['required', Rule::in(StaffStatus::values())],
            'reason' => ['required', 'string', 'min:3', 'max:500'],
        ]);

        $this->lifecycle->changeStatus($staff, StaffStatus::from($validated['status']), $validated['reason'], $actor);

        return back()->with('success', __('Staff status updated successfully.'));
    }

    public function linkAccount(Request $request, StaffProfile $staff): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $this->authorize('view', $staff);

        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
        ]);

        $user = User::query()->findOrFail((int) $validated['user_id']);
        $this->lifecycle->linkExistingUser($staff, $user, $actor);

        return back()->with('success', __('User account linked to staff profile.'));
    }

    public function unlinkAccount(Request $request, StaffProfile $staff): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $this->authorize('view', $staff);

        $this->lifecycle->unlinkUser($staff, $actor);

        return back()->with('success', __('User account unlinked from staff profile.'));
    }

    public function createAccount(Request $request, StaffProfile $staff): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $this->authorize('view', $staff);

        $validated = $request->validate([
            'username' => ['required', 'string', 'max:100', 'unique:users,username'],
            'email' => ['nullable', 'email', 'max:191', 'unique:users,email'],
            'preferred_locale' => ['nullable', Rule::in(['en', 'ar'])],
            'password' => ['required', 'string', 'min:8'],
            'must_change_password' => ['boolean'],
            'roles' => ['array'],
            'roles.*' => ['string', 'exists:roles,name'],
            'direct_permissions' => ['nullable', 'array'],
            'direct_permissions.*' => ['string', 'exists:permissions,name'],
        ]);

        $user = $this->lifecycle->createAndLinkAccount($staff, [
            'username' => $validated['username'],
            'email' => $validated['email'] ?? null,
            'preferred_locale' => $validated['preferred_locale'] ?? app()->getLocale(),
            'password' => $validated['password'],
            'must_change_password' => (bool) ($validated['must_change_password'] ?? true),
            'roles' => array_values($validated['roles'] ?? []),
        ], $actor);

        $directPerms = array_values(array_unique(array_map('strval', (array) ($validated['direct_permissions'] ?? []))));
        if ($directPerms !== []) {
            $user->syncPermissions($directPerms);
            app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
        }

        return back()->with('success', __('User account created and linked successfully.'));
    }

    public function updateTeacherDetails(Request $request, StaffProfile $staff): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $this->authorize('view', $staff);

        $validated = $request->validate([
            'academic_department_id' => ['nullable', 'integer', 'exists:academic_departments,id'],
            'teacher_code' => ['nullable', 'string', 'max:64', Rule::unique('teacher_profiles', 'teacher_code')->ignore($staff->teacherProfile?->id)],
            'specialization_en' => ['nullable', 'string', 'max:191'],
            'specialization_ar' => ['nullable', 'string', 'max:191'],
            'qualifications_summary' => ['nullable', 'string', 'max:2000'],
            'professional_bio' => ['nullable', 'string', 'max:3000'],
            'teaching_philosophy' => ['nullable', 'string', 'max:3000'],
            'preferred_teaching_language' => ['nullable', Rule::in(['ar', 'en', 'both'])],
            'teaching_license_number' => ['nullable', 'string', 'max:100'],
            'teaching_license_expiry_date' => ['nullable', 'date'],
            'profile_status' => ['nullable', Rule::in(['active', 'inactive', 'archived'])],
            'years_of_experience' => ['required', 'integer', 'min:0', 'max:60'],
        ]);

        TeacherProfile::query()->updateOrCreate(
            ['staff_profile_id' => $staff->id],
            $validated,
        );

        $this->audit->log($staff, 'teacher_profile_updated', 'Updated teacher profile details', $actor);

        return back()->with('success', __('Teacher details updated successfully.'));
    }

    public function syncTeachableSubjects(Request $request, StaffProfile $staff): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $this->authorize('view', $staff);

        $validated = $request->validate([
            'subject_ids' => ['array'],
            'subject_ids.*' => ['integer', 'exists:subjects,id'],
            'primary_subject_id' => ['nullable', 'integer'],
        ]);

        $teacher = TeacherProfile::query()->firstOrCreate(['staff_profile_id' => $staff->id]);
        $primaryId = $validated['primary_subject_id'] ?? null;

        $syncData = [];
        foreach ($validated['subject_ids'] ?? [] as $subjectId) {
            $syncData[(int) $subjectId] = [
                'is_primary' => $primaryId !== null && (int) $subjectId === (int) $primaryId,
            ];
        }

        $teacher->teachableSubjects()->sync($syncData);
        $this->audit->log($staff, 'teachable_subjects_updated', 'Updated teachable subjects', $actor, [
            'count' => count($syncData),
        ]);

        return back()->with('success', __('Teachable subjects updated successfully.'));
    }

    public function addQualification(Request $request, StaffProfile $staff): RedirectResponse
    {
        $this->authorize('view', $staff);
        $validated = $request->validate([
            'degree' => ['required', 'string', 'max:150'],
            'institution' => ['required', 'string', 'max:191'],
            'graduation_year' => ['nullable', 'integer', 'min:1950', 'max:2100'],
            'grade_or_honors' => ['nullable', 'string', 'max:100'],
        ]);

        $teacher = TeacherProfile::query()->firstOrCreate(['staff_profile_id' => $staff->id]);
        $teacher->qualifications()->create($validated);

        return back()->with('success', __('Qualification added successfully.'));
    }

    public function addCertification(Request $request, StaffProfile $staff): RedirectResponse
    {
        $this->authorize('view', $staff);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:191'],
            'issuer' => ['required', 'string', 'max:191'],
            'issued_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date'],
        ]);

        $teacher = TeacherProfile::query()->firstOrCreate(['staff_profile_id' => $staff->id]);
        $teacher->certifications()->create($validated);

        return back()->with('success', __('Certification added successfully.'));
    }

    public function addExperience(Request $request, StaffProfile $staff): RedirectResponse
    {
        $this->authorize('view', $staff);
        $validated = $request->validate([
            'organization' => ['required', 'string', 'max:191'],
            'role_title' => ['required', 'string', 'max:150'],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $teacher = TeacherProfile::query()->firstOrCreate(['staff_profile_id' => $staff->id]);
        $teacher->workExperiences()->create($validated);

        return back()->with('success', __('Work experience added successfully.'));
    }
}
