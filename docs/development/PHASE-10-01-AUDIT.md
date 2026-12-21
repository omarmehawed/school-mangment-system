# Phase 10.01 — Architecture & Existing Data Audit

**Date:** 2026-12-21  
**Environment:** Native Ubuntu (PHP 8.5.4, Laravel 13.48.0, MySQL 8.4.13 LTS, Redis 8.0.5 — **NO DOCKER**)

---

## 1. Existing Entities Audited & Reused (Zero Duplication)

| Domain Concept | Authoritative Table & Model | Key Columns Verified | Phase 10 Integration |
|---|---|---|---|
| School Working Days & Operating Hours | `school_schedules` (`App\Modules\SchoolSetup\Models\SchoolSchedule`) | `school_profile_id`, `branch_id` (nullable = default), `working_days` (`list<int>`, 0=Sun..6=Sat), `opening_time`, `closing_time`, `breaks` | Read directly for working-day & operating-hour validation. No separate `school_working_days` or `school_operating_hours` tables exist or will be added. |
| School Calendar / Holidays | `school_calendar_events` (`SchoolCalendarEvent`) | `academic_year_id`, `branch_id`, `event_type`, `start_date`, `end_date`, `status` | Checked when creating date-specific temporary timetable exceptions. |
| Branches, Academic Years & Terms | `branches`, `academic_years`, `academic_terms` | Standard PKs, `is_default`, `is_current`, date ranges | Referenced by FK; branch-scoped visibility enforced on all Timetable queries. |
| Academic Structure & Physical Rooms | `school_classes`, `classrooms`, `subjects`, `subject_offerings`, `grade_levels`, `educational_stages` | `classrooms`: `branch_id`, `room_type` (`ClassroomType`), `capacity`, `facilities` (JSON), `status` (`RecordStatus`); `subject_offerings`: `academic_year_id`, `branch_id`, `grade_level_id`, `subject_id` | Reused directly. Clear separation preserved between `school_classes` (student group) and `classrooms` (physical room). |
| Staff & Teacher Identity | `staff_profiles`, `teacher_profiles`, `employee_branch_assignments`, `teacher_subject_specializations`, `teacher_subjects` | `teacher_profiles` 1:1 with `staff_profiles`; `employee_branch_assignments` tracks active branch access; specializations & teachable subjects available | Reused directly. No second `teachers` or `employees` table. |
| Teacher Availability | `teacher_availability_rules` (`TeacherAvailabilityRule`) | `teacher_profile_id`, `day_of_week` (`0..6`), `start_time`, `end_time`, `availability_type` (`available\|unavailable\|preferred`), `effective_from`, `effective_to` | Reused directly by `TimetableConflictDetector` and `TimetableGeneratorService`. Default policy when no rules exist is configurable (`branch_hours_available` by default). |
| **Teaching Assignments** | **`teaching_assignments` (`App\Modules\Staff\Models\TeachingAssignment`, Phase 07)** | `teacher_profile_id`, `subject_id`, `school_class_id`, `academic_year_id`, `academic_term_id`, `weekly_periods`, `is_co_teacher`, `is_active`, `effective_from`, `effective_to`, `assigned_by`, `notes` | **Extended additively** — single source of truth shared between Phase 07 and Phase 10. |
| Active Class Enrollments | `student_enrollments` (`StudentEnrollment`) | `school_class_id`, `academic_year_id`, `branch_id`, `enrollment_status = 'active'` | Queried for real active student occupancy in Classroom Capacity validation (never fabricated). |

---

## 2. `teaching_assignments` Legacy Inspection & Reconciliation Strategy

- **Live Table Inspection:** `teaching_assignments` currently contains `0` rows in the local development database.
- **Additive Columns to Add:**
  - `class_subject_requirement_id` (`unsignedBigInteger`, **nullable**, FK → `class_subject_requirements.id`, `nullOnDelete()`)
  - `assignment_role` (`string(24)`, default `'primary'`: `primary | co_teacher | assistant`)
  - `status` (`string(24)`, default `'active'`: `active | ended | archived`)
- **Backward Compatibility & Reconciliation:**
  - All existing Phase 07 columns (`teacher_profile_id`, `subject_id`, `school_class_id`, `academic_year_id`, `academic_term_id`, `weekly_periods`, `is_co_teacher`, `is_active`, `effective_from`, `effective_to`, `assigned_by`, `notes`) are preserved intact.
  - Existing records with `is_co_teacher = true` map cleanly to `assignment_role = 'co_teacher'`; `is_active = false` maps to `status = 'ended'`.
  - Any legacy record created without a `class_subject_requirement_id` remains valid and readable; if a matching `(school_class_id, subject_offering.subject_id, academic_year_id)` requirement exists, it can be linked without deleting or silently mutating data.
  - For all **new Phase 10 assignments**, backend validation requires `class_subject_requirement_id` and derives `school_class_id`, `subject_id`, and `academic_year_id` authoritatively from the linked `ClassSubjectRequirement` → `SubjectOffering` so conflicting duplicate values cannot occur, while keeping `is_co_teacher` and `is_active` synchronized automatically.
  - **Ownership Split:** Phase 07 retains schema/model backward compatibility and staff profile read links; Phase 10 owns the operational Teaching Assignments & Workload UI and scheduling workflows.

---

## 3. Approved Decisions Incorporated

1. **Single Teaching Assignments Source of Truth:** Extend Phase 07 `teaching_assignments` additively.
2. **10 Cohesive Inertia Pages:** Consolidate all 18 capabilities into 10 bilingual RTL/LTR pages under `resources/js/pages/timetable/`.
3. **Native Browser Printing (`window.print()` + `@media print`):** Bilingual RTL/LTR print stylesheets displaying school branding, branch, academic year, version, effective dates, and publication status without adding external PDF binaries.
