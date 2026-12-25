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

## 5. Existing Schema — Domain E: Examinations & Control (Stage 13A)

*Tables from migrations `2026_12_25_100001` through `2026_12_25_100006` (17 new tables + 3 additive columns `learning_unit_id`, `lesson_id`, `difficulty` on Phase 12A `questions`).*

```mermaid
erDiagram
    examination_settings {
        bigint id PK
        bigint branch_id UK "nullable FK -> branches"
        string default_timetable_behavior "normal|flag_only|suspend_regular"
        boolean anonymous_grading_enabled
        decimal default_pass_mark_percent
        boolean auto_normalize_paper_points
    }
    exam_types {
        bigint id PK
        string code UK
        string name_en
        string name_ar
        boolean allows_online
        boolean allows_paper
        boolean needs_committees
        boolean needs_invigilators
        boolean retake_allowed
        boolean auto_grading_allowed
        bigint grading_component_id FK "nullable -> grading_components"
        boolean separate_pass_mark
        boolean is_active
    }
    exam_periods {
        bigint id PK
        bigint branch_id FK "-> branches"
        bigint academic_year_id FK "-> academic_years"
        bigint academic_term_id FK "nullable -> academic_terms"
        string name_en
        string name_ar
        date start_date
        date end_date
        string timetable_behavior
        string status "draft|active|closed|archived"
    }
    exam_period_grade_levels {
        bigint id PK
        bigint exam_period_id FK
        bigint grade_level_id FK "-> grade_levels"
    }
    exams {
        bigint id PK
        string code UK
        bigint exam_type_id FK
        bigint exam_period_id FK "nullable"
        bigint branch_id FK "-> branches"
        bigint academic_year_id FK "-> academic_years"
        bigint academic_term_id FK "nullable -> academic_terms"
        bigint subject_id FK "-> subjects"
        bigint grade_level_id FK "-> grade_levels"
        string title
        decimal max_score
        decimal pass_mark
        smallint duration_minutes
        string delivery_mode "paper|online"
        tinyint attempts_allowed
        string scoring_rule "best|latest|first|average"
        string status "ExamLifecycleStatus"
        string grading_status "GradingLifecycleStatus"
    }
    exam_target_classes {
        bigint id PK
        bigint exam_id FK
        bigint school_class_id FK "-> school_classes"
    }
    exam_state_histories {
        bigint id PK
        bigint exam_id FK
        string machine "exam|grading"
        string from_status "nullable"
        string to_status
        text reason "nullable"
        bigint actor_id FK "nullable -> users"
        timestamp created_at
    }
    exam_participations {
        bigint id PK
        bigint exam_id FK
        bigint student_id FK "-> students"
        bigint student_enrollment_id FK "nullable -> student_enrollments"
        string status "ExamParticipationStatus"
        bigint attendance_excuse_id FK "nullable -> attendance_excuses"
    }
    question_tags {
        bigint id PK
        string name UK
        string slug UK
    }
    question_tag_pivot {
        bigint id PK
        bigint question_id FK "-> questions"
        bigint question_tag_id FK
    }
    exam_papers {
        bigint id PK
        bigint exam_id FK
        string title "nullable"
        smallint current_version_number
    }
    exam_paper_versions {
        bigint id PK
        bigint exam_paper_id FK "nullable"
        bigint exam_id FK
        smallint version_number
        string status "draft|approved|archived"
        json sections_layout "nullable"
        boolean normalize_to_max_score
        decimal total_points
        longtext frozen_snapshot "nullable immutable JSON"
        bigint approved_by FK "nullable -> users"
    }
    exam_committees {
        bigint id PK
        bigint branch_id FK "-> branches"
        bigint exam_period_id FK "nullable"
        string code UK
        string name_en
        string name_ar
        string status
    }
    exam_committee_rooms {
        bigint id PK
        bigint exam_committee_id FK
        bigint classroom_id FK "-> classrooms"
        smallint exam_capacity "<= classrooms.capacity"
    }
    exam_seat_allocations {
        bigint id PK
        bigint exam_id FK
        bigint exam_committee_id FK
        bigint classroom_id FK "-> classrooms"
        bigint student_id FK "-> students"
        string seat_number "unique per exam"
    }
    exam_seat_allocation_events {
        bigint id PK
        bigint exam_seat_allocation_id FK "nullable"
        bigint exam_id FK
        bigint student_id FK "-> students"
        string event_type "allocated|reallocated|removed"
        string from_seat_number "nullable"
        string to_seat_number "nullable"
        timestamp created_at
    }
    exam_invigilator_assignments {
        bigint id PK
        bigint exam_id FK
        bigint exam_committee_id FK
        bigint staff_profile_id FK "-> staff_profiles"
        string role "primary|assistant"
        bigint replaced_by_staff_id FK "nullable -> staff_profiles"
    }
    exam_scores {
        bigint id PK
        bigint exam_id FK
        bigint student_id FK "-> students"
        decimal raw_score "nullable"
        decimal normalized_score "nullable"
        string anonymous_code "nullable"
        string status "draft|graded|moderated|approved"
    }
    exam_question_scores {
        bigint id PK
        bigint exam_score_id FK
        bigint question_id FK "-> questions"
        decimal points_awarded "nullable"
        decimal max_points
        string status "pending|graded|cancelled|adjusted"
    }
    exam_grading_logs {
        bigint id PK
        bigint exam_score_id FK
        bigint question_id FK "nullable -> questions"
        bigint actor_id FK "nullable -> users"
        string action
        decimal old_score "nullable"
        decimal new_score "nullable"
        timestamp created_at
    }
    exam_incidents {
        bigint id PK
        bigint exam_id FK
        bigint exam_committee_id FK "nullable"
        bigint student_id FK "nullable -> students"
        string incident_type
        string status "open|under_review|resolved"
        bigint escalated_behavior_incident_id FK "nullable -> behavioral_incidents"
    }

    exam_types ||--o{ exams : "classifies"
    exam_periods ||--o{ exam_period_grade_levels : "targets"
    exam_periods ||--o{ exams : "groups"
    exam_periods ||--o{ exam_committees : "organizes"
    exams ||--o{ exam_target_classes : "targets"
    exams ||--o{ exam_state_histories : "audits"
    exams ||--o{ exam_participations : "tracks"
    exams ||--o{ exam_papers : "owns"
    exam_papers ||--o{ exam_paper_versions : "versions"
    exams ||--o{ exam_paper_versions : "snapshots"
    question_tags ||--o{ question_tag_pivot : "tags"
    exam_committees ||--o{ exam_committee_rooms : "uses_classrooms"
    exam_committees ||--o{ exam_seat_allocations : "seats"
    exams ||--o{ exam_seat_allocations : "allocates"
    exam_seat_allocations ||--o{ exam_seat_allocation_events : "audits"
    exams ||--o{ exam_invigilator_assignments : "assigns"
    exam_committees ||--o{ exam_invigilator_assignments : "invigilated_by"
    exams ||--o{ exam_scores : "scores"
    exam_scores ||--o{ exam_question_scores : "breaks_down"
    exam_scores ||--o{ exam_grading_logs : "audits"
    exams ||--o{ exam_incidents : "logs"
```

