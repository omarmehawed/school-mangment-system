# Changelog

All notable milestones, architectural decisions, and phase deliveries for the **School Management System & LMS** are documented in this file.

---

## Batches 3, 4 & 5 — LMS Quizzes & Offline/Monitoring Engine, Teacher Portal Overhaul, and Parent Portal Overhaul (2026-12-26)

- **Batch 3 — LMS Quizzes, Shared Excel Templates, Offline Exam Persistence & Configurable Anti-Cheating Monitoring:**
  - Added `lms_quizzes`, `lms_quiz_class`, `lms_quiz_questions`, `lms_quiz_attempts`, `lms_quiz_answers`, and `lms_quiz_templates` plus monitoring/offline-sync columns on `exams` and `exam_attempts`.
  - Implemented `LmsQuizController`, `StudentQuizController`, `QuizTemplateController`, `LmsQuizService`, and `QuizTemplateExcelService` (versioned v1.0 `.xlsx` export with zero student data, row-level validated preview rejecting invalid rows, and fail-closed import creating independent unpublished draft copies).
  - Implemented IndexedDB offline answer persistence (`resources/js/lib/exam-indexeddb.ts`), offline submission lock + monotonic `sync-offline` endpoint with grace window, configurable anti-cheating monitoring (`fullscreen_exit`, `tab_switch`, `copy_attempt`, `max_warnings`, `flag_only` vs `auto_submit`, with `disconnected` never incrementing warnings), and Live Monitor timeline/filter enhancements.
- **Batch 4 — Dedicated Teacher Portal Workspace (`/teacher/*`):**
  - Added `teacher_tasks` table (`TeacherTask` model with CRUD + strict IDOR protection) and expanded `TeacherPortalController`, `TeacherWorkspaceService`, and `TeacherAcademicWorkspaceService` across all 18 Teacher Portal routes.
  - Wired `TeacherLayout` (`resources/js/layouts/teacher/layout.tsx`) in `resources/js/app.tsx`, replaced the Teacher sidebar in `resources/js/config/navigation.ts` with the complete 18-item Teacher workspace navigation, and delivered 18 Light-Mode bilingual EN/AR pages under `resources/js/pages/teacher/` (including `can_publish_final_results === false` on Teacher Gradebook).
- **Batch 5 — Dedicated Parent Portal Workspace (`/portal/parent/*`):**
  - Added `ParentFinanceDataService` and expanded `ParentPortalController` & `ParentPortalDataService` across all 16 Parent Portal routes with persistent child switcher, Exam Card seat allocations/issuance state, `can_view_financial` + `finance` module-gated My Fees & Payments, non-mutating `pending` Class Transfer Requests, Summons acknowledge/reschedule, and branch-scoped published Lost & Found.
  - Updated `resources/js/config/navigation.ts` with the 16-item Parent sidebar (`moduleKey: 'finance'` on Fees & Payments) and delivered 16 Light-Mode bilingual EN/AR pages under `resources/js/pages/portals/parent/`.

---

## Phase 17 — Finance Core & Billing (Optional Module) & Phase 23 — Teacher Portal (2026-12-25)

- **Shared Registry & Permissions:** Registered `FinanceServiceProvider` and `TeacherPortalServiceProvider` in `bootstrap/providers.php`, registered `teacher_portal` (core) in `ModuleRegistry` alongside optional `finance` & `installments`, and bumped `PermissionCatalog::CURRENT_VERSION` to `17` with 15 new `finance.*` keys and 5 `teacher_portal.*` keys mapped in `RoleCatalog` with Segregation of Duties (SoD).
- **Phase 17 — Finance Core (`app/Modules/Finance/`, `/finance`):**
  - Added 5 additive migrations creating 23 tables with `DECIMAL(12,2)` monetary columns (`MoneyMath` using `bcmath`, zero `float`), 11 enums, and 23 models.
  - Implemented Dynamic Pricing (`PriceResolutionService`), Billing & Installments (`FinanceBillingService`), `FinanceChargeContract` (D13 `(source_type, source_id)` idempotency, D14 optional-module pass-through when disabled, `0.00` skip), Payment Ledger (`PaymentLedgerService`, 9 canonical statuses, append-only events/allocations/refunds/documents), and 3 adapters (`ManualCashGatewayAdapter`, `BankTransferGatewayAdapter`, `FakeSandboxGatewayAdapter` with HMAC-SHA256 webhooks covering scenarios S1–S8).
  - Built branded EN/AR PDFs (`receipt`, `invoice`, `statement`, `refund-note`, `report`) via `ChromiumPdfService`, Excel exports via `XlsxExporter`, and the unified 6-tab React Finance Hub (`resources/js/pages/finance/`) separating Collected Cash vs Outstanding Receivables.
