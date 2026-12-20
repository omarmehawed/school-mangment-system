# School Setup Database Architecture

**Engine:** MySQL 8.4 LTS · `InnoDB` · `utf8mb4` · 15 Additive Tables (4 Migrations)

| Migration | Tables Created | Key Constraints |
|---|---|---|
| `2026_12_20_190000_create_school_profile_branding_localization_tables.php` | `school_profiles`, `school_branding`, `school_localization_settings` | `school_profiles.singleton_key` UNIQUE (single school per installation), unique `code`, 1-to-1 FKs |
| `2026_12_20_190001_create_branches_and_departments_tables.php` | `branches`, `user_branch_assignments`, `school_departments` | Unique `branches.code`, unique `(user_id, branch_id)`, unique `school_departments.code` |
| `2026_12_20_190002_create_academic_years_terms_calendar_schedule_tables.php` | `academic_years`, `academic_terms`, `school_calendar_events`, `school_schedules` | Unique `academic_years.code`, `restrictOnDelete` on terms, unique `(academic_year_id, code)`, unique `(school_profile_id, branch_id)` |
| `2026_12_20_190003_create_policies_and_module_settings_tables.php` | `grading_policies`, `grading_scales`, `grading_components`, `attendance_policies`, `school_module_settings` | `DECIMAL(6,2)` scores & `DECIMAL(5,2)` weights, unique `(school_profile_id, module_key)` |

Zero student, teacher, class, subject, attendance-record, homework, examination, or financial-transaction tables were created in Phase 05.
