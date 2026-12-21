# Phase 08 — Student Information & Admissions Implementation Documentation

**Project:** School Management System & LMS (Independent Single-School Installation)  
**Environment:** Native Ubuntu (PHP 8.5.4, Laravel 13, MySQL 8.4.13 LTS, Redis 8.0.5 — **NO Docker**)  
**Architecture:** Modular Monolith (`app/Modules/Students/`)

---

## 1. Objectives & Core Domain Distinctions

Phase 08 establishes the historically safe Student Information and Admissions module:
- **Student vs. User:** `students` represents the permanent student identity independently of `users` (no auto-created student accounts or portals).
- **Guardian vs. User:** `guardians` represents parents/legal guardians independently of `users` (reusable across siblings via `student_guardians`).
- **Student vs. Admission Application:** A student may submit multiple `admission_applications` over different academic years; rejecting/withdrawing never deletes the student.
- **Admission Number vs. Student Number:** `ADM-YYYY-XXXX` identifies applications; `STU-YYYY-XXXX` is permanently issued upon official registration; `ENR-YYYY-XXXX` identifies annual enrollments.
- **Student vs. Enrollment:** One primary `student_enrollments` record per Student per Academic Year. Transfers update current placement via `student_enrollment_movements` without creating conflicting annual enrollments or silently promoting grades.
- **Academic Class vs. Classroom:** Placement references Phase 06 `school_classes` (student groups), never physical `classrooms`.

---

## 2. Database Schema (16 Normalized Tables)

Applied via additive migration `database/migrations/2026_12_21_040000_create_students_and_admissions_tables.php`:
- `students`, `guardians`, `student_guardians`, `student_emergency_contacts`, `student_previous_schools`, `student_status_histories`
- `admission_periods`, `admission_period_grade_levels`, `admission_applications`, `admission_status_histories`, `admission_decisions`, `admission_document_requirements`
- `student_document_types`, `student_documents`
- `student_enrollments`, `student_enrollment_movements`

---

## 3. Workflows, Security & Storage

- **Duplicate Detection:** `POST /students/check-duplicates` checks names, DOB, and guardian phone for manual review — never auto-merges.
- **Capacity Safety:** `EnrollmentService::placeInClass()`, `bulkPlaceInClass()`, and `approveTransfer()` lock the `school_classes` row (`lockForUpdate()`) inside a DB transaction to prevent concurrent capacity overruns.
- **Private Document Storage:** All `student_documents` are stored exclusively on `StoragePaths::DISK_PRIVATE`, authorized per download (`student_documents.view` + `student_documents.view_sensitive` for sensitive types), and safely replaced (new file stored before old file deleted).
- **Permissions:** 30 new bilingual permissions registered in `PermissionCatalog.php` and enforced via middleware + `StudentPolicy` + `Student::scopeVisibleTo()`.

---

## 4. Scope Boundaries Enforced

Not implemented in Phase 08 (deferred to future phases): Student Class Card, Student Affairs / Parent Summons / Incidents (Phase 09), Timetables (Phase 10), Attendance (Phase 11), LMS / Homework (Phase 12), Examinations / Grades / Promotion / Graduation (Phases 13–14), Student & Parent Portals (Phase 15), Notifications (Phase 16), Finance / Installments (Phase 17).