- **Phase 23 — Teacher Portal (`app/Modules/TeacherPortal/`, `/teacher`):**
  - Added 2 additive migrations creating 6 tables (`teacher_notes`, `student_referrals`, `teacher_requests`, `teacher_request_attachments`, `teacher_request_reviews`, `teacher_portal_preferences`), 7 enums, and 6 models.
  - Implemented `TeacherScopeService` (strict multi-branch/class/subject IDOR 403 enforcement, zero finance/medical/confidential leakage) and `TeacherWorkspaceService` aggregating existing Timetable, Attendance, Learning, Examinations, and Results engines without duplication.
  - Built the unified 8-tab React Teacher Portal (`resources/js/pages/teacher/`) and published `docs/development/PHASE-23-TEACHER-PORTAL.md`.

---

## Phase 15 — Student & Parent Portals (Stage 15) (2026-12-25)

- Registered core module `portals` in `ModuleRegistry` (dependencies: `students`, `student_affairs`, `attendance`, `learning`, `examinations`, `results`, `school_setup`) and bumped `PermissionCatalog::CURRENT_VERSION` to `16` with 4 bilingual EN/AR permissions (`portal.student.access`, `portal.parent.access`, `portal.requests.create`, `portal.guardian_access.manage`) mapped in `RoleCatalog`.
- Implemented `app/Modules/Portals/` as a **pure presentation and request-routing layer** over existing Attendance (11), Learning (12A), Examinations (13A/13B), Results (14), and Student Affairs (09) services — with zero duplicate domain engines and no Teacher Portal:
  - **Student Portal (`/portal/student/*`):** Gated per educational stage via `educational_stages.student_portal_enabled` with a mobile-first bottom tab bar (`Home / Learning / Attendance / Results / More`).
  - **Parent Portal (`/portal/parent/*`):** Persistent header child switcher + "All Children" overview, per-link guardian access blocking (`student_guardians.portal_access_blocked`, `portal_blocked_by`, `portal_blocked_at`, `portal_block_reason`, audited), and HTTP redirects from legacy `/guardian/*` routes to `/portal/parent/*`.
  - **Unified "My Requests":** Routes seamlessly to Phase 09 `student_requests` (+ `student_request_replies`), Phase 11 excuses & early departures, and Phase 14 grade appeals.
  - **Light PWA & Security:** Added `manifest.webmanifest` and static-assets-only `sw.js` (never caching authenticated HTML, JSON, or student data), strict IDOR boundaries, rate limiting, and append-only `portal_document_download_logs`.
  - **Finance Phase 17 Readiness Hook:** Financial summary/widgets gated behind `finance` module toggle + `student_guardians.can_view_financial` + not blocked (Decision D14).
- Published Stage 15 documentation under `docs/portals/` (`STUDENT-AND-PARENT-PORTALS.md`, `PORTALS-PERMISSIONS-MATRIX.md`) and updated master ERD, module tree, and README.

---

## Phase 14 — Grades, Results & Student Promotion (Stage 14) (2026-12-25)

- Registered core module `results` in `ModuleRegistry` (dependencies: `examinations`, `learning`, `attendance`, `students`, `school_setup`) and bumped `PermissionCatalog::CURRENT_VERSION` to `15` with 13 bilingual EN/AR `results.*`, `promotion.*`, `report_cards.*`, and `appeals.*` permissions mapped in `RoleCatalog`.
- Implemented `app/Modules/Results/` (additive migrations adding 10 new tables + versioning/threshold columns on Phase 05 `grading_policies` and `grading_components`, 8 enums, 10 models):
  - **Zero-Duplication Policy Reuse:** Extended Phase 05 `grading_policies` (`version`, `parent_policy_id`, `annual_aggregation_rule`, `class_rank_enabled`, `is_locked`) and `grading_components` (`min_score_threshold`, `is_required`) with copy-on-write locking when referenced by approved results.
  - **Pure Calculation Engine & Immutable Snapshots:** `ResultCalculationEngine` supporting direct sum vs. weighted aggregation, component minimums, policy-driven rounding/precision, missing-score rules, and immutable versioned snapshots (`policy_version`, `version`, `is_current`, `is_dirty`, `inputs_snapshot`, `outputs_snapshot`) across `subject_results`, `term_results`, and `annual_results`, plus append-only `result_moderation_logs`.
  - **Idempotent Promotion Wizard:** Multi-step workflow (`checklist -> simulated -> approved -> executing -> completed`) backed by `promotion_runs` and `promotion_run_items`; inserts new target-year `student_enrollments` without overwriting history and hands off to Phase 08 Class Distribution and Phase 12A Copy Content.
  - **Report Cards, Batch PDF & Zero-PII QR Verification:** Configurable per-stage `report_card_templates`, single & queued batch PDFs via `ChromiumPdfService` + `batch_pdf_jobs`, immutable `issued_academic_documents`, 64-char `verification_token` QR verification (zero PII in URL), and audited revoke/reissue creating new records.
  - **Grade Appeals:** Fee-free `grade_appeals` (ready for Phase 17 D13 `FinanceChargeContract`); approved appeals write corrections to Phase 13 `exam_grading_logs`, mark affected results dirty, and recalculate a new snapshot version.
