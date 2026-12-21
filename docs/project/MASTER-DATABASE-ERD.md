# MASTER DATABASE ERD

**Date:** 2026-12-21  
**Database Engine:** MySQL `8.4.13 LTS` (`utf8mb4`, `InnoDB`)  
**Source of Truth:** Extracted directly from the 16 applied migrations in `database/migrations/` (Batches 1–3).

---

## 1. Existing Schema — Domain A: Identity, Auth & RBAC (Phase 03)

*Tables from `0001_01_01_000000` through `2026_12_20_181502` (Laravel framework tables `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `password_reset_tokens` omitted from diagram for clarity).*

```mermaid
erDiagram
    users {
        bigint id PK
        string name
        string username UK
        string email UK "nullable"
        string phone "nullable"
        string status "AccountStatus"
        string preferred_locale "ar|en"
        boolean must_change_password
        timestamp last_login_at
        timestamp password_changed_at
    }
    sessions {
        string id PK
        bigint user_id FK "nullable"
        string ip_address
    }
    passkeys {
        bigint id PK
        bigint user_id FK
    }
    authentication_logs {
        bigint id PK
        bigint user_id FK "nullable"
        string event_type
        string identifier
        string ip_address
    }
    roles {
        bigint id PK
        string name
        string guard_name
        string display_name_en
        string display_name_ar
        string scope
        boolean is_system_protected
    }
    permissions {
        bigint id PK
        string name
        string guard_name
        string module
    }
    model_has_roles {
        bigint role_id FK
        string model_type
        bigint model_id
    }
    model_has_permissions {
        bigint permission_id FK
        string model_type
        bigint model_id
    }
    role_has_permissions {
        bigint permission_id FK
        bigint role_id FK
    }

    users ||--o{ sessions : "has"
    users ||--o{ passkeys : "has"
    users ||--o{ authentication_logs : "generates"
    users ||--o{ model_has_roles : "assigned"
    roles ||--o{ model_has_roles : "granted_to"
    users ||--o{ model_has_permissions : "direct"
    permissions ||--o{ model_has_permissions : "granted_to"
    roles ||--o{ role_has_permissions : "includes"
    permissions ||--o{ role_has_permissions : "belongs_to"
```

---

## 2. Existing Schema — Domain B: School Setup & Configuration (Phase 05)

*Tables from migrations `2026_12_20_190000` through `2026_12_20_190003` (15 tables).*

```mermaid
erDiagram
    school_profiles {
        bigint id PK
        string name_en
        string name_ar
        string code UK
        string classification
        string status
        boolean setup_completed
    }
    school_branding {
        bigint id PK
        bigint school_profile_id FK "unique"
        string primary_color
        string secondary_color
        string accent_color
    }
    school_localization_settings {
        bigint id PK
        bigint school_profile_id FK "unique"
        string default_locale
        string timezone
        string calendar_type
    }
    branches {
        bigint id PK
        bigint school_profile_id FK
        bigint manager_user_id FK "nullable -> users"
        string code UK
        boolean is_default
        string status
    }
    user_branch_assignments {
        bigint id PK
        bigint user_id FK "-> users"
        bigint branch_id FK
    }
    school_departments {
        bigint id PK
        bigint school_profile_id FK
        bigint branch_id FK "nullable"
        bigint head_user_id FK "nullable -> users"
        string code UK
    }
    academic_years {
        bigint id PK
        bigint school_profile_id FK
        string code UK
        date start_date
        date end_date
        boolean is_current
        string status
    }
    academic_terms {
        bigint id PK
        bigint academic_year_id FK
        string code
        date start_date
        date end_date
        string status
    }
    school_calendar_events {
        bigint id PK
        bigint school_profile_id FK
        bigint branch_id FK "nullable"
        bigint academic_year_id FK "nullable"
        string event_type
        string status
    }
    school_schedules {
        bigint id PK
        bigint school_profile_id FK
        bigint branch_id FK "nullable"
        json working_days
    }
    grading_policies {
        bigint id PK
        bigint school_profile_id FK
        bigint academic_year_id FK "nullable"
        string grading_system
        decimal passing_score
    }
    grading_scales {
        bigint id PK
        bigint grading_policy_id FK
        string label
        decimal min_score
        decimal max_score
    }
    grading_components {
        bigint id PK
        bigint grading_policy_id FK
        string name_en
        decimal weight
    }
    attendance_policies {
        bigint id PK
        bigint school_profile_id FK
        bigint branch_id FK "nullable"
        string mode
        boolean floor_supervisor_handover_required
    }
    school_module_settings {
        bigint id PK
        bigint school_profile_id FK
        string module_key
        boolean is_enabled
    }

    school_profiles ||--|| school_branding : "has"
    school_profiles ||--|| school_localization_settings : "has"
    school_profiles ||--o{ branches : "operates"
    branches ||--o{ user_branch_assignments : "assigns"
    school_profiles ||--o{ school_departments : "organizes"
    branches ||--o{ school_departments : "scopes"
    school_profiles ||--o{ academic_years : "defines"
    academic_years ||--o{ academic_terms : "contains"
    school_profiles ||--o{ school_calendar_events : "publishes"
    branches ||--o{ school_calendar_events : "optional_scope"
    academic_years ||--o{ school_calendar_events : "optional_scope"
    school_profiles ||--o{ school_schedules : "configures"
    branches ||--o{ school_schedules : "overrides"
    school_profiles ||--o{ grading_policies : "configures"
    academic_years ||--o{ grading_policies : "optional_scope"
    grading_policies ||--o{ grading_scales : "defines"
    grading_policies ||--o{ grading_components : "weights"
    school_profiles ||--o{ attendance_policies : "configures"
    branches ||--o{ attendance_policies : "overrides"
    school_profiles ||--o{ school_module_settings : "toggles"
```

---

## 3. Existing Schema — Domain C: Academic Structure (Phase 06)

*Tables from migrations `2026_12_21_010500` through `2026_12_21_010502` (15 tables).*

```mermaid
erDiagram
    educational_stages {
        bigint id PK
        string code UK
        string name_en
        string name_ar
        int display_order
        string status
    }
    grade_levels {
        bigint id PK
        bigint educational_stage_id FK
        string code UK
        string name_en
        string name_ar
        int default_capacity
        string status
    }
    branch_grade_levels {
        bigint id PK
        bigint branch_id FK "-> branches"
        bigint grade_level_id FK
        boolean is_available
    }
    academic_departments {
        bigint id PK
        string code UK
        string name_en
        string name_ar
        string status
    }
    subject_categories {
        bigint id PK
        string code UK
        string name_en
        string name_ar
        string status
    }
    subjects {
        bigint id PK
        bigint subject_category_id FK "nullable"
        bigint academic_department_id FK "nullable"
        string code UK
        string subject_type
        string status
    }
    subject_offerings {
        bigint id PK
        bigint academic_year_id FK "-> academic_years"
        bigint branch_id FK "-> branches"
        bigint grade_level_id FK
        bigint subject_id FK
        string offering_type
        string status
    }
    curricula {
        bigint id PK
        bigint educational_stage_id FK
        bigint grade_level_id FK
        bigint subject_id FK
        string code UK
    }
    curriculum_versions {
        bigint id PK
        bigint curriculum_id FK
        bigint academic_year_id FK "nullable -> academic_years"
        string version_code
        string status
    }
    curriculum_units {
        bigint id PK
        bigint curriculum_version_id FK
        int unit_number
        string title_en
    }
    curriculum_learning_objectives {
        bigint id PK
        bigint curriculum_unit_id FK
        string code
        string title_en
    }
    teaching_plans {
        bigint id PK
        bigint academic_year_id FK "-> academic_years"
        bigint branch_id FK "-> branches"
        bigint grade_level_id FK
        bigint subject_offering_id FK
        bigint curriculum_version_id FK
    }
    teaching_plan_items {
        bigint id PK
        bigint teaching_plan_id FK
        bigint curriculum_unit_id FK
        bigint academic_term_id FK "nullable -> academic_terms"
    }
    classrooms {
        bigint id PK
        bigint branch_id FK "-> branches"
        string code UK
        string room_type
        int capacity
        string status
    }
    school_classes {
        bigint id PK
        bigint academic_year_id FK "-> academic_years"
        bigint branch_id FK "-> branches"
        bigint grade_level_id FK
        bigint classroom_id FK "nullable"
        string code
        int capacity
        string status
    }

    educational_stages ||--o{ grade_levels : "contains"
    grade_levels ||--o{ branch_grade_levels : "available_in"
    academic_departments ||--o{ subjects : "owns"
    subject_categories ||--o{ subjects : "classifies"
    grade_levels ||--o{ subject_offerings : "offers"
    subjects ||--o{ subject_offerings : "offered_as"
    educational_stages ||--o{ curricula : "scopes"
    grade_levels ||--o{ curricula : "targets"
    subjects ||--o{ curricula : "defines"
    curricula ||--o{ curriculum_versions : "versions"
    curriculum_versions ||--o{ curriculum_units : "contains"
    curriculum_units ||--o{ curriculum_learning_objectives : "specifies"
    subject_offerings ||--o{ teaching_plans : "planned_by"
    curriculum_versions ||--o{ teaching_plans : "follows"
    teaching_plans ||--o{ teaching_plan_items : "schedules"
    curriculum_units ||--o{ teaching_plan_items : "maps"
    grade_levels ||--o{ school_classes : "groups"
    classrooms ||--o{ school_classes : "hosts"
```

---

## 4. Existing Schema — Domain D: Staff & Teacher Management (Phase 07)

*Tables from migrations `2026_12_21_020000` through `2026_12_21_020003` (17 tables — no salary or payroll columns).*

```mermaid
erDiagram
    staff_profiles {
        bigint id PK
        string employee_number UK
        bigint user_id UK "nullable -> users"
        bigint branch_id FK "-> branches"
        bigint school_department_id FK "nullable -> school_departments"
        string staff_type
        string status
        text national_id "encrypted"
    }
    teacher_profiles {
        bigint id PK
        bigint staff_profile_id UK "FK"
        bigint academic_department_id FK "nullable -> academic_departments"
        int years_of_experience
    }
    teacher_qualifications {
        bigint id PK
        bigint teacher_profile_id FK
        string degree
        string institution
    }
    teacher_certifications {
        bigint id PK
        bigint teacher_profile_id FK
        string name
        string issuer
    }
    teacher_work_experiences {
        bigint id PK
        bigint teacher_profile_id FK
        string organization
        string role_title
    }
    teacher_subjects {
        bigint id PK
        bigint teacher_profile_id FK
        bigint subject_id FK "-> subjects"
        boolean is_primary
    }
    teaching_assignments {
        bigint id PK
        bigint teacher_profile_id FK
        bigint subject_id FK "-> subjects"
        bigint school_class_id FK "-> school_classes"
        bigint academic_year_id FK "-> academic_years"
        boolean is_co_teacher
        boolean is_active
    }
    class_teacher_assignments {
        bigint id PK
        bigint school_class_id FK "-> school_classes"
        bigint teacher_profile_id FK
        bigint academic_year_id FK "-> academic_years"
        boolean is_active
    }
    floor_supervisor_assignments {
        bigint id PK
        bigint staff_profile_id FK
        bigint branch_id FK "-> branches"
        bigint academic_year_id FK "-> academic_years"
        string scope_type
        boolean is_active
    }
    floor_supervisor_classes {
        bigint id PK
        bigint floor_supervisor_assignment_id FK
        bigint school_class_id FK "-> school_classes"
    }
    staff_contracts {
        bigint id PK
        bigint staff_profile_id FK
        string contract_number UK
        string contract_type
        string status
    }
    staff_documents {
        bigint id PK
        bigint staff_profile_id FK
        string category
        string stored_path
        date expires_at
    }
    staff_activity_logs {
        bigint id PK
        bigint staff_profile_id FK
        string event_type
        string summary
    }
    leave_types {
        bigint id PK
        string code UK
        string name_en
        string name_ar
        decimal annual_allowance_days
    }
    leave_balances {
        bigint id PK
        bigint staff_profile_id FK
        bigint leave_type_id FK
        int year
        decimal used_days
    }
    leave_requests {
        bigint id PK
        bigint staff_profile_id FK
        bigint leave_type_id FK
        date start_date
        date end_date
        decimal days_count
        string status
    }
    leave_request_events {
        bigint id PK
        bigint leave_request_id FK
        string event_type
        string to_status
    }

    staff_profiles ||--o| teacher_profiles : "teaching_details"
    teacher_profiles ||--o{ teacher_qualifications : "holds"
    teacher_profiles ||--o{ teacher_certifications : "earned"
    teacher_profiles ||--o{ teacher_work_experiences : "history"
    teacher_profiles ||--o{ teacher_subjects : "can_teach"
    teacher_profiles ||--o{ teaching_assignments : "assigned"
    teacher_profiles ||--o{ class_teacher_assignments : "leads_class"
    staff_profiles ||--o{ floor_supervisor_assignments : "supervises"
    floor_supervisor_assignments ||--o{ floor_supervisor_classes : "covers"
    staff_profiles ||--o{ staff_contracts : "contracts"
    staff_profiles ||--o{ staff_documents : "private_docs"
    staff_profiles ||--o{ staff_activity_logs : "audited"
    staff_profiles ||--o{ leave_balances : "balances"
    leave_types ||--o{ leave_balances : "typed"
    staff_profiles ||--o{ leave_requests : "requests"
    leave_types ||--o{ leave_requests : "typed"
    leave_requests ||--o{ leave_request_events : "workflow"
```

---

## 5. Planned Future Entities (**PLANNED — NOT YET CREATED**)

The following tables do **not** exist yet and are listed strictly as planned architectural touchpoints for upcoming phases:

| Target Phase | Planned Core Tables | Key Foreign Keys to Existing Schema |
|---|---|---|
| **Phase 08 — Students & Admissions** | `admission_cycles`, `admission_applications`, `admission_documents`, `admission_interviews`, `students`, `guardians`, `student_guardians`, `student_enrollments`, `student_class_cards` | `users.id`, `academic_years.id`, `branches.id`, `grade_levels.id`, `school_classes.id`, `staff_profiles.id` |
| **Phase 09 — Student Affairs** | `student_incidents`, `parent_summons`, `parent_meetings`, `student_requests` | `students.id`, `guardians.id`, `academic_years.id`, `branches.id`, `staff_profiles.id` |
| **Phase 10 — Timetable** | `timetable_templates`, `timetable_periods`, `timetable_entries` | `academic_years.id`, `academic_terms.id`, `school_classes.id`, `subject_offerings.id`, `classrooms.id`, `staff_profiles.id` |
| **Phase 11 — Attendance & Floor Supervision** | `student_attendance_sessions`, `student_attendance_records`, `staff_attendance_records`, `floor_supervision_logs` | `school_classes.id`, `students.id`, `staff_profiles.id`, `attendance_policies.id`, `timetable_entries.id` |
| **Phase 12 — LMS** | `lessons`, `learning_materials`, `homework_tasks`, `homework_submissions` | `teaching_plan_items.id`, `school_classes.id`, `subject_offerings.id`, `staff_profiles.id`, `students.id` |
| **Phase 13 — Examinations** | `exam_cycles`, `exam_schedules`, `exam_marks` | `academic_terms.id`, `subject_offerings.id`, `school_classes.id`, `students.id`, `classrooms.id` |
| **Phase 14 — Grades & Promotion** | `student_term_grades`, `student_final_results`, `promotion_batches`, `promotion_decisions` | `students.id`, `academic_years.id`, `academic_terms.id`, `grading_policies.id`, `grade_levels.id` |
| **Phase 17 — Finance (Optional)** | `fee_structures`, `student_invoices`, `installment_plans`, `installment_items`, `payments` | `students.id`, `academic_years.id`, `branches.id`, `grade_levels.id` |
| **Phase 17B — HR & Payroll (Optional)** | `salary_structures`, `payroll_runs`, `payslips`, `staff_evaluations` | `staff_profiles.id`, `branches.id` |
| **Phase 18 — Operations (Optional)** | `library_books`, `library_loans`, `bus_routes`, `clinic_visits`, `activities`, `inventory_items` | `branches.id`, `students.id`, `staff_profiles.id` |
