# ROADMAP ALIGNMENT & APPROVED ARCHITECTURAL DECISIONS

**Date:** 2026-12-21  
**Status:** Approved Baseline (Pre-Phase 07)  
**Project:** School Management System & LMS (Single-School Independent Installation, Native Ubuntu, No Docker)  
**Approved Terminology:** `Subject` (not Course), `Homework` (not Assignment), `Floor Supervisor` (مشرف الدور), `Parent Summons` (استدعاء ولي الأمر), `Student Class Card` (بطاقة الفصل)

---

## 1. Official 20-Phase Roadmap & Current Repository State

| Phase | Module / Scope | Implementation Status (2026-12-21) | Notes |
|---|---|---|---|
| **01.01** | Native Ubuntu Development Environment | **IMPLEMENTED AND VERIFIED** | PHP 8.5.4, MySQL 8.4.13 LTS, Redis 8.0.5, Mailpit 1.35.1, No Docker |
| **01.02** | Laravel 13 + React 19 Starter Kit | **IMPLEMENTED AND VERIFIED** | Laravel 13.48.0, React 19, TS, Inertia 3, Tailwind 4, shadcn/ui, Vite+ |
| **02** | Backend Architecture & Core Foundation | **IMPLEMENTED AND VERIFIED** | Modular Monolith, Horizon, `app:health-check`, Larastan L7, Pint |
| **03** | Authentication, Users, Roles & Permissions | **IMPLEMENTED AND VERIFIED** | Fortify, Spatie Permission 8.6, 24 roles, 176 perms; Audit Log Explorer UI tracked below |
| **04** | Frontend Foundation & Application Layout | **IMPLEMENTED AND VERIFIED** | Design tokens, EN/AR + RTL/LTR, App Shell, 5 role layouts, DataTable; Playwright tracked below |
| **05** | School Setup & Configuration | **IMPLEMENTED AND VERIFIED** | Profile, branding, branches, departments, years/terms, calendar, policies, module registry, wizard |
| **06** | Academic Structure (stages, grades, classes, subjects, curriculum) | **IMPLEMENTED AND VERIFIED** (`d2fb084`) | Core Academic Structure stays as committed; **Student Class Card deferred to Phase 08** (Decision 1) |
| **07** | Staff and Teacher Management | **PLANNED (NEXT PHASE)** | Profiles, assignments, Floor Supervisor designation, contract metadata, leave only (Decision 3) |
| **08** | Student Information, Admissions & Student Class Card | **PLANNED** | Admissions & Enrollment merged here + live Student Class Card (Decisions 1 & 2) |
| **09** | Student Affairs (incidents, Parent Summons, parent meetings, requests) | **PLANNED** | Depends on Phases 07 & 08 |
| **10** | Timetable and Classroom | **PLANNED** | Depends on Phases 05, 06 & 07 |
| **11** | Attendance and Floor Supervision | **PLANNED** | Depends on Phases 05, 07, 08 & 10 |
| **12** | LMS (lessons, materials, Homework) | **PLANNED** | Depends on Phases 06, 07 & 08 |
| **13** | Examinations | **PLANNED** | Depends on Phases 05, 06, 07 & 08 |
| **14** | Grades, Results and Promotion (one-click academic year transition, repeating students) | **PLANNED** | Depends on Phases 05, 06, 08, 12 & 13 |
| **15** | Student and Parent Portals | **PLANNED** | Playwright E2E/RTL suite scheduled **before Phase 15**; financial widgets gated behind `finance` module toggle, `student_guardians.can_view_financial`, and `portal_access_blocked` |
| **16** | Communication and Notifications | **PLANNED** | Email, in-app, optional SMS/WhatsApp adapters |
| **17** | Finance and Installments *(Optional Module — Decision 4)* | **PLANNED (ARCH APPROVED)** | Disabled by default; 100% DB-backed pricing, separated Pricing/Billing/Payments, internal ledger, Manual Cash + Bank Transfer + Fake Sandbox Gateway (`docs/finance/`) |
| **17B** | **HR & Payroll** *(Optional Module — Decision 3)* | **PLANNED (OPTIONAL)** | Disabled by default; payroll, salaries, payslips, performance evaluations |
| **18** | School Operations *(Optional Modules)* | **PLANNED** | Library, transport, clinic, activities/trips, uniforms/inventory — zero local pricing/payment tables; consumes Phase 17 D13 `FinanceChargeContract` |
| **19** | Reports and Analytics | **PLANNED** | Cross-module academic, attendance, operational, and financial reports |
| **20** | Integrations, Security and Deployment | **PLANNED** | R2 production storage, **live `PaymentGatewayInterface` adapters** (Fawry/Paymob/Stripe), Audit Log Explorer hardening, Ubuntu deployment |

---

## 2. Approved Architectural Decisions

### Decision 1 — Phase 06 Reconciliation & Student Class Card Deferral (**APPROVED**)
- **Decision:** Keep the committed **Phase 06 Academic Structure** (`d2fb084`, `app/Modules/Academic/`) intact as completed. Defer **Student Class Card (بطاقة الفصل)** to **Phase 08**.
- **Rationale:** A Student Class Card requires a concrete Student Profile, active Academic Year Enrollment, and Class/Section placement (`school_classes`), all of which are introduced in Phase 08. Deferring avoids placeholder data or throwaway tables.

### Decision 2 — Admissions & Enrollment Scope in Phase 08 (**APPROVED**)
- **Decision:** Admissions and Enrollment are **merged inside Phase 08 (Student Information and Admissions)**.
- **In-Scope for Phase 08:**
  1. **Admission Cycles / Intake Windows:** Configurable per Academic Year, Branch, and Grade Level.
  2. **Application Intake:** Staff-assisted bilingual admission applications with unique tracking codes.
  3. **Document Collection & Verification:** Required admission documents stored on the private disk (`storage/private/students/`) with verified/rejected workflow.
  4. **Application Review Workflow:** State machine (`draft` → `submitted` → `under_review` → `interview_scheduled` → `accepted` / `waitlisted` / `rejected` / `enrolled` / `withdrawn`).
  5. **Interview / Placement Assessment:** Scheduling, interviewer assignment (Phase 07 staff), notes, and recommendation.
  6. **Accept / Reject & Waiting List:** Capacity-aware decisions against Phase 06 `school_classes` capacity and waitlist promotion.
  7. **One-Click Enrollment Conversion:** Converts an accepted applicant into an official Student Profile, links Guardian(s), enrolls into an Academic Year & Class/Section, optionally provisions User Accounts, and generates the **Student Class Card**.
- **Explicitly Deferred Out of Phase 08:**
  - Public unauthenticated online admission portal → **Phase 15** (Portals)
  - Admission/registration fee billing & payment → **Phase 17** (Optional Finance)
  - Automated entrance exam engine → **Phase 13** (Examinations)
  - Automated SMS/WhatsApp admission status notifications → **Phase 16** (Communication)

### Decision 3 — Full HR & Payroll as Separate Optional Module (**APPROVED**)
- **Decision:** Full HR (**payroll, salaries, allowances/deductions, payslips, and formal performance evaluations**) is separated into an **OPTIONAL module (`hr_payroll` — "HR & Payroll")**, registered in `ModuleRegistry` (`disabled` by default), placed **after Phase 07** (targeted as **Phase 17B**, alongside optional Finance and after Staff Attendance in Phase 11).
- **Phase 07 Scope (Core — Staff & Teacher Management):**
  - Staff & Teacher Profiles (linked to Phase 03 Users)
  - Branch, Administrative Department, and Academic Department assignments
  - Subject & Grade teaching eligibility / assignments
  - Floor Supervisor designation
  - Contract metadata (employment type, start/end dates — no salary/payroll engine)
  - Leave requests and approvals
- **Optional Module Registration Note (PLANNED for Phase 07/17B code):** Register `hr_payroll` in `app/Modules/SchoolSetup/Support/ModuleRegistry.php` with `type: 'optional'`, `default_enabled: false`, `dependencies: ['school_setup', 'staff']` (and optional integration with `attendance` and `finance`).

### Decision 4 — Financial Architecture Baseline for Phase 17 (**APPROVED — Docs-Only Milestone, 2026-12-25**)
- **Decision:** Approved the complete **Phase 17 Financial Architecture Decisions (D1–D17)** prior to implementing Phases 14, 15, 17, 18, and 20 so all cross-phase boundaries remain clean and zero code or migration rework is introduced later.
- **Authoritative Specification Suite (`docs/finance/`):**
  - [FINANCE-AUDIT.md](../finance/FINANCE-AUDIT.md) — Audit of existing hook points (`ModuleRegistry`, `StudentGuardian`, `StudentRequestType`, `SchoolLocalizationSetting`, `ChromiumPdfService`, `XlsxExporter`).
  - [FINANCIAL-ARCHITECTURE-DECISIONS.md](../finance/FINANCIAL-ARCHITECTURE-DECISIONS.md) — Decisions **D1–D17** (DB-backed pricing, Pricing/Billing/Payments separation, versioned price lists, frozen snapshots, installments, discounts/waivers, internal 9-status payment ledger, signed webhook/reconciliation invariants, `PaymentGatewayInterface`, append-only refunds/adjustments, branded PDFs, D13 `FinanceChargeContract`, D14 optional-module behavior, `DECIMAL(12,2)` single currency, operational reporting boundary, and RBAC/segregation of duties).
  - [FINANCE-ERD-PROPOSAL.md](../finance/FINANCE-ERD-PROPOSAL.md) — Planned Phase 17 ERD (not yet migrated).
  - [PAYMENT-FLOW-SPEC.md](../finance/PAYMENT-FLOW-SPEC.md) — 6 end-to-end payment/webhook/refund sequence specifications.
  - [INTEGRATION-CONTRACT.md](../finance/INTEGRATION-CONTRACT.md) — D13 `FinanceChargeContract` + domain events + 6 worked module examples.
  - [PHASE-17-BREAKDOWN.md](../finance/PHASE-17-BREAKDOWN.md) — 20-subphase roadmap (`17.01`–`17.20`), 10-scenario Fake Sandbox Gateway test suite, and cross-phase impacts.
  - [OPEN-QUESTIONS.md](../finance/OPEN-QUESTIONS.md) — School-owner policy checklist (`OQ-01`–`OQ-09`).
- **Cross-Phase Guardrails Locked:**
  - **Phase 15 (Portals):** Financial widgets strictly behind `finance` module toggle, enforcing `student_guardians.can_view_financial` and `portal_access_blocked`.
  - **Phase 17 (Finance):** Ships **Manual Cash**, **Bank Transfer**, and **Fake Sandbox Gateway** adapters only; zero live third-party gateway integrations.
  - **Phase 18 (Operations):** Zero local pricing or payment tables; consumes D13 `FinanceChargeContract` + domain events.
  - **Phase 20 (Integrations):** Implements live `PaymentGatewayInterface` adapters (Fawry, Paymob, Stripe, etc.) with zero changes to Phase 17 pricing, billing, or ledger core.

---

## 3. Tracked Technical Backlog Items

### 0. Phase 11 & Phase 12 Deferred Items (Recorded 2026-12-23)
- **Teacher / Staff Attendance**: Explicitly deferred out of Phase 11; only `TeacherAbsenceQueryContract` extension point (`ApprovedLeaveTeacherAbsenceQuery`) exists.
- **Student Movement Tracking**: Explicitly deferred out of Phase 11.
- **Gate View "Leaving Today" (Addendum v2 §1.5 P2)**: Deferred; approved early departures for today are directly actionable inside the unified Needs Action inbox.
- **Student 360 Visual Tab Polish (Addendum v2 §3 P2)**: Deferred until Stage 12A adds the Learning tab alongside the Attendance tab.
- **Extra 6 Attendance Reports (Grade Level, Branch, Supervision Sessions, etc. — Addendum v2 §1.7 P2)**: Deferred; 6 core P1 reports (Daily, Monthly, Student History, Late & Repeated Absence, Excuses & Early Departures, Corrections Audit) are shipped with 15-row pagination and CSV/PDF export.
- **Question Bank Management UI (tags, difficulty, matching, fill-in-the-blank)**: Deferred to **Phase 13** (Examinations); shared `questions` & `question_options` model is created in Stage 12A.
- **QR Gate Scanning**: Deferred to future operations enhancement.

### 1. Audit Log Explorer UI (Currently Missing)
- **Current State:** `authentication_logs` table, `AuthenticationLog` model, and `AuthenticationLogService` actively record login, logout, failed login, password change, user lifecycle, and role/permission events. However, there is no dedicated global Audit Log Explorer page for administrators.
- **Scheduled Phase:** **Phase 20** (Integrations, Security and Deployment) — or earlier as a small security increment in **Phase 09/16** if operational teams request self-service log search sooner.

### 2. Playwright E2E & Automated RTL/LTR Verification Suite
- **Current State:** TypeScript (`tsc --noEmit`), Vite (`vp build`), and Pest backend/Inertia tests (84 passing) are automated, but no headless browser E2E suite verifies rendered RTL/LTR layouts or interactive React flows.
- **Scheduled Phase:** **Before Phase 15** (specifically as a pre-Phase 15 hardening gate right after Phase 14, before launching external-facing Student & Parent Portals).

### 3. Investigation of the 2 Skipped Pest Tests
- **Command Verified:** `php artisan test --filter=RegistrationTest` → `2 tests, 2 skipped`.
- **Test File:** `tests/Feature/Auth/RegistrationTest.php`
  - `test_registration_screen_can_be_rendered`
  - `test_new_users_can_register`
- **Root Cause:** `RegistrationTest::setUp()` executes `$this->skipUnlessFortifyHas(Features::registration());`. In Phase 03, public self-registration (`Features::registration()`) was **intentionally disabled by default** in `config/fortify.php` because school accounts must be created by authorized administrators or approved enrollment workflows (`tests/Feature/Auth/SchoolAuthenticationTest.php` explicitly verifies that public self-registration is disabled).
- **Assessment:** **Expected and healthy.** No fix required; the official Starter Kit test file is preserved cleanly and automatically re-activates only if an installation explicitly enables Fortify self-registration.
