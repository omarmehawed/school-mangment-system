# Changelog

All notable milestones, architectural decisions, and phase deliveries for the **School Management System & LMS** are documented in this file.

---

## Phase 07 — Staff & Teacher Management (2026-12-21)

- Synced `ModuleRegistry` with `academic` (core), `staff` (core), and optional disabled `hr_payroll`.
- Implemented `app/Modules/Staff/` (4 additive migrations / 17 tables, 7 bilingual enums, 15 models, 4 services, 1 policy, 7 controllers, 8 bilingual React pages):
  - Staff Profiles (auto `EMP-0001`, encrypted `national_id` with `staff.view_sensitive`, validated status transitions with account/session side effects, branch/department scoping).
  - Teacher Details (qualifications, certifications, experiences, teachable subjects).
  - Teaching Assignments & Class Teachers (offering compatibility, teachable-subject rule with override, co-teaching, branch compatibility, full history).
  - Floor Supervisor Designation + reusable `supervisedClassIdsForUserOnDate()` scope for Phases 10/11.
  - Contract Metadata (single active contract, no salary/payroll fields) & Private Documents (private disk + authorized audited downloads).
  - Transactional Leave Management (Phase 05 working days & holiday exclusions, overlap protection, balance deduction & cancellation restoration, `onApprovedLeaveOnDate()` scope).
  - Staff Self-Service portal (contact-only updates + own leave submission).
- Added 25 Phase 07 permissions to `PermissionCatalog`/`RoleCatalog` and idempotent `LeaveTypeSeeder`.
- Published Phase 07 docs under `docs/staff/` and `docs/development/PHASE-07-COMPLETION.md`.

---

## [Unreleased] — Governance Sprint (2026-12-21)

### Documentation & Governance
- Audited Phases `01.01` through `06` against the live repository and native Ubuntu environment ([PROJECT-STATUS-AUDIT.md](docs/project/PROJECT-STATUS-AUDIT.md)).
- Documented Phase 00 master documentation gaps and prioritized plan ([PHASE-00-DOCUMENTATION-GAP.md](docs/project/PHASE-00-DOCUMENTATION-GAP.md)).
- Recorded approved architectural decisions in [ROADMAP-ALIGNMENT.md](docs/project/ROADMAP-ALIGNMENT.md):
  - **Decision 1:** Deferred **Student Class Card (بطاقة الفصل)** to Phase 08; Phase 06 core Academic Structure remains as committed.
  - **Decision 2:** Confirmed **Admissions & Enrollment** inside Phase 08 with explicit in-scope vs. deferred boundaries.
  - **Decision 3:** Separated **Full HR (Payroll, Salaries, Performance Evaluation)** into an optional module (`hr_payroll`), disabled by default, scheduled after Phase 07.
  - Tracked Audit Log Explorer UI (Phase 20), Playwright E2E/RTL suite (before Phase 15), and confirmed the 2 skipped `RegistrationTest` cases are expected due to disabled public self-registration.
- Created master governance documents:
  - [docs/project/PRD-VISION-AND-SCOPE.md](docs/project/PRD-VISION-AND-SCOPE.md)
  - [docs/project/MODULE-TREE-AND-DEPENDENCIES.md](docs/project/MODULE-TREE-AND-DEPENDENCIES.md)
  - [docs/project/MASTER-DATABASE-ERD.md](docs/project/MASTER-DATABASE-ERD.md)

---

## Phases 01.01 – 06 — Initial Platform, Core, Auth, Frontend, School Setup & Academic Structure

**Commit:** `d2fb084` (`feat: initialize project with core, auth, and academic modules`)

### Phase 01.01 — Native Ubuntu Local Development Environment
- Verified native Ubuntu 26.04.1 LTS stack with **no Docker**: PHP `8.5.4`, Composer `2.9.5`, Node.js `v24.15.0`, npm `11.12.1`, MySQL `8.4.13 LTS`, Redis `8.0.5`, Mailpit `v1.35.1`.
- Added environment verification scripts (`scripts/check-environment.sh`, `scripts/check-services.sh`, `scripts/check-database.sh`) and storage directory foundation (`storage/public/`, `storage/private/`, `storage/temporary/`).

### Phase 01.02 — Laravel 13 Application & React 19 Starter Kit
- Installed Laravel `13.48.0` with the official React Starter Kit (`React 19`, `TypeScript`, `Inertia.js 3`, `Tailwind CSS 4`, `shadcn/ui`, `Vite+ 1.8.0`).
- Removed `laravel/sail` to enforce the native-only infrastructure policy.

### Phase 02 — Backend Architecture & Core Foundation
- Established Modular Monolith architecture under `app/Modules/` and `app/Shared/`.
- Configured Laravel Horizon (`v5.52`) on native Redis, `php artisan app:health-check` (`SystemHealthService`), Laravel Pint, and Larastan Level 7.
- Published backend architecture and engineering standards under `docs/architecture/` and `docs/standards/`.

### Phase 03 — Authentication, Users, Roles & Permissions
- Customized Laravel Fortify for username/email authentication, disabled public self-registration by default, enforced `AccountStatus` and forced password change flows.
- Integrated `spatie/laravel-permission 8.6` with 24 default school roles, protected `School Administrator` role, `BranchContext` (`SessionBranchContext`), `authentication_logs`, and `php artisan school:admin:create`.
- Delivered bilingual User & Role management screens under `resources/js/pages/admin/`.

### Phase 04 — Frontend Foundation & Application Layout
- Implemented centralized design tokens (`--brand-*`, status tokens, Light/Dark themes) and bilingual EN/AR + RTL/LTR architecture (`resources/js/i18n/messages.ts`, `LanguageSwitcher`, `LtrText`).
- Built permission-gated navigation (`resources/js/config/navigation.ts`), 5 role-based layouts (`administration`, `teacher`, `student`, `parent`, `staff`), `DataTable` (`@tanstack/react-table 9.3.1`), `ChartCard` (`recharts 3.11.3`), and shared form/feedback components.

### Phase 05 — School Setup & Configuration
- Implemented `app/Modules/SchoolSetup/` (4 migrations / 15 tables, 14 models, 12 controllers, 39 routes, 12 React pages): single-school Profile, dynamic Branding, Branch Management (default Main Branch), School Departments, Localization, Academic Years & Terms, Calendar, Working Days/Schedule, Grading & Attendance Policies, Optional Module Registry, and 13-step Setup Wizard.
- Added local-dev `SchoolAdminSeeder` (guarded against production execution).

### Phase 06 — Academic Structure Management
- Implemented `app/Modules/Academic/` (3 migrations / 15 tables, 5 enums, 15 models, 12 controllers, 40 routes, 12 React pages, 38 permissions): Educational Stages, Grade Levels, Branch Academic Availability, Academic Departments, Subject Categories, Subjects, Subject Offerings, Curricula / Versions / Units / Learning Objectives, Teaching Plans, Academic Classes (with bulk preview and previous-year copy), and Physical Classrooms.
- Verified full quality gate: Pint PASS, Larastan Level 7 (0 errors), TypeScript (0 errors), Vite build PASS, Pest (84 passed, 2 expected skips, 354 assertions).
- *Note:* Student Class Card (بطاقة الفصل) deferred to Phase 08 per Approved Decision 1.

---

## Initial Repository Bootstrap

**Commit:** `f022aaf` (`first commit`)
- Initialized repository with root `README.md`.