- Published Stage 14 documentation under `docs/results/` (`PHASE-14-INITIAL-AUDIT.md`, `CALCULATION-AND-PROMOTION.md`, `REPORT-CARDS-AND-VERIFICATION.md`, `RESULTS-PERMISSIONS-MATRIX.md`) and updated master ERD, module tree, and README.

---

## Financial Architecture Decisions & Phase 17 Blueprint (Docs-Only Milestone) (2026-12-25)

- Completed a **documentation-only** architectural baseline for **Phase 17 (Optional Finance & Installments)** with zero PHP, TypeScript, route, or database migration changes (Phase 17 remains **PLANNED**).
- Published the Phase 17 finance specification suite under `docs/finance/`:
  - [FINANCE-AUDIT.md](docs/finance/FINANCE-AUDIT.md): repository hook-point audit (`ModuleRegistry`, `AdmissionApplication`, `StudentGuardian`, `StudentRequestType`, `SchoolLocalizationSetting`, `ChromiumPdfService`, `XlsxExporter`).
  - [FINANCIAL-ARCHITECTURE-DECISIONS.md](docs/finance/FINANCIAL-ARCHITECTURE-DECISIONS.md): approved Decisions **D1–D17** (DB-backed pricing, Pricing/Billing/Payments separation, versioned price lists, frozen snapshots, internal 9-status payment ledger, signed webhook/reconciliation invariants, 3 Phase 17 adapters including Fake Sandbox Gateway, append-only refunds/adjustments, branded PDFs, D13 `FinanceChargeContract`, D14 optional-module safety, `DECIMAL(12,2)` single currency, operational reporting boundary, and RBAC/segregation of duties).
  - [FINANCE-ERD-PROPOSAL.md](docs/finance/FINANCE-ERD-PROPOSAL.md): planned Phase 17 database ERD (`Not Yet Migrated`).
  - [PAYMENT-FLOW-SPEC.md](docs/finance/PAYMENT-FLOW-SPEC.md): 6 payment, webhook, reconciliation, manual collection, and refund sequence specifications.
  - [INTEGRATION-CONTRACT.md](docs/finance/INTEGRATION-CONTRACT.md): D13 `FinanceChargeContract` PHP interface, domain events, and 6 worked cross-module examples.
  - [PHASE-17-BREAKDOWN.md](docs/finance/PHASE-17-BREAKDOWN.md): 20-subphase implementation roadmap (`17.01`–`17.20`), 10-scenario Fake Sandbox Gateway test suite, and Cross-Phase Impact for Phases 15, 18, and 20.
  - [OPEN-QUESTIONS.md](docs/finance/OPEN-QUESTIONS.md): school-owner policy decision checklist (`OQ-01`–`OQ-09`).
- Updated master project governance docs to align with Decision 4 (Phase 17 Finance):
  - [docs/project/MODULE-TREE-AND-DEPENDENCIES.md](docs/project/MODULE-TREE-AND-DEPENDENCIES.md)
  - [docs/project/MASTER-DATABASE-ERD.md](docs/project/MASTER-DATABASE-ERD.md) (added clearly marked `PLANNED — Phase 17 Finance` section)
  - [docs/project/ROADMAP-ALIGNMENT.md](docs/project/ROADMAP-ALIGNMENT.md)

---

## Phase 13A — Examinations & Control (Stage 13A) (2026-12-25)

