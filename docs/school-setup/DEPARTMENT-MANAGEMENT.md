# School Departments Specification

- **Scope:** Organizational and administrative departments (`school_departments`) — distinct from academic subject departments (Phase 06/07).
- **Fields:** Bilingual `name_en`/`name_ar`, unique `code`, bilingual descriptions, optional `branch_id` (null = school-wide), optional `head_user_id`, and `status` (`active`, `inactive`, `archived`).
- **Routes & UI:** `/school-setup/departments` (`departments.view`, `departments.create`, `departments.update`) → `resources/js/pages/school-setup/departments.tsx`.
