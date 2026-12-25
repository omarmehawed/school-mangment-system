# Graph Report - School Mangment System  (2026-12-24)

## Corpus Check
- cluster-only mode — file stats not available

## Summary
- 5802 nodes · 17631 edges · 240 communities (170 shown, 70 thin omitted)
- Extraction: 97% EXTRACTED · 3% INFERRED · 0% AMBIGUOUS · INFERRED: 460 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `25732c4c`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- Community 0
- Community 1
- Community 2
- Community 3
- Community 4
- Community 5
- Community 6
- Community 7
- Community 8
- Community 9
- Community 10
- Community 11
- Community 12
- Community 13
- Community 14
- Community 15
- Community 16
- Community 17
- Community 18
- Community 19
- Community 20
- Community 21
- Community 22
- Community 23
- Community 24
- Community 25
- Community 26
- Community 27
- Community 28
- Community 29
- Community 30
- Community 31
- Community 32
- Community 33
- Community 34
- Community 35
- Community 36
- Community 37
- Community 38
- Community 39
- Community 40
- Community 41
- Community 42
- Community 43
- Community 44
- Community 45
- Community 46
- Community 47
- Community 48
- Community 49
- Community 50
- Community 51
- Community 52
- Community 53
- Community 54
- Community 55
- Community 56
- Community 57
- Community 58
- Community 59
- Community 60
- Community 61
- Community 62
- Community 63
- Community 64
- Community 65
- Community 66
- Community 67
- Community 68
- Community 69
- Community 70
- Community 71
- Community 72
- Community 73
- Community 74
- Community 75
- Community 76
- Community 77
- Community 78
- Community 79
- Community 80
- Community 81
- Community 82
- Community 83
- Community 84
- Community 85
- Community 86
- Community 87
- Community 88
- Community 89
- Community 90
- Community 91
- Community 92
- Community 93
- Community 94
- Community 95
- Community 96
- Community 97
- Community 98
- Community 99
- Community 100
- Community 101
- Community 102
- Community 103
- Community 104
- Community 105
- Community 106
- Community 107
- Community 108
- Community 109
- Community 110
- Community 111
- Community 112
- Community 113
- Community 114
- Community 115
- Community 116
- Community 117
- Community 118
- Community 119
- Community 120
- Community 121
- Community 122
- Community 123
- Community 124
- Community 125
- Community 126
- Community 127
- Community 128
- Community 130
- Community 131
- Community 132
- Community 133
- Community 134
- Community 135
- Community 136
- Community 137
- Community 138
- Community 139
- Community 140
- Community 141
- Community 142
- Community 143
- Community 144
- Community 145
- Community 146
- Community 147
- Community 148
- Community 149
- Community 150
- Community 151
- Community 152
- Community 153
- Community 154
- Community 155
- Community 156
- Community 157
- Community 158
- Community 159
- Community 160
- Community 161
- Community 162
- Community 163
- Community 164
- Community 165
- Community 167
- Community 168
- Community 169
- Community 170
- Community 171
- Community 172
- Community 173
- Community 174
- Community 175
- Community 176
- Community 177
- Community 178
- Community 179
- Community 180
- Community 181
- Community 182
- Community 183
- Community 184
- Community 185
- Community 186
- Community 188
- Community 189
- Community 190
- Community 191
- Community 192
- Community 193
- Community 194
- Community 195
- Community 196
- Community 198
- Community 199
- Community 200
- Community 201
- Community 202
- Community 203
- Community 204
- Community 205
- Community 206
- Community 207
- Community 208
- Community 209
- Community 210
- Community 211
- Community 212
- Community 213
- Community 214
- Community 215
- Community 216
- Community 217
- Community 218
- Community 219
- Community 220
- Community 221
- Community 222
- Community 223

## God Nodes (most connected - your core abstractions)
1. `User` - 339 edges
2. `useLocale()` - 274 edges
3. `Button()` - 264 edges
4. `useBreadcrumbs()` - 193 edges
5. `Card()` - 190 edges
6. `CardContent()` - 190 edges
7. `PageHeader()` - 187 edges
8. `Input()` - 166 edges
9. `Controller` - 163 edges
10. `Badge()` - 163 edges

## Surprising Connections (you probably didn't know these)
- `{closure#1}()` --references--> `User`  [EXTRACTED]
  database/seeders/E2eSmokeSeeder.php → app/Models/User.php
- `setupAttendanceFixture()` --calls--> `RolesAndPermissionsSeeder`  [EXTRACTED]
  tests/Feature/Attendance/AttendancePhase11Test.php → database/seeders/RolesAndPermissionsSeeder.php
- `{closure#1}()` --calls--> `RolesAndPermissionsSeeder`  [EXTRACTED]
  tests/Feature/Auth/VersionedPermissionSeedingTest.php → database/seeders/RolesAndPermissionsSeeder.php
- `{closure#2}()` --calls--> `RolesAndPermissionsSeeder`  [EXTRACTED]
  tests/Feature/Auth/VersionedPermissionSeedingTest.php → database/seeders/RolesAndPermissionsSeeder.php
- `{closure#2}()` --calls--> `RolesAndPermissionsSeeder`  [EXTRACTED]
  tests/Feature/Hardening/PdfAndXlsxHardeningTest.php → database/seeders/RolesAndPermissionsSeeder.php

