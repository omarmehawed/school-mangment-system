# Phase 10 — Timetable & Classroom Scheduling Management

**Module:** `app/Modules/Timetable/` (`timetable` registered as a core module in `ModuleRegistry`)  
**Environment:** Native Ubuntu (PHP 8.5.4, Laravel 13.48.0, MySQL 8.4.13 LTS, Redis 8.0.5 — **NO DOCKER**)

---

## 1. Phase Objectives & Architectural Boundaries
Phase 10 connects existing School Schedules (Phase 05), Academic Classes, Subjects, Subject Offerings & Physical Classrooms (Phase 06), Teacher Profiles, Specializations & Availability Rules (Phase 07), and real Active Student Enrollment counts (Phase 08) into a conflict-aware, versioned, printable Timetable Management module.

- **Single-School Independent Installation** (not multi-tenant; optional multi-branch within one school).
- **Strict Scope Boundaries:** Zero Attendance, Floor Supervision, Substitute Teacher Operations, LMS, Examinations, or Notification delivery code. Dispatches `TimetableVersionPublished` for future Phase 16 integration and exposes `TimetableQueryService::publishedClassSchedule()` for Phase 09/11 read-only consumption.

---

## 2. Approved Decision 1 — Reuse & Additive Extension of Phase 07 `teaching_assignments`
- **Single Source of Truth:** Phase 10 does **not** create a duplicate `teaching_assignments` table. Instead, `2026_12_21_060000_create_timetable_core_tables.php` extends the existing Phase 07 `teaching_assignments` table additively with:
  - `class_subject_requirement_id` (nullable FK → `class_subject_requirements.id`, `nullOnDelete()`)
  - `assignment_role` (`primary | co_teacher | assistant`, default `primary`)
  - `status` (`active | ended | archived`, default `active`)
- **Legacy Reconciliation & Ownership:** All existing Phase 07 columns (`school_class_id`, `subject_id`, `academic_year_id`, `is_co_teacher`, `is_active`, `effective_from`, `effective_to`) remain intact and synchronized. New Phase 10 assignments require `class_subject_requirement_id` and derive `school_class_id`, `subject_id`, and `academic_year_id` authoritatively from the linked requirement. Phase 07 retains schema/profile read compatibility; Phase 10 owns the operational Teaching Assignments & Workload UI and scheduling workflows.

---

## 3. Approved Decision 2 — Ten Cohesive Inertia Pages (Mapping All 18 Capabilities)

| # | Inertia Page (`resources/js/pages/timetable/`) | Route | Original Specification Capabilities Covered |
|---|---|---|---|
| 1 | `dashboard.tsx` | `/timetable/dashboard` | Timetable Dashboard (real DB KPIs) + Scheduling & Workload Policy Settings modal |
| 2 | `templates.tsx` | `/timetable/templates` | Timetable Templates + Template Period & Break Management + Working-Day validation |
| 3 | `requirements.tsx` | `/timetable/requirements` | Class Subject Requirements (weekly periods, room type, delivery mode, preferred days) |
| 4 | `assignments.tsx` | `/timetable/assignments` | Teaching Assignments (primary/co-teacher/assistant) + Teacher Workload Rules + Availability |
| 5 | `versions.tsx` | `/timetable/versions` | Timetable Versions + Clone + Version Comparison Diff + Validation Report + Approval + Publishing |
| 6 | `builder.tsx` | `/timetable/builder` | Manual Weekly Timetable Builder Grid + Backend Conflict Validation |
| 7 | `generator.tsx` | `/timetable/generator` | Assisted Deterministic Generation + Generation Results & Unscheduled Reasons Report |
| 8 | `views.tsx` | `/timetable/views` | Class, Teacher, Classroom, Branch, and Daily Timetable Views + Historical selector + Native Print |
| 9 | `history.tsx` | `/timetable/history` | Append-only Timetable Change History audit trail |
| 10 | `exceptions.tsx` | `/timetable/exceptions` | Temporary Date-Specific Exceptions (moved, cancelled, room_changed, time_adjusted) |

---

## 4. Approved Decision 3 — Native Browser Printing & PDF Output
- Uses browser-native `window.print()` with `@media print` stylesheets in `resources/css/app.css` (`.timetable-print-root`, `.no-print`).
- Print header displays School Name, School Logo (from Phase 05 `SchoolBranding`), Branch Name, Academic Year, Timetable Version, Effective From/To dates, Publication Status, and full Period Start/End times in both Arabic RTL and English LTR.
- **Limitation (Documented Explicitly):** Browser printing allows users to save rendered timetables as PDF via their browser's print dialog; it does **not** store a server-side PDF file and introduces no external PDF binaries.

---

## 5. Conflict Detection, Generation, Versioning & Permissions
- **`TimetableConflictDetector`**: Compares actual `start_time`/`end_time` intervals across classes, teachers (including cross-branch, cross-template, and cross-published-version overlaps), classrooms, Phase 05 `SchoolSchedule` working days & operating hours, Phase 07 `TeacherAvailabilityRule`s, multi-branch travel buffers, workload limits, and Phase 08 real active student enrollment counts.
- **Hard vs Soft Conflicts**: Hard conflicts block validation, approval, and publishing. Soft warnings require an explicit `override_reason` logged to `timetable_change_logs`.
- **`TimetableGeneratorService`**: Deterministic MRV (Most Restricted Variable) heuristic; never violates hard constraints, never invents teachers/rooms, never auto-publishes, and reports every unscheduled period with reasons.
- **Immutability & Supersession**: Published versions cannot be edited directly; changes require cloning into a new Draft. Publishing atomically supersedes overlapping published versions without deleting them.
- **Permissions**: 28 bilingual EN/AR permissions registered in `PermissionCatalog` with independent gates for templates, periods, requirements, assignments, draft edits, validation, generation, approval, publishing, exceptions, and settings.
