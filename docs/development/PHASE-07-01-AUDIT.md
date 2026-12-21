# Phase 07.01 — Staff & Teacher Management Architecture Audit

**Date:** 2026-12-21  
**Environment:** Native Ubuntu (PHP 8.5.4, Laravel 13, MySQL 8.4.13 LTS, Redis 8.0.5 — NO Docker)  
**Architecture:** Modular Monolith (`app/Modules/Staff/`)

---

## 1. Existing Entities Reused (Zero Duplication)

| Entity | Table | Source Phase | Reuse Strategy |
|---|---|---|---|
| System Login Identity | `users` | Phase 03 | Optional 1:1 `staff_profiles.user_id` (unique, nullable). No second login system. |
| Roles & Permissions | `roles`, `permissions`, `model_has_*` | Phase 03 | Spatie Laravel Permission 8.x. Job Position never auto-grants roles. |
| User Branch Permissions | `user_branch_assignments` | Phase 03 | Kept strictly separate from `employee_branch_assignments` (work locations). |
| Branches | `branches` | Phase 05 | Referenced by `staff_profiles.branch_id` and `employee_branch_assignments.branch_id`. |
| School Departments | `school_departments` | Phase 05 | Referenced by `job_positions.default_school_department_id` and `employment_records.school_department_id`. |
| Operating Hours | `school_schedules` | Phase 05 | Used to validate `teacher_availability_rules` against school working days and hours. |
| Academic Entities | `academic_departments`, `educational_stages`, `grade_levels`, `subjects` | Phase 06 | Referenced by `teacher_profiles` and `teacher_subject_specializations`. |
| Employee Core | `staff_profiles` | Phase 07 (existing) | Retained as the single unified Employee identity (with `EMP-0001` numbering, encrypted `national_id`, bilingual names). |
| Teacher Extension | `teacher_profiles` | Phase 07 (existing) | Extended additively with `teacher_code`, `professional_bio`, `teaching_philosophy`, `preferred_teaching_language`, license fields, and `profile_status`. |
| Contracts & Documents | `staff_contracts`, `staff_documents`, `staff_activity_logs` | Phase 07 (existing) | Extended additively with `employment_record_id`, `renewal_date`, `contract_document_id`, `document_type_id`, `reference_number`, `issue_date`, `verification_status`. Private storage (`StoragePaths::DISK_PRIVATE`) preserved. |

---

## 2. Scope Boundary Reconciliation

Per explicit user authorization:
- **Hidden from UI & Routes (kept intact in DB, zero destructive drops):**
  - Teaching Assignments (`/staff/teaching-assignments`, `/staff/class-teachers`) — deferred to Phase 10.
  - Floor Supervisors (`/staff/floor-supervisors`) — deferred to Phase 11.
  - Leave Management (`/staff/leave`, `/staff/self-service/leave`) — deferred to optional HR module.
- **Added Additively in Phase 07:**
  - `staff_categories`, `job_positions`, `employment_types` (07.03)
  - `employment_records` (07.05)
  - `employee_branch_assignments` (07.06)
  - `teacher_profiles` extended fields (07.08) & `teacher_subject_specializations` (07.09)
  - `employee_qualifications` (07.10), `employee_experiences` (07.11), `employee_certifications` (07.12)
  - `employee_document_types` & safe document replacement (07.14)
  - Employee-User account unlinking (07.15)
  - `teacher_availability_rules` (07.16)
  - Database-driven Staff Dashboard + bilingual RTL/LTR modal-based interfaces (07.17)
