# Phase 08.01 — Student Information & Admissions Architecture Audit

**Date:** 2026-12-21  
**Environment:** Native Ubuntu (PHP 8.5.4, Laravel 13, MySQL 8.4.13 LTS, Redis 8.0.5 — **NO Docker**)  
**Architecture:** Modular Monolith (`app/Modules/Students/`)

---

## 1. Existing Entities Reused (Zero Duplication)

| Entity | Table | Source Phase | Integration in Phase 08 |
|---|---|---|---|
| Users & Permissions | `users`, `roles`, `permissions`, `user_branch_assignments` | Phase 03 | Operator attribution (`created_by`, `reviewed_by`, `verified_by`, `approved_by`), Spatie permissions, and branch-scoped access. Students and Guardians remain independent of `users` (no auto-created portals/accounts). |
| Branches & Academic Years | `branches`, `academic_years` | Phase 05 | Referenced by `admission_periods`, `admission_applications`, `student_enrollments`, and `student_enrollment_movements`. |
| Educational Stages, Grade Levels & Classes | `educational_stages`, `grade_levels`, `branch_grade_levels`, `school_classes` | Phase 06 | Grade eligibility for admission periods, branch-grade availability validation on registration/enrollment, and Academic Class placement (`school_classes.capacity` enforced via row locking). |
| Private Storage | `StoragePaths::DISK_PRIVATE` (`private` disk) | Phase 02 | All `student_documents` stored exclusively on private disk; never exposed via public URLs. |
| Frontend Design System & Guards | `PageHeader`, `FormDialog`, `ConfirmDialog`, `useBreadcrumbs`, `useResourceDialog`, `useLocale` | Phase 04 + UI Fixes | Single layout in `resources/js/app.tsx` (`students/*` -> `[AppLayout, AdministrationLayout]`), modal-based CRUD, complete EN/AR + RTL/LTR parity. |

---

## 2. Scope Boundaries Verified

- **Implemented in Phase 08:** Student Profiles, Student Numbers, Guardians, Student-Guardian Relationships, Emergency Contacts, Previous Schools, Admission Periods, Admission Applications (with duplicate detection), Admission Review & Decisions, Admission Document Requirements, Student Document Management (Private Storage), Official Registration & Direct Enrollment, Annual Student Enrollment, Class Placement & Bulk Placement (with row-locked capacity check), Class & Branch Transfers, Student Lifecycle Status, and Database-Driven Student Dashboard.
- **Explicitly Excluded (Deferred to Future Phases):** Student Class Card, Student Affairs / Parent Summons / Incidents (Phase 09), Timetables (Phase 10), Attendance (Phase 11), LMS / Homework (Phase 12), Exams / Grades / Promotion / Graduation (Phases 13–14), Student & Parent Portals (Phase 15), Finance / Installments (Phase 17).
