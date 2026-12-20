# PHASE 06.01 — Architecture Audit

**Project:** School Management System & LMS  
**Audit Date:** 2026-12-21  
**Scope:** Pre-Phase 06 verification of Phases 01–05 extension points

---

## 1. Verified Extension Points

- **Phase 01–02 (Native Ubuntu & Core):** Laravel `13.48.0`, PHP `8.5.4`, MySQL `8.4.13` LTS (`school_management_dev`), Redis `8.0.5`, Mailpit `v1.35.1`, Modular Monolith (`app/Modules/*`), `BusinessRuleViolationException` (422), Larastan Level 7, Laravel Pint, Pest `5.4.0`.
- **Phase 03 (Auth & RBAC):** `spatie/laravel-permission v8.6.5`, centralized `PermissionCatalog`, idempotent `RolesAndPermissionsSeeder`, `School Administrator` protected role.
- **Phase 04 (Frontend Foundation):** React `19.3.1`, TypeScript `5.9.3`, Inertia `3.12.0`, Tailwind CSS `4.3.5`, `AdministrationLayout`, `PageHeader`, `StatCard`, `StatusBadge`, `DataTable`, `FormField`, `ConfirmDialog`, bilingual EN/AR + RTL/LTR.
- **Phase 05 (School Setup — Reused, Not Duplicated):**
  - `SchoolProfile` (`school_profiles`)
  - `Branch` (`branches`) — referenced directly by `branch_grade_levels`, `subject_offerings`, `teaching_plans`, `school_classes`, `classrooms`
  - `AcademicYear` (`academic_years`) & `AcademicTerm` (`academic_terms`) — referenced directly by `subject_offerings`, `curriculum_versions`, `teaching_plans`, `school_classes`
  - `SchoolDepartment` (`school_departments`) — administrative departments remain cleanly separate from Phase 06 `AcademicDepartment` (`academic_departments`).

---

## 2. Phase 06 Module Design

- Module namespace: `App\Modules\Academic\` (`app/Modules/Academic/`), registered via `AcademicServiceProvider` in `bootstrap/providers.php`.
- Zero hardcoded stages, grades, subjects, or curricula — 100% configurable per independent school installation.
- Strict distinction between **Academic Class / Section** (`school_classes`, student group) and **Classroom** (`classrooms`, physical room).
- Historical safety: `restrictOnDelete` foreign keys protect referenced stages, grades, subjects, offerings, curricula, versions, units, and classes from destructive deletion.
