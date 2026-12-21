# PHASE 07 INITIAL AUDIT — STAFF & TEACHER MANAGEMENT

**Audit Date:** 2026-12-21  
**Module:** `app/Modules/Staff/` (`staff`)

---

## 1. Existing Infrastructure Audited & Reuse Decisions

| Existing Area | Inspected Entities | Reuse vs. New Decision |
|---|---|---|
| **Phase 06 (`Academic`)** | `SchoolClass`, `Subject`, `SubjectOffering`, `GradeLevel`, `AcademicDepartment` | **REUSE directly.** `school_classes` has no teacher or class-teacher columns. Create dedicated `teaching_assignments` and `class_teacher_assignments` tables in Phase 07 referencing `school_classes.id`, `subjects.id`, `academic_years.id`, `academic_terms.id` to preserve full history. Validate subject-grade compatibility against `subject_offerings`. |
| **Phase 05 (`SchoolSetup`)** | `Branch`, `SchoolDepartment`, `AcademicYear`, `AcademicTerm`, `SchoolSchedule`, `SchoolCalendarEvent`, `user_branch_assignments` | **REUSE directly.** `staff_profiles` references `branches.id` and `school_departments.id`. Leave day calculations reuse `SchoolSchedule::working_days` (branch override → school default) and published holiday `SchoolCalendarEvent` records (`isHoliday()`). |
| **Phase 03 (`Auth`)** | `User`, `Role`, `Permission`, `RoleCatalog` (24 roles), `PermissionCatalog`, `SessionManagementService`, `AuthenticationLogService`, `RoleGovernanceService`, `BranchContext` | **REUSE directly.** Account linking/creation uses `User`, `AccountStatus`, `SessionManagementService::revokeAllSessions()`, and `RoleGovernanceService` privilege-escalation guards. Extend `PermissionCatalog` and `RoleCatalog` idempotently with all 26 Phase 07 permissions. |
| **Module Registry** | `app/Modules/SchoolSetup/Support/ModuleRegistry.php` | **EXTEND.** Register `academic` (core, available), `staff` (core, available), and `hr_payroll` (optional, `not_yet_implemented`, disabled by default, requires `staff`). |
| **File Storage** | `app/Shared/Support/StoragePaths.php` (`DISK_PRIVATE = 'local'`, `DISK_PUBLIC = 'public'`) | **REUSE.** Store all staff documents, contract files, qualification certificates, and leave attachments exclusively on `StoragePaths::DISK_PRIVATE` (`staff/documents/`, `staff/contracts/`, `staff/leave/`) served only via authorized download controller. Store profile photos on `DISK_PUBLIC` (`staff-photos/`). |
| **Audit Logging** | `AuthenticationLogService` (`authentication_logs`) | **REUSE + EXTEND.** Continue recording auth/account/session events in `authentication_logs`, and add `staff_activity_logs` for domain-specific staff audit events (profile updates, status transitions with reason, account linking, contracts, document downloads, leave approvals) rendered in the Staff Show Activity tab. |

---

## 2. Phase 07 Schema Plan (Additive Migrations Only)

1. **`staff_profiles`** — core employee record (`employee_number`, nullable unique `user_id`, bilingual names, encrypted `national_id`, branch, org department, `staff_type`, `status`, `hire_date`, photo, emergency contact, restricted notes).
2. **`teacher_profiles`**, **`teacher_qualifications`**, **`teacher_certifications`**, **`teacher_work_experiences`**, **`teacher_subjects`** — 1:1 teacher profile + academic department + credentials + teachable subjects pivot.
3. **`teaching_assignments`**, **`class_teacher_assignments`** — historical teaching assignments (with `is_co_teacher`, `weekly_periods`, effective dates) and historical class teacher assignments (1 active per class/year).
4. **`floor_supervisor_assignments`**, **`floor_supervisor_classes`** — floor/class supervision designation with clean `supervisedClassIdsForUserOnDate()` query scope for Phases 10/11.
5. **`staff_contracts`**, **`staff_documents`**, **`staff_activity_logs`** — non-payroll contract metadata (1 active per staff), private documents with expiry tracking, and staff audit trail.
6. **`leave_types`**, **`leave_balances`**, **`leave_requests`**, **`leave_request_events`** — full transactional leave management with Phase 05 working-day/holiday calculation and `staffOnApprovedLeaveOnDate()` query scope for Phase 10.
