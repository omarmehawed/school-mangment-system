# Phase 07 — Staff & Teacher Management Implementation Documentation

**Project:** School Management System & LMS (Independent Single-School Installation)  
**Environment:** Native Ubuntu (PHP 8.5.4, Laravel 13, MySQL 8.4.13 LTS, Redis 8.0.5 — **NO Docker**)  
**Architecture:** Modular Monolith (`app/Modules/Staff/`)

---

## 1. Objectives & Domain Architecture

Phase 07 provides a unified Staff & Teacher Management foundation where:
- **User vs. Employee:** `staff_profiles` represents a person employed by the school; `users` (Phase 03) represents a system login identity. Optional 1:1 relationship (`staff_profiles.user_id`, nullable & unique). Linking/unlinking never auto-grants roles or branch permissions.
- **Employee vs. Teacher:** `teacher_profiles` is a 1:1 extension of `staff_profiles` — never an independent duplicated person record.
- **Job Position vs. Permission Role:** `job_positions` describe professional roles; Phase 03 Spatie roles/permissions govern system access.
- **School Department vs. Academic Department:** Reuses `school_departments` (Phase 05) for administrative assignments and `academic_departments` / `subjects` / `grade_levels` / `educational_stages` (Phase 06) for teacher academic specializations.
- **Employee Branch Assignments vs. User Branch Permissions:** `employee_branch_assignments` records physical work locations; `user_branch_assignments` (Phase 03) governs data-access scope.

---

## 2. Database Schema (Additive Migrations Only)

- `staff_profiles`, `teacher_profiles`, `staff_contracts`, `staff_documents`, `staff_activity_logs` (base Phase 07)
- `staff_categories`, `job_positions`, `employment_types` (07.03)
- `employment_records` (07.05) — historical appointments, promotions, transfers, re-employment
- `employee_branch_assignments` (07.06) — multi-branch work locations with primary-overlap protection
- `teacher_subject_specializations` (07.09) — subject/grade/stage qualifications (NOT teaching assignments)
- `employee_qualifications` (07.10), `employee_experiences` (07.11), `employee_certifications` (07.12)
- `employee_document_types` (07.14) — configurable types with `requires_expiry_date` and `is_sensitive`
- `teacher_availability_rules` (07.16) — recurring windows validated against Phase 05 `school_schedules`

---

## 3. Scope Boundaries Enforced

Per architectural boundaries and user decision:
- Earlier Teaching Assignments, Floor Supervisor, and Leave UI routes (`/staff/teaching-assignments`, `/staff/floor-supervisors`, `/staff/leave`, `/staff/self-service/leave`) are hidden from routes and navigation (returning `404`), while their DB tables remain intact with zero destructive drops for future Phase 10 / Phase 11 / optional HR module reuse.
- No payroll, salary calculations, student/parent records, timetables, or attendance processing are implemented.

---

## 4. Permissions, Security & Private Storage

- All 20 new permissions are registered in `app/Modules/Auth/Support/PermissionCatalog.php` with bilingual EN/AR labels and enforced via route middleware + `StaffProfilePolicy` + `StaffProfile::scopeVisibleTo()`.
- Private employee documents are stored exclusively on `StoragePaths::DISK_PRIVATE` (`storage/app/private`), served only through authorized controller downloads (`/staff/documents/{document}/download`) with `staff_documents.view_sensitive` enforcement for sensitive types, audit logging, and safe replacement (new file stored and persisted before previous file deletion).

---

## 5. Verification & Automated Testing

```bash
npm run types:check
npm run build
composer lint:check
composer types:check
php artisan test
```

All tests in `tests/Feature/Staff/StaffManagementTest.php`, `LayoutArchitectureGuardTest`, `I18nConsistencyGuardTest`, and `CrudInteractionGuardTest` pass with zero errors.