---

## 5B. Existing Schema — Domain F: Grades, Results & Student Promotion (Stage 14)

*Tables from additive migrations `2026_12_25_120001_*` .. (10 new tables + additive versioning/threshold columns on Phase 05 `grading_policies` and `grading_components`).*

```mermaid
erDiagram
    student_assessment_scores {
        bigint id PK
        bigint student_id FK "-> students"
        bigint student_enrollment_id FK "-> student_enrollments"
        bigint subject_id FK "-> subjects"
        bigint academic_year_id FK "-> academic_years"
        bigint academic_term_id FK "nullable -> academic_terms"
        bigint grading_component_id FK "-> grading_components"
        string source_type "homework_summary|exam_summary|manual"
        string source_ref "unique with student/subject/year/term/component/source_type"
        decimal score "nullable"
        decimal max_score
        string status "draft|submitted|approved"
    }
    subject_results {
        bigint id PK
        bigint student_id FK "-> students"
        bigint student_enrollment_id FK "-> student_enrollments"
        bigint subject_id FK "-> subjects"
        bigint school_class_id FK "-> school_classes"
        bigint academic_year_id FK "-> academic_years"
        bigint academic_term_id FK "nullable -> academic_terms"
        bigint grading_policy_id FK "-> grading_policies"
        int policy_version
        int version
        boolean is_current
        boolean is_dirty
        longtext inputs_snapshot "immutable JSON"
        longtext outputs_snapshot "immutable JSON"
        decimal final_score
        decimal percentage
        string grade_label "nullable"
        boolean passed
        string status "draft|calculated|reviewed|approved|published"
    }
    term_results {
        bigint id PK
        bigint student_id FK "-> students"
        bigint student_enrollment_id FK "-> student_enrollments"
        bigint school_class_id FK "-> school_classes"
        bigint academic_year_id FK "-> academic_years"
        bigint academic_term_id FK "-> academic_terms"
        bigint grading_policy_id FK "-> grading_policies"
        int policy_version
        int version
        boolean is_current
        boolean is_dirty
        decimal total_score
        decimal percentage
        string grade_label "nullable"
        boolean passed
        smallint class_rank "nullable"
        string status "draft|calculated|reviewed|approved|published"
    }
    annual_results {
        bigint id PK
        bigint student_id FK "-> students"
        bigint student_enrollment_id FK "-> student_enrollments"
        bigint school_class_id FK "-> school_classes"
        bigint academic_year_id FK "-> academic_years"
        bigint grading_policy_id FK "-> grading_policies"
        int policy_version
        int version
        boolean is_current
        boolean is_dirty
        decimal total_score
        decimal percentage
        string grade_label "nullable"
        boolean passed
        smallint class_rank "nullable"
        string status "draft|calculated|reviewed|approved|published"
    }
    result_moderation_logs {
        bigint id PK
        string result_type "subject|term|annual"
        bigint result_id
        bigint actor_id FK "nullable -> users"
        string action
        text note "nullable"
        timestamp created_at
    }
    promotion_runs {
        bigint id PK
        bigint branch_id FK "-> branches"
        bigint from_academic_year_id FK "-> academic_years"
        bigint to_academic_year_id FK "-> academic_years"
        string status "checklist|simulated|approved|executing|completed|failed"
        json checklist_snapshot "nullable"
        json summary_snapshot "nullable"
    }
    promotion_run_items {
        bigint id PK
        bigint promotion_run_id FK
        bigint student_id FK "-> students"
        bigint from_enrollment_id FK "-> student_enrollments"
        bigint from_grade_level_id FK "-> grade_levels"
        bigint to_grade_level_id FK "nullable -> grade_levels"
        string decision "promoted|repeating|graduated|transferred|withdrawn|pending"
        boolean is_override
        bigint target_enrollment_id FK "nullable -> student_enrollments"
    }
    report_card_templates {
        bigint id PK
        string name_en
        string name_ar
        bigint educational_stage_id FK "nullable -> educational_stages"
        string document_type "AcademicDocumentType"
        int version
        json layout_config
        boolean is_active
    }
    issued_academic_documents {
        bigint id PK
        string document_number UK
        bigint student_id FK "-> students"
        bigint academic_year_id FK "-> academic_years"
        bigint academic_term_id FK "nullable -> academic_terms"
        bigint template_id FK "-> report_card_templates"
        int template_version
        string document_type
        string verification_token UK "64-char zero-PII QR token"
        longtext data_snapshot "immutable JSON"
        string status "issued|revoked"
        bigint reissued_from_id FK "nullable -> issued_academic_documents"
    }
    grade_appeals {
        bigint id PK
        bigint student_id FK "-> students"
        bigint subject_result_id FK "-> subject_results"
        bigint exam_score_id FK "nullable -> exam_scores"
        bigint requested_by FK "-> users"
        string status "submitted|under_review|approved|rejected"
        decimal adjusted_score "nullable"
        bigint decided_by FK "nullable -> users"
    }

    promotion_runs ||--o{ promotion_run_items : "contains"
    report_card_templates ||--o{ issued_academic_documents : "renders"
    issued_academic_documents ||--o{ issued_academic_documents : "reissued_from"
    subject_results ||--o{ grade_appeals : "appealed_by"
```

---

## 5F. Existing Schema — Domain H: Student & Parent Portals (Phase 15 — IMPLEMENTED)

*Additive Stage 15 columns on `educational_stages` (`student_portal_enabled`) and `student_guardians` (`portal_access_blocked`, `portal_blocked_by`, `portal_blocked_at`, `portal_block_reason`), plus `student_request_replies` (Phase 09 thread extension) and `portal_document_download_logs` (append-only download audit).*

```mermaid
erDiagram
    educational_stages {
        bigint id PK
        boolean student_portal_enabled "additive — Stage 15"
    }
    student_guardians {
        bigint id PK
        bigint student_id FK "-> students"
        bigint guardian_id FK "-> guardians"
        boolean can_view_academic
        boolean can_view_financial
        boolean portal_access_blocked "additive — Stage 15"
        bigint portal_blocked_by FK "nullable -> users"
        timestamp portal_blocked_at "nullable"
        text portal_block_reason "nullable"
    }
    student_request_replies {
        bigint id PK
        bigint student_request_id FK "-> student_requests"
        bigint user_id FK "-> users"
        text body
        boolean is_internal
        timestamp created_at
    }
    portal_document_download_logs {
        bigint id PK
        bigint user_id FK "-> users"
        string portal_type "student|parent"
        bigint student_id FK "-> students"
        string document_type
        bigint document_id
        string ip_address "nullable"
        string user_agent "nullable"
        timestamp downloaded_at
    }
```

---

## 6. Planned Future Entities (**PLANNED — NOT YET CREATED**)

The following tables do **not** exist yet and are listed strictly as planned architectural touchpoints for upcoming phases:

| Target Phase | Planned Core Tables | Key Foreign Keys to Existing Schema |
|---|---|---|
| **Phase 08 — Students & Admissions** | `admission_cycles`, `admission_applications`, `admission_documents`, `admission_interviews`, `students`, `guardians`, `student_guardians`, `student_enrollments`, `student_class_cards` | `users.id`, `academic_years.id`, `branches.id`, `grade_levels.id`, `school_classes.id`, `staff_profiles.id` |
| **Phase 09 — Student Affairs** | `student_incidents`, `parent_summons`, `parent_meetings`, `student_requests` | `students.id`, `guardians.id`, `academic_years.id`, `branches.id`, `staff_profiles.id` |
| **Phase 10 — Timetable** | `timetable_templates`, `timetable_periods`, `timetable_entries` | `academic_years.id`, `academic_terms.id`, `school_classes.id`, `subject_offerings.id`, `classrooms.id`, `staff_profiles.id` |
| **Phase 11 — Attendance & Floor Supervision (IMPLEMENTED)** | `attendance_sessions`, `attendance_records`, `attendance_daily_summaries`, `attendance_session_reopens`, `attendance_excuses`, `authorized_pickups`, `early_departure_requests`, `early_departure_exits`, `class_supervision_sessions`, `attendance_handovers`, `attendance_corrections`, `notifications` | `branches.id`, `academic_years.id`, `school_classes.id`, `students.id`, `student_enrollments.id`, `timetable_entries.id`, `users.id` |
| **Phase 12A — Learning Management (IMPLEMENTED)** | `learning_settings`, `learning_content_sets`, `learning_spaces`, `learning_units`, `lessons`, `lesson_publications`, `learning_resources`, `lesson_resources`, `lesson_progress`, `questions`, `question_options`, `homework`, `homework_questions`, `homework_attachments`, `homework_submissions`, `homework_submission_files`, `homework_answers`, `homework_grading_logs`, `homework_completion_marks` | `curricula.id`, `subjects.id`, `grade_levels.id`, `school_classes.id`, `academic_years.id`, `students.id`, `student_enrollments.id`, `users.id` |
| **Phase 13A — Examinations & Control (IMPLEMENTED)** | `examination_settings`, `exam_types`, `exam_periods`, `exam_period_grade_levels`, `exams`, `exam_target_classes`, `exam_state_histories`, `exam_participations`, `question_tags`, `question_tag_pivot`, `exam_papers`, `exam_paper_versions`, `exam_committees`, `exam_committee_rooms`, `exam_seat_allocations`, `exam_seat_allocation_events`, `exam_invigilator_assignments`, `exam_scores`, `exam_question_scores`, `exam_grading_logs`, `exam_incidents` (plus additive columns on `questions`) | `branches.id`, `academic_years.id`, `academic_terms.id`, `grading_components.id`, `subjects.id`, `grade_levels.id`, `school_classes.id`, `classrooms.id`, `staff_profiles.id`, `students.id`, `student_enrollments.id`, `attendance_excuses.id`, `behavioral_incidents.id`, `questions.id`, `users.id` |
| **Phase 13B — Online Exam Engine (PLANNED)** | `exam_attempts`, `exam_attempt_answers`, `exam_attempt_events`, `exam_accommodations` | `exams.id`, `exam_paper_versions.id`, `students.id`, `users.id` |
| **Phase 14 — Grades, Results & Promotion (IMPLEMENTED)** | `student_assessment_scores`, `subject_results`, `term_results`, `annual_results`, `result_moderation_logs`, `promotion_runs`, `promotion_run_items`, `report_card_templates`, `issued_academic_documents`, `grade_appeals` (plus additive versioning/threshold columns on `grading_policies` and `grading_components`) | `students.id`, `student_enrollments.id`, `subjects.id`, `school_classes.id`, `branches.id`, `academic_years.id`, `academic_terms.id`, `grading_policies.id`, `grading_components.id`, `educational_stages.id`, `grade_levels.id`, `exam_scores.id`, `users.id` |
| **Phase 15 — Student & Parent Portals (IMPLEMENTED)** | `portal_document_download_logs`, `student_request_replies` (plus additive `student_portal_enabled` on `educational_stages` and `portal_access_blocked`, `portal_blocked_by`, `portal_blocked_at`, `portal_block_reason` on `student_guardians`) | `users.id`, `students.id`, `guardians.id`, `student_requests.id`, `educational_stages.id` |
| **Phase 17 — Finance (Optional — PLANNED)** | `billable_categories`, `billable_items`, `price_lists`, `price_list_items`, `student_financial_accounts`, `charges`, `invoices`, `invoice_items`, `installment_plans`, `installments`, `discounts`, `charge_discounts`, `payment_methods`, `payment_transactions`, `payment_attempts`, `payment_events`, `payment_allocations`, `reconciliation_runs`, `reconciliation_items`, `refunds`, `financial_adjustments`, `cash_drawer_sessions`, `financial_documents` *(all monetary columns `DECIMAL(12,2)`)* | `branches.id`, `academic_years.id`, `educational_stages.id`, `grade_levels.id`, `students.id`, `student_enrollments.id`, `guardians.id`, `users.id` |
| **Phase 17B — HR & Payroll (Optional)** | `salary_structures`, `payroll_runs`, `payslips`, `staff_evaluations` | `staff_profiles.id`, `branches.id` |
| **Phase 18 — Operations (Optional)** | `library_books`, `library_loans`, `bus_routes`, `clinic_visits`, `activities`, `inventory_items` *(zero local pricing/payment tables — consumes Phase 17 D13 `FinanceChargeContract`)* | `branches.id`, `students.id`, `staff_profiles.id` |