- Registered core module `examinations` in `ModuleRegistry` (dependencies: `learning`, `students`, `staff`, `school_setup`) and bumped `PermissionCatalog::CURRENT_VERSION` to `13` with 15 bilingual EN/AR `examinations.*` permissions mapped in `RoleCatalog`.
- Implemented `app/Modules/Examinations/` foundation & architecture (6 additive migrations / 17 new tables + 3 additive columns on `questions`, 12 enums, 17 models, 3 explicit state machines):
  - **Explicit State Machines & Retakes:** `ExamLifecycleMachine`, `GradingLifecycleMachine`, and `AttemptLifecycleMachine` (prepared for Stage 13B) with append-only `exam_state_histories`, plus `exam_types.retake_allowed`, `exams.attempts_allowed`, and `exams.scoring_rule` (`best | latest | first | average`).
  - **Shared Question Bank & Immutable Papers:** Extended Phase 12A `questions` with `learning_unit_id`, `lesson_id`, `difficulty` (`easy | medium | hard`), normalized `question_tags` + `question_tag_pivot`, and extended `QuestionType` (`matching`, `fill_in_blank`, `numerical`); added `exam_papers` and `exam_paper_versions` with immutable `frozen_snapshot` on approval.
  - **Committees, Seating & Participation Sync:** Reused Phase 06 `classrooms` via `exam_committee_rooms` (`exam_capacity <= classrooms.capacity`), distinct `exam_seat_allocations.seat_number` (separate from `students.student_number`), append-only `exam_seat_allocation_events`, `exam_invigilator_assignments` (validated against Phase 07 `StaffProfile::scopeOnApprovedLeaveOnDate()`), and auto-synced `exam_participations` (linked to `student_enrollments` and Phase 11 `attendance_excuses`).
  - **Grading, Moderation, Incidents & Phase 14 Contract:** Normalized `exam_question_scores`, append-only `exam_grading_logs`, optional anonymous grading (`anonymous_code`), question cancellation/recalculation, `exam_incidents` with explicit manual escalation to Phase 09 `behavioral_incidents` (`escalated_behavior_incident_id`), and read-only `ExaminationScoreSummaryService` contract for Phase 14.
- Published Stage 13A documentation under `docs/examinations/` (`STATE-MACHINES.md`, `QUESTION-BANK-AND-PAPERS.md`, `COMMITTEES-AND-ALLOCATION.md`, `GRADING-MODERATION-AND-CONTRACT.md`, `EXAMINATIONS-PERMISSIONS-MATRIX.md`).

---

## Phase 12A — Learning Management (Stage 12A) & Hardening Pass (2026-12-23)

- Registered core module `learning` in `ModuleRegistry` and added bilingual EN/AR permissions to `PermissionCatalog` / `RoleCatalog`.
- Implemented `app/Modules/Learning/` (3 additive migrations / 15 tables, 7 enums, 16 models, 7 services, 3 scheduled jobs, 4 controllers):
  - Authoring vs. delivery split (`learning_content_sets` + per-class `lesson_publications`, no parallel teacher-assignment table).
  - TipTap rich text editor (`RichTextEditor`) + server-side `HtmlSanitizerService` (XSS & configurable embed allowlist).
  - Private resources library (`learning_resources`, `lesson_resources`) with authorized downloads & archive.
  - Shared Question Model (`questions`, `question_options`, `homework_questions` snapshot) ready for Phase 13 without a bank UI.
  - Multi-class homework (`homework_group_id`), 15-second Quick Homework modal, due-date crowding warning, book homework (`no_submission`) tap-cycle completion grid, client-compressed multi-photo submission, auto-grading (MCQ/True-False/exact short answer), answer secrecy before release, Grading Navigator, append-only `homework_grading_logs`, and read-only `HomeworkScoreSummaryService` contract for Phase 14.
  - Daily digest notifications with urgent immediate bypass (`grade_released`, `resubmission_requested`) respecting guardian flags.
  - Student & Guardian "This Week" home pages, Student Profile `Learning` tab, scoped sidebar badges, and 6 reports with real `.xlsx` Excel export.
- Hardening Pass: full-app GET route smoke test across all 8 roles, Phase 12A security test suite, real `.xlsx` OOXML exporter (`XlsxExporter`) + localized Attendance PDF export view, modularized `learning/index.tsx` tab components, and Playwright E2E smoke suite.

---

## Phase 11 — Attendance & Floor Supervision (2026-12-23)

- Registered core module `attendance` in `ModuleRegistry` and added bilingual EN/AR permissions.
- Implemented `app/Modules/Attendance/` (daily/period sessions, fast prefilled register with autosave, `attendance_daily_summaries`, excuses, 3-step early departure + encrypted `authorized_pickups`, floor supervision & register handovers, append-only corrections, day closing, automated absence follow-ups, 6 P1 reports with `.xlsx`/PDF export, Student Profile `Attendance` tab, and Guardian minimal attendance page).
- Added system-wide Global Search (`Ctrl/Cmd+K`) and scoped Sidebar Pending Badges (`SidebarBadgeService`).
- Added Laravel `notifications` table and `ParentSummonsNotification` for Phase 09 database notifications.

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
