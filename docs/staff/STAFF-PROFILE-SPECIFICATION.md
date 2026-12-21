# STAFF PROFILE & ACCOUNT LINKING SPECIFICATION

- **Table:** `staff_profiles` (soft deletes enabled; referenced records are archived rather than hard deleted).
- **Identity:** Unique `employee_number` (auto-generated `EMP-0001`), optional 1:1 unique `user_id`, bilingual `first_name_en/ar`, `last_name_en/ar`, `job_title_en/ar`, `staff_type` (`StaffType`), `status` (`StaffStatus`), `hire_date`, `branch_id`, `school_department_id`.
- **Sensitive Data:** `national_id` uses Laravel `encrypted` cast and is masked in UI unless the actor holds `staff.view_sensitive`; `notes` are also gated by `staff.view_sensitive`.
- **Status Lifecycle (`StaffLifecycleService`):** Enforces `StaffStatus::canTransitionTo()`, requires a reason, logs to `staff_activity_logs`, and automatically suspends/disables the linked user account + revokes all active sessions when transitioning to `suspended`, `resigned`, or `terminated`.
- **Account Linking & Provisioning:** Link an existing unlinked user or provision a new account directly from the staff profile (`RoleGovernanceService` prevents privilege escalation; branch assignment is synced automatically).
- **Teacher Details:** 1:1 `teacher_profiles` with optional `academic_department_id`, `teacher_qualifications`, `teacher_certifications`, `teacher_work_experiences`, and `teacher_subjects` pivot.