---

## 7. PLANNED — Phase 17 Finance (Not Yet Migrated)

> **Status:** **PLANNED — Phase 17 Finance (Documentation Baseline, 2026-12-25).** None of the tables below exist in `database/migrations/` yet. Full column-level specifications and Mermaid ERD live in [docs/finance/FINANCE-ERD-PROPOSAL.md](../finance/FINANCE-ERD-PROPOSAL.md) and align with Decisions **D1–D17** in [docs/finance/FINANCIAL-ARCHITECTURE-DECISIONS.md](../finance/FINANCIAL-ARCHITECTURE-DECISIONS.md).

**Design Invariants:**
- **Zero hardcoded prices (D1):** All pricing lives in `billable_categories`, `billable_items`, `price_lists`, and `price_list_items`.
- **Three separated domains (D2):** Pricing Catalog, Billing & Accounts, and Payment Ledger & Reconciliation evolve independently.
- **Monetary precision (D15):** Every monetary column uses `DECIMAL(12,2)` (never `float`); currency code and formatting come from `school_localization_settings`.
- **Append-only integrity (D8, D11):** `payment_events`, `refunds`, and `financial_adjustments` are append-only; confirmed financial records are never edited or deleted.
- **Reused existing foreign keys:** `branches.id`, `academic_years.id`, `educational_stages.id`, `grade_levels.id`, `students.id`, `student_enrollments.id`, `guardians.id`, `users.id`.

| Finance Subdomain | Planned Tables (Not Yet Migrated) | Purpose & Key Foreign Keys |
|---|---|---|
| **Pricing Catalog (D1–D3)** | `billable_categories`, `billable_items`, `price_lists`, `price_list_items` | DB-backed fee catalog and versioned price lists scoped by `academic_years.id`, `branches.id`, `educational_stages.id`, `grade_levels.id`, study system, student category, and effective dates. |
| **Accounts & Billing (D4–D7)** | `student_financial_accounts`, `charges`, `invoices`, `invoice_items`, `installment_plans`, `installments`, `discounts`, `charge_discounts` | Per-student financial accounts (`students.id`, `guardians.id` with `can_view_financial`), immutable price snapshots on `charges` / `invoice_items`, multi-charge & sibling invoices, installment schedules, and approved discounts/waivers. |
| **Payments, Reconciliation & Controls (D8–D12, D17)** | `payment_methods`, `payment_transactions`, `payment_attempts`, `payment_events`, `payment_allocations`, `reconciliation_runs`, `reconciliation_items`, `refunds`, `financial_adjustments`, `cash_drawer_sessions`, `financial_documents` | Internal single-source-of-truth payment ledger (9 statuses including `under_review`), idempotent webhook/reconciliation tracking, partial/multi-student allocations, append-only refunds & adjustments, segregated cash drawer daily close (`users.id`, `branches.id`), and branded PDF receipts/statements. |