## Import Cycles
- None detected.

## Communities (240 total, 70 thin omitted)

### Community 0 - "Community 0"
Cohesion: 0.01
Nodes (47): TeachingPlan, TeachingPlanItem, AttendanceSessionReopen, EarlyDepartureExit, AuthenticationLog, HomeworkAnswer, HomeworkCompletionMark, AcademicTerm (+39 more)

### Community 1 - "Community 1"
Cohesion: 0.04
Nodes (134): @inertiajs/react, lucide-react, react, EmptyStateProps, FormDialogSize, SIZE_CLASSES, FormField(), FormFieldProps (+126 more)

### Community 2 - "Community 2"
Cohesion: 0.03
Nodes (96): EmptyState(), CHART_COLORS, ChartCard(), ChartCardProps, ChartDatum, ChartVariant, PageHeader(), StatCard() (+88 more)

### Community 3 - "Community 3"
Cohesion: 0.03
Nodes (24): AttendanceActionController, LearningActionController, BranchController, LeaveController, StaffClassificationController, BehavioralIncidentController, BehaviorAndSummonsHubController, FollowUpActionController (+16 more)

### Community 4 - "Community 4"
Cohesion: 0.02
Nodes (21): RecordStatus, Active, Archived, Inactive, {closure#7}(), Curriculum, CurriculumUnit, CurriculumVersion (+13 more)

### Community 5 - "Community 5"
Cohesion: 0.02
Nodes (16): AcademicClassController, AcademicDashboardController, AcademicDepartmentController, ClassroomController, CurriculumController, EducationalStageController, GradeLevelController, SubjectCategoryController (+8 more)

### Community 6 - "Community 6"
Cohesion: 0.03
Nodes (29): {closure#1}(), StaffStatus, Active, Archived, OnLeave, Resigned, Suspended, Terminated (+21 more)

### Community 7 - "Community 7"
Cohesion: 0.03
Nodes (18): Controller, LocaleController, AttendancePolicyController, DepartmentController, GradingPolicyController, ModuleSettingsController, SchoolBrandingController, SchoolCalendarController (+10 more)

### Community 8 - "Community 8"
Cohesion: 0.03
Nodes (37): HomeworkSubmissionType, File, Mixed, NoSubmission, Objective, Text, QuestionType, Essay (+29 more)

### Community 9 - "Community 9"
Cohesion: 0.02
Nodes (26): {closure#11}(), {closure#14}(), BranchGradeLevel, Classroom, GradeLevel, SchoolClass, SubjectOffering, Branch (+18 more)

### Community 10 - "Community 10"
Cohesion: 0.03
Nodes (25): User, {closure#12}(), AcademicDepartment, AcademicDepartmentPolicy, {closure#3}(), {closure#5}(), Role, RolePolicy (+17 more)

### Community 11 - "Community 11"
Cohesion: 0.03
Nodes (21): EducationalStage, SchoolDepartment, EmployeeBranchAssignment, EmployeeCertification, EmployeeDocumentType, EmployeeQualification, EmploymentRecord, EmploymentType (+13 more)

### Community 12 - "Community 12"
Cohesion: 0.04
Nodes (46): @tanstack/react-table, LtrText(), PaginationLink, Input(), useInstantSearch(), AcademicDepartmentsPage(), DeptRow, Props (+38 more)

### Community 13 - "Community 13"
Cohesion: 0.03
Nodes (61): SECTIONS, TimetableSection, TimetableWorkspaceNav(), ASSIGNMENT_ROLE_LABELS, assignmentRoleLabel(), AVAILABILITY_POLICY_LABELS, availabilityPolicyLabel(), CLASSROOM_TYPE_LABELS (+53 more)

### Community 14 - "Community 14"
Cohesion: 0.05
Nodes (12): ProfileController, BranchAcademicController, AccountStatusPageController, ForcePasswordChangeController, RoleManagementController, {closure#2}(), {closure#3}(), UserManagementController (+4 more)

### Community 15 - "Community 15"
Cohesion: 0.05
Nodes (14): ExceptionType, Cancelled, Moved, RoomChanged, TimeAdjusted, BasicTimingsController, ClassPlanningController, TimetableBuilderController (+6 more)

### Community 16 - "Community 16"
Cohesion: 0.04
Nodes (34): ConfirmDialog(), FormDialog(), DialogHeader(), EducationalStagesPage(), AttendanceHub(), persistDraft(), BranchOpt, ClassOpt (+26 more)

### Community 17 - "Community 17"
Cohesion: 0.09
Nodes (25): @laravel/passkeys, InputError(), LanguageSwitcher(), PasskeyRegistration(), Props, PasskeyVerify(), Props, PasswordInput() (+17 more)

### Community 18 - "Community 18"
Cohesion: 0.04
Nodes (36): AttendanceCalendarGrid(), CalendarRecord, STATUS_COLORS, interpolate(), resolveLocalizedField(), useLocale(), enumLabel(), localized() (+28 more)

### Community 19 - "Community 19"
Cohesion: 0.04
Nodes (25): {closure#1}(), {closure#2}(), {closure#1}(), {closure#1}(), {closure#2}(), {closure#1}(), {closure#2}(), {closure#1}() (+17 more)

### Community 20 - "Community 20"
Cohesion: 0.04
Nodes (17): AuthorizedPickup, StudentWithdrawalCase, {closure#2}(), {closure#1}(), StudentStatus, Active, Archived, Graduated (+9 more)

### Community 21 - "Community 21"
Cohesion: 0.08
Nodes (48): AppHeader(), mainNavItems, Props, rightNavItems, Breadcrumbs(), Avatar(), AvatarFallback(), AvatarImage() (+40 more)

### Community 22 - "Community 22"
Cohesion: 0.06
Nodes (50): {closure#1}(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#15}(), {closure#16}() (+42 more)

### Community 23 - "Community 23"
Cohesion: 0.05
Nodes (8): {closure#3}(), StudentAffairsCaseController, StudentCertificateController, StudentRequestController, {closure#1}(), StudentCertificate, StudentAffairsService, PublicAdmissionController

### Community 24 - "Community 24"
Cohesion: 0.05
Nodes (8): {closure#2}(), AdmissionApplication, AdmissionFormSetting, Guardian, StudentGuardian, AdmissionWorkflowService, {closure#4}(), {closure#5}()

### Community 25 - "Community 25"
Cohesion: 0.09
Nodes (43): AppSidebar(), NavFooter(), NavMain(), NavUser(), Collapsible(), CollapsibleContent(), CollapsibleTrigger(), SidebarContent() (+35 more)

### Community 26 - "Community 26"
Cohesion: 0.05
Nodes (21): {closure#2}(), BehavioralIncidentCategory, DisciplinaryActionReview, DisciplinaryActionType, FollowUpAction, StudentAffairsCaseType, StudentAffairsNote, StudentAffairsSetting (+13 more)

### Community 27 - "Community 27"
Cohesion: 0.05
Nodes (6): AdmissionApplicationController, {closure#3}(), StudentImportExportController, AdmissionService, {closure#1}(), StudentNumberService

### Community 28 - "Community 28"
Cohesion: 0.08
Nodes (29): DeleteUser(), Heading(), EmptyState(), ManagePasskeys(), Props, PasskeyItem(), Props, TwoFactorSetupModal() (+21 more)

### Community 29 - "Community 29"
Cohesion: 0.05
Nodes (20): AppSidebarHeader(), YearContextProp, NotificationCategory, NotificationItem, GlobalSearchTrigger(), ThemeToggle(), Badge(), badgeVariants (+12 more)

### Community 30 - "Community 30"
Cohesion: 0.06
Nodes (19): CurriculumLearningObjective, StudentDocumentType, StudentImportBatch, DatabaseSeeder, DemoAcademicSeeder, DemoSchoolSetupSeeder, DemoStudentsSeeder, DemoTimetableSeeder (+11 more)

### Community 31 - "Community 31"
Cohesion: 0.05
Nodes (11): {closure#1}(), {closure#10}(), {closure#12}(), {closure#27}(), {closure#29}(), {closure#30}(), {closure#36}(), {closure#37}() (+3 more)

### Community 32 - "Community 32"
Cohesion: 0.07
Nodes (15): {closure#1}(), LeaveRequestStatus, Approved, Cancelled, Draft, Rejected, Submitted, LeaveBalance (+7 more)

### Community 33 - "Community 33"
Cohesion: 0.07
Nodes (19): input-otp, ManageTwoFactor(), Props, GridScanIcon(), Props, TwoFactorSetupStep(), TwoFactorVerificationStep(), InputOTP (+11 more)

### Community 34 - "Community 34"
Cohesion: 0.10
Nodes (14): GuardianAttendanceController, AttendanceCalendarGuard, AttendanceFollowUpService, AttendanceNotificationService, AttendancePolicyResolver, AttendanceRegisterService, {closure#3}(), {closure#4}() (+6 more)

### Community 35 - "Community 35"
Cohesion: 0.12
Nodes (26): LearningGradingTab(), Props, LearningHomeworkTab(), Props, LearningReportsTab(), Props, REPORT_TYPES, LearningResourcesTab() (+18 more)

### Community 36 - "Community 36"
Cohesion: 0.09
Nodes (31): sonner, withApp(), AppearanceToggleTab(), Toaster(), TooltipProvider(), Appearance, applyTheme(), getStoredAppearance() (+23 more)

### Community 37 - "Community 37"
Cohesion: 0.09
Nodes (29): PageLoader(), TableSkeleton(), NotificationDropdown(), DataTable(), DataTableProps, DropdownMenu(), DropdownMenuCheckboxItem(), DropdownMenuContent() (+21 more)

### Community 38 - "Community 38"
Cohesion: 0.05
Nodes (8): SchoolCalendarEvent, {closure#3}(), {closure#4}(), {closure#1}(), {closure#1}(), {closure#3}(), ParentSummons, {closure#4}()

### Community 39 - "Community 39"
Cohesion: 0.08
Nodes (11): AcademicServiceProvider, AttendanceServiceProvider, AuthModuleServiceProvider, CoreServiceProvider, LearningServiceProvider, SchoolSetupServiceProvider, StaffServiceProvider, StudentAffairsServiceProvider (+3 more)

### Community 40 - "Community 40"
Cohesion: 0.06
Nodes (6): TeacherAbsenceQueryContract, {closure#11}(), {closure#15}(), {closure#16}(), {closure#26}(), ApprovedLeaveTeacherAbsenceQuery

### Community 41 - "Community 41"
Cohesion: 0.07
Nodes (20): HomeworkStatus, Archived, Closed, Draft, Published, Scheduled, PublicationStatus, Draft (+12 more)

### Community 42 - "Community 42"
Cohesion: 0.06
Nodes (9): TeacherAvailabilityRule, AvailabilityPolicy, BranchHoursAvailable, RequireExplicitRules, {closure#4}(), TimetableEntry, TimetableSetting, {closure#6}() (+1 more)

### Community 43 - "Community 43"
Cohesion: 0.07
Nodes (10): ExcuseStatus, Approved, Rejected, Submitted, AttendanceExcuse, {closure#1}(), AttendanceEventNotification, LearningEventNotification (+2 more)

### Community 45 - "Community 45"
Cohesion: 0.06
Nodes (17): ClassroomType, ArtRoom, Auditorium, ComputerLab, Laboratory, Other, ScienceLab, SportsHall (+9 more)

### Community 46 - "Community 46"
Cohesion: 0.10
Nodes (7): {closure#10}(), {closure#4}(), {closure#7}(), GlobalSearchController, AttendanceHubController, AttendanceReportService, AttendanceScopeService

### Community 47 - "Community 47"
Cohesion: 0.13
Nodes (18): AppContent(), Props, AppLogo(), AppLogoIcon(), AppShell(), Props, SidebarInset(), SidebarProvider() (+10 more)

### Community 48 - "Community 48"
Cohesion: 0.12
Nodes (4): HealthChecker, SystemHealthService, HealthCheckResult, run()

### Community 49 - "Community 49"
Cohesion: 0.07
Nodes (3): {closure#15}(), AcademicDepartmentHead, AcademicDepartmentResponsibility

### Community 50 - "Community 50"
Cohesion: 0.07
Nodes (16): SubmissionStatus, Draft, Graded, LateSubmitted, ResubmissionRequired, Returned, Submitted, UnderReview (+8 more)

### Community 51 - "Community 51"
Cohesion: 0.12
Nodes (7): CreateNewUser, ResetUserPassword, PasswordValidationRules, ProfileValidationRules, PasswordUpdateRequest, ProfileDeleteRequest, ProfileUpdateRequest

### Community 52 - "Community 52"
Cohesion: 0.07
Nodes (17): AuthEventType, AccountActivated, AccountArchived, AccountCreated, AccountDisabled, AccountSuspended, AdminCreated, LoginBlockedStatus (+9 more)

### Community 53 - "Community 53"
Cohesion: 0.10
Nodes (11): {closure#1}(), {closure#2}(), FloorSupervisorAssignment, {closure#1}(), {closure#2}(), {closure#4}(), {closure#5}(), {closure#6}() (+3 more)

### Community 54 - "Community 54"
Cohesion: 0.07
Nodes (12): ChangeRequestStatus, Approved, Countered, Pending, Rejected, TimetableVersionStatus, Approved, Archived (+4 more)

### Community 55 - "Community 55"
Cohesion: 0.07
Nodes (28): dependencies, clsx@^2.1.1, @inertiajs/react@^3.0.0, input-otp@^1.4.2, @laravel/passkeys@^0.2.0, lucide-react@^0.475.0, @radix-ui/react-slot@^1.2.3, @radix-ui/react-toggle@^1.1.2 (+20 more)

### Community 56 - "Community 56"
Cohesion: 0.08
Nodes (4): SecurityController, AdmissionPeriodController, GuardianController, StudentDashboardController

### Community 57 - "Community 57"
Cohesion: 0.09
Nodes (15): SessionStatus, Approved, Locked, Open, Submitted, SupervisionReason, NoTeacherAssigned, Other (+7 more)

### Community 58 - "Community 58"
Cohesion: 0.10
Nodes (8): SupervisionStatus, Active, Ended, HandedOver, AttendanceHandover, ClassSupervisionSession, {closure#1}(), FloorSupervisionService

### Community 59 - "Community 59"
Cohesion: 0.09
Nodes (12): CorrectionStatus, Approved, Pending, Rejected, HandoverStatus, Pending, Received, Returned (+4 more)

### Community 60 - "Community 60"
Cohesion: 0.26
Nodes (6): AutoLockAttendanceSessionsJob, DetectAttendanceThresholdAlertsJob, DetectMissingAttendanceRegistersJob, CloseExpiredHomeworkJob, NotifyHomeworkDueSoonJob, PublishScheduledLearningContentJob

### Community 61 - "Community 61"
Cohesion: 0.12
Nodes (3): GuardianSummonsController, ParentRelationsController, ParentSummonsWorkflowService

### Community 62 - "Community 62"
Cohesion: 0.11
Nodes (4): TimetableVersionPublished, TimetableVersion, {closure#1}(), {closure#4}()

### Community 63 - "Community 63"
Cohesion: 0.13
Nodes (23): AdmissionApply(), buildPayload(), handleEmergencyModeChange(), handleFileUpload(), handleResume(), handleSiblingLookup(), handleSubmit(), relLabel() (+15 more)

### Community 64 - "Community 64"
Cohesion: 0.11
Nodes (9): EarlyDepartureStatus, Approved, Cancelled, Completed, Rejected, Requested, {closure#2}(), {closure#3}() (+1 more)

### Community 65 - "Community 65"
Cohesion: 0.12
Nodes (4): BranchContext, {closure#1}(), {closure#2}(), SessionBranchContext

### Community 66 - "Community 66"
Cohesion: 0.10
Nodes (10): RecordedStatus, Absent, Late, Present, SessionType, Daily, Period, AttendanceRecord (+2 more)

### Community 67 - "Community 67"
Cohesion: 0.15
Nodes (5): GuardianLearningController, LearningHubController, LearningProgressService, LearningReportService, LearningScopeService

### Community 68 - "Community 68"
Cohesion: 0.11
Nodes (6): {closure#15}(), {closure#31}(), {closure#1}(), Homework, {closure#1}(), {closure#19}()

### Community 69 - "Community 69"
Cohesion: 0.10
Nodes (4): LearningContentSet, LearningUnit, {closure#2}(), {closure#4}()

### Community 70 - "Community 70"
Cohesion: 0.10
Nodes (6): ClassTeacherAssignment, TeachingAssignment, {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}()

### Community 71 - "Community 71"
Cohesion: 0.15
Nodes (5): RegistrationTest, DashboardTest, ExampleTest, TestCase, ExampleTest

### Community 72 - "Community 72"
Cohesion: 0.09
Nodes (21): @radix-ui/react-avatar@^1.1.3, @radix-ui/react-label@^2.1.2, @radix-ui/react-select@^2.1.6, @radix-ui/react-separator@^1.1.2, @radix-ui/react-toggle-group@^1.1.2, @tiptap/extension-image@^3.35.3, @tiptap/starter-kit@^3.35.3, vite@npm:@voidzero-dev/vite-plus-core@8.3.... (+13 more)

### Community 73 - "Community 73"
Cohesion: 0.12
Nodes (5): TwoFactorAuthenticationRequest, StoreRoleRequest, StoreUserRequest, UpdateRoleRequest, UpdateUserRequest

### Community 75 - "Community 75"
Cohesion: 0.18
Nodes (3): HomeworkService, HtmlSanitizerService, LearningNotificationService

### Community 76 - "Community 76"
Cohesion: 0.11
Nodes (13): PeriodType, Activity, Assembly, Break, Free, Lunch, Other, PrayerBreak (+5 more)

### Community 78 - "Community 78"
Cohesion: 0.10
Nodes (20): runs-on, steps, jobs, ci, name, on, pull_request, push (+12 more)

### Community 79 - "Community 79"
Cohesion: 0.15
Nodes (12): Separator(), SwitchProps, IsCurrentOrParentUrlFn, IsCurrentUrlFn, useCurrentUrl(), isCurrentOrParentUrl(), isCurrentUrl(), whenCurrentUrl() (+4 more)

### Community 80 - "Community 80"
Cohesion: 0.14
Nodes (9): AuthorizationScope, BranchScoped, ClassScoped, SchoolWide, {closure#2}(), {closure#4}(), PermissionCatalog, RoleCatalog (+1 more)

### Community 81 - "Community 81"
Cohesion: 0.14
Nodes (4): {closure#33}(), {closure#9}(), StudentLearningController, Lesson

### Community 83 - "Community 83"
Cohesion: 0.12
Nodes (16): DeliveryMode, Activity, Hybrid, InPerson, Lab, OnlineSync, EntryType, Activity (+8 more)

### Community 84 - "Community 84"
Cohesion: 0.15
Nodes (8): TimetableTemplatePeriod, {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}(), {closure#9}(), {closure#1}()

### Community 85 - "Community 85"
Cohesion: 0.11
Nodes (13): AdmissionApplicationStatus, Accepted, Cancelled, Draft, PendingDocuments, Rejected, Submitted, UnderReview (+5 more)

### Community 86 - "Community 86"
Cohesion: 0.20
Nodes (5): ApplicationException, ExternalIntegrationException, InvalidOperationException, {closure#4}(), {closure#1}()

### Community 87 - "Community 87"
Cohesion: 0.11
Nodes (16): {closure#1}(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#15}(), {closure#16}() (+8 more)

### Community 88 - "Community 88"
Cohesion: 0.20
Nodes (14): class-variance-authority@^0.7.1, class-variance-authority, AlertError(), ErrorState(), ErrorStateProps, Alert(), AlertDescription(), AlertTitle() (+6 more)

### Community 89 - "Community 89"
Cohesion: 0.11
Nodes (3): ClassSubjectRequirement, TimetableChangeLog, TimetableEntryTeacher

### Community 90 - "Community 90"
Cohesion: 0.11
Nodes (17): aliases, components, hooks, lib, ui, utils, iconLibrary, rsc (+9 more)

### Community 92 - "Community 92"
Cohesion: 0.12
Nodes (7): AccountStatus, Active, Archived, Disabled, PendingActivation, Suspended, {closure#1}()

### Community 93 - "Community 93"
Cohesion: 0.21
Nodes (8): ConflictSeverity, Hard, Soft, {closure#13}(), {closure#5}(), TimetableConflictDetector, {closure#1}(), TimetableGeneratorService

### Community 94 - "Community 94"
Cohesion: 0.17
Nodes (13): MergedBlock, SchedulePeriod, ScheduleProjection, ScheduleRenderer(), Props, Props, AvailabilityPayload, ClassOption (+5 more)

### Community 95 - "Community 95"
Cohesion: 0.14
Nodes (3): AppHealthCheckCommand, {closure#1}(), CreateSchoolAdministratorCommand

### Community 96 - "Community 96"
Cohesion: 0.22
Nodes (4): HandleAppearance, ApplyUserLocale, EnsureAccountIsActive, EnsurePasswordChanged

### Community 97 - "Community 97"
Cohesion: 0.13
Nodes (11): {closure#1}(), EmploymentRecordStatus, Active, Completed, OnLeave, Pending, Resigned, Retired (+3 more)

### Community 98 - "Community 98"
Cohesion: 0.12
Nodes (13): {closure#1}(), SummonsStatus, Acknowledged, Approved, Attended, Cancelled, Closed, Draft (+5 more)

### Community 99 - "Community 99"
Cohesion: 0.12
Nodes (13): {closure#1}(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}() (+5 more)

### Community 100 - "Community 100"
Cohesion: 0.12
Nodes (15): compilerOptions, allowJs, esModuleInterop, forceConsistentCasingInFileNames, isolatedModules, jsx, module, moduleResolution (+7 more)

### Community 101 - "Community 101"
Cohesion: 0.13
Nodes (15): optionalDependencies, @laravel/multiplex@^0.4.1, lightningcss-linux-x64-gnu@^1.29.1, lightningcss-win32-x64-msvc@^1.29.1, @rollup/rollup-linux-x64-gnu@4.9.5, @rollup/rollup-win32-x64-msvc@4.9.5, @tailwindcss/oxide-linux-x64-gnu@^4.0.1, @tailwindcss/oxide-win32-x64-msvc@^4.0.1 (+7 more)

### Community 102 - "Community 102"
Cohesion: 0.19
Nodes (3): VerifyQueueConnectivityJob, {closure#4}(), {closure#5}()

### Community 103 - "Community 103"
Cohesion: 0.14
Nodes (10): CalendarEventType, AcademicEvent, ImportantDate, OfficialHoliday, Other, PublicHoliday, SchoolClosure, SchoolEvent (+2 more)

### Community 104 - "Community 104"
Cohesion: 0.14
Nodes (10): {closure#1}(), DisciplinaryStatus, Active, Appealed, Approved, Cancelled, Completed, Overturned (+2 more)

### Community 107 - "Community 107"
Cohesion: 0.20
Nodes (6): {closure#1}(), PasswordConfirmationTest, {closure#1}(), {closure#1}(), {closure#2}(), {closure#6}()

### Community 108 - "Community 108"
Cohesion: 0.14
Nodes (11): {closure#1}(), {closure#10}(), {closure#11}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}() (+3 more)

### Community 109 - "Community 109"
Cohesion: 0.14
Nodes (11): devDependencies, @laravel/vite-plugin-wayfinder@^0.1.3, oxc-transform-react@^0.156.0, @playwright/test@^1.66.1, @types/node@^22.13.5, vite-plus@1.8.0, @laravel/vite-plugin-wayfinder, oxc-transform-react (+3 more)

### Community 111 - "Community 111"
Cohesion: 0.15
Nodes (9): {closure#1}(), ContractStatus, Active, Draft, Expired, Expiring, PendingApproval, Renewed (+1 more)

### Community 112 - "Community 112"
Cohesion: 0.17
Nodes (9): CaseStatus, Cancelled, Closed, InProgress, Open, PendingInformation, Resolved, UnderReview (+1 more)

### Community 113 - "Community 113"
Cohesion: 0.15
Nodes (10): {closure#1}(), RequestStatus, Approved, Cancelled, Completed, InProgress, PendingInformation, Rejected (+2 more)

### Community 114 - "Community 114"
Cohesion: 0.15
Nodes (13): scripts, ci:check, dev, lint, lint:check, post-autoload-dump, post-create-project-cmd, post-root-package-install (+5 more)

### Community 115 - "Community 115"
Cohesion: 0.17
Nodes (9): {closure#1}(), IncidentStatus, AwaitingStatements, Closed, Dismissed, PendingDecision, Reported, Resolved (+1 more)

### Community 116 - "Community 116"
Cohesion: 0.20
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 117 - "Community 117"
Cohesion: 0.17
Nodes (11): autoload-dev, psr-4, description, keywords, license, minimum-stability, name, prefer-stable (+3 more)

### Community 118 - "Community 118"
Cohesion: 0.17
Nodes (9): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}() (+1 more)

### Community 119 - "Community 119"
Cohesion: 0.17
Nodes (11): default-days, patterns, github-actions, interval, updates, cooldown, directory, groups (+3 more)

### Community 121 - "Community 121"
Cohesion: 0.17
Nodes (6): AuthLogRow, PermissionOption, Props, RoleOption, SessionRow, UsersShow()

### Community 122 - "Community 122"
Cohesion: 0.18
Nodes (8): {closure#1}(), SubjectType, CoCurricular, Core, Elective, Optional, Practical, Theoretical

### Community 123 - "Community 123"
Cohesion: 0.18
Nodes (5): CompletionMarkState, Done, NotDone, Partial, HomeworkScoreSummaryService

### Community 124 - "Community 124"
Cohesion: 0.18
Nodes (8): {closure#1}(), SchoolClassification, International, Language, National, Other, Private, Public

### Community 125 - "Community 125"
Cohesion: 0.18
Nodes (8): {closure#1}(), ContractType, Contractor, FixedTerm, Hourly, PartTime, Permanent, Probation

### Community 126 - "Community 126"
Cohesion: 0.18
Nodes (8): {closure#1}(), DocumentCategory, Certificate, Contract, Cv, Id, Other, Qualification

### Community 128 - "Community 128"
Cohesion: 0.18
Nodes (7): CertificateStatus, Cancelled, Draft, Generated, Issued, Reissued, {closure#1}()

### Community 130 - "Community 130"
Cohesion: 0.18
Nodes (8): {closure#1}(), StudentDocumentStatus, Accepted, Expired, Missing, Rejected, UnderReview, Uploaded

### Community 132 - "Community 132"
Cohesion: 0.18
Nodes (11): require-dev, fakerphp/faker, larastan/larastan, laravel/pail, laravel/pao, laravel/pint, mockery/mockery, nunomaduro/collision (+3 more)

### Community 135 - "Community 135"
Cohesion: 0.20
Nodes (7): AcademicYearStatus, Active, Archived, Closed, Draft, Planned, {closure#1}()

### Community 136 - "Community 136"
Cohesion: 0.20
Nodes (7): {closure#1}(), GradingSystem, Descriptive, Letter, Numerical, PassFail, Percentage

### Community 137 - "Community 137"
Cohesion: 0.20
Nodes (10): require, inertiajs/inertia-laravel, laravel/chisel, laravel/fortify, laravel/framework, laravel/horizon, laravel/tinker, laravel/wayfinder (+2 more)

### Community 138 - "Community 138"
Cohesion: 0.20
Nodes (7): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}()

### Community 139 - "Community 139"
Cohesion: 0.22
Nodes (6): {closure#1}(), CurriculumVersionStatus, Active, Archived, Draft, Retired

### Community 140 - "Community 140"
Cohesion: 0.22
Nodes (6): {closure#1}(), SchoolStatus, Active, Archived, SetupIncomplete, TemporarilyClosed

### Community 141 - "Community 141"
Cohesion: 0.22
Nodes (6): {closure#1}(), StaffType, Administrative, Other, Support, Teacher

### Community 142 - "Community 142"
Cohesion: 0.22
Nodes (6): {closure#1}(), VerificationStatus, Pending, Rejected, RequiresReview, Verified

### Community 143 - "Community 143"
Cohesion: 0.22
Nodes (6): AdmissionPeriodStatus, Closed, Draft, Open, Suspended, {closure#1}()

### Community 144 - "Community 144"
Cohesion: 0.22
Nodes (5): {closure#1}(), TransferApprovalStatus, Approved, Pending, Rejected

### Community 146 - "Community 146"
Cohesion: 0.22
Nodes (3): Locale, Ar, En

### Community 148 - "Community 148"
Cohesion: 0.22
Nodes (6): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}()

### Community 149 - "Community 149"
Cohesion: 0.22
Nodes (6): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}()

### Community 150 - "Community 150"
Cohesion: 0.22
Nodes (6): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}()

### Community 151 - "Community 151"
Cohesion: 0.22
Nodes (6): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}()

### Community 153 - "Community 153"
Cohesion: 0.22
Nodes (8): @inertiajs/vite@^3.0.0, laravel-vite-plugin@^3.0.0, @tailwindcss/vite@^4.1.11, @vitejs/plugin-react@^6.2.0, @inertiajs/vite, laravel-vite-plugin, @tailwindcss/vite, @vitejs/plugin-react

### Community 156 - "Community 156"
Cohesion: 0.25
Nodes (5): {closure#1}(), OfferingType, Elective, Optional, Required

### Community 157 - "Community 157"
Cohesion: 0.25
Nodes (5): AttendanceMode, Both, Daily, Period, {closure#1}()

### Community 158 - "Community 158"
Cohesion: 0.25
Nodes (5): AvailabilityType, Available, Preferred, Unavailable, {closure#1}()

### Community 159 - "Community 159"
Cohesion: 0.25
Nodes (5): {closure#1}(), NoteVisibility, GeneralInternal, HighlyRestricted, Restricted

### Community 160 - "Community 160"
Cohesion: 0.25
Nodes (5): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}()

### Community 161 - "Community 161"
Cohesion: 0.25
Nodes (5): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}()

### Community 162 - "Community 162"
Cohesion: 0.25
Nodes (5): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}()

### Community 163 - "Community 163"
Cohesion: 0.25
Nodes (5): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}()

### Community 164 - "Community 164"
Cohesion: 0.25
Nodes (5): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}()

### Community 165 - "Community 165"
Cohesion: 0.25
Nodes (5): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}()

### Community 167 - "Community 167"
Cohesion: 0.25
Nodes (8): scripts, build, build:ssr, check, check:fix, dev, test:e2e, types:check

### Community 168 - "Community 168"
Cohesion: 0.29
Nodes (4): {closure#1}(), FloorSupervisorScopeType, Classes, Floor

### Community 170 - "Community 170"
Cohesion: 0.29
Nodes (7): pestphp/pest-plugin, php-http/discovery, config, allow-plugins, optimize-autoloader, preferred-install, sort-packages

### Community 171 - "Community 171"
Cohesion: 0.29
Nodes (4): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}()

### Community 172 - "Community 172"
Cohesion: 0.29
Nodes (4): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}()

### Community 173 - "Community 173"
Cohesion: 0.29
Nodes (4): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}()

### Community 174 - "Community 174"
Cohesion: 0.29
Nodes (4): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}()

### Community 175 - "Community 175"
Cohesion: 0.29
Nodes (4): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}()

### Community 176 - "Community 176"
Cohesion: 0.29
Nodes (4): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}()

### Community 177 - "Community 177"
Cohesion: 0.29
Nodes (4): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}()

### Community 179 - "Community 179"
Cohesion: 0.33
Nodes (4): FileUpload(), handleFiles(), onDrop(), FileUploadProps

### Community 181 - "Community 181"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 182 - "Community 182"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 183 - "Community 183"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 184 - "Community 184"
Cohesion: 0.47
Nodes (3): {closure#1}(), {closure#2}(), parseTsTranslationDictionary()

### Community 185 - "Community 185"
Cohesion: 0.40
Nodes (5): autoload, psr-4, App\\, Database\\Factories\\, Database\\Seeders\\

### Community 186 - "Community 186"
Cohesion: 0.40
Nodes (5): extra, laravel, post-create-project, dont-discover, installer

### Community 188 - "Community 188"
Cohesion: 0.40
Nodes (4): AssignedUser, PermissionItem, Props, RoleModel

### Community 189 - "Community 189"
Cohesion: 0.60
Nodes (3): fail(), ok(), check-database.sh script

### Community 190 - "Community 190"
Cohesion: 0.70
Nodes (4): fail(), ok(), check-environment.sh script, warn()

### Community 191 - "Community 191"
Cohesion: 0.70
Nodes (4): fail(), ok(), check-services.sh script, warn()

### Community 192 - "Community 192"
Cohesion: 0.50
Nodes (3): RegisterDefaultMode, Blank, PrefillPresent

### Community 194 - "Community 194"
Cohesion: 0.50
Nodes (3): E2E_BASE_URL, E2E_PASSWORD, run-e2e.sh script

## Knowledge Gaps
- **323 isolated node(s):** `AcademicEvent`, `ImportantDate`, `OfficialHoliday`, `Other`, `PublicHoliday` (+318 more)
  These have ≤1 connection - possible missing edges. (Counts symbols only; 2061 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **70 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `User` connect `Community 10` to `Community 0`, `Community 3`, `Community 4`, `Community 6`, `Community 7`, `Community 8`, `Community 9`, `Community 11`, `Community 14`, `Community 15`, `Community 20`, `Community 23`, `Community 24`, `Community 26`, `Community 27`, `Community 30`, `Community 31`, `Community 32`, `Community 34`, `Community 38`, `Community 41`, `Community 43`, `Community 46`, `Community 49`, `Community 50`, `Community 51`, `Community 52`, `Community 53`, `Community 56`, `Community 57`, `Community 58`, `Community 59`, `Community 61`, `Community 62`, `Community 64`, `Community 65`, `Community 67`, `Community 68`, `Community 69`, `Community 70`, `Community 71`, `Community 73`, `Community 74`, `Community 75`, `Community 77`, `Community 81`, `Community 89`, `Community 92`, `Community 95`, `Community 107`, `Community 110`, `Community 120`, `Community 123`, `Community 127`, `Community 129`, `Community 133`, `Community 152`, `Community 154`, `Community 155`, `Community 169`, `Community 178`, `Community 180`?**
  _High betweenness centrality (0.108) - this node is a cross-community bridge._
- **What connects `AcademicEvent`, `ImportantDate`, `OfficialHoliday` to the rest of the system?**
  _323 weakly-connected nodes found - possible missing edges._
- **Should `Community 0` be split into smaller, more focused modules?**
  _Cohesion score 0.013961477119371856 - nodes in this community are weakly interconnected._
- **Why does `Controller` connect `Community 7` to `Community 3`, `Community 4`, `Community 5`, `Community 6`, `Community 8`, `Community 9`, `Community 11`, `Community 14`, `Community 15`, `Community 20`, `Community 23`, `Community 24`, `Community 27`, `Community 31`, `Community 34`, `Community 38`, `Community 40`, `Community 41`, `Community 45`, `Community 46`, `Community 49`, `Community 54`, `Community 56`, `Community 61`, `Community 64`, `Community 67`, `Community 81`, `Community 83`, `Community 127`, `Community 129`, `Community 131`?**
  _High betweenness centrality (0.022) - this node is a cross-community bridge._
- **Should `Community 1` be split into smaller, more focused modules?**
  _Cohesion score 0.04121348095400673 - nodes in this community are weakly interconnected._
- **Why does `StaffProfile` connect `Community 6` to `Community 0`, `Community 3`, `Community 4`, `Community 7`, `Community 8`, `Community 9`, `Community 10`, `Community 11`, `Community 14`, `Community 23`, `Community 24`, `Community 26`, `Community 32`, `Community 39`, `Community 46`, `Community 53`, `Community 61`, `Community 127`?**
  _High betweenness centrality (0.013) - this node is a cross-community bridge._
- **Should `Community 2` be split into smaller, more focused modules?**
  _Cohesion score 0.03163615853971184 - nodes in this community are weakly interconnected._