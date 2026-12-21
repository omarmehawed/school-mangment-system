# PRODUCT VISION & SCOPE (PRD)

**Document Version:** 1.0  
**Date:** 2026-12-21  
**Status:** Approved Baseline (Governance Sprint)

---

## 1. Product Vision

Build a reusable, enterprise-grade **School Management System (SMS) & Learning Management System (LMS)** designed to be deployed independently for K–12 schools (private, national, language, international, or public).

Each school receives its own isolated, self-contained installation with configurable academic structures, branding, workflows, and optional operational modules—delivering a modern bilingual (**Arabic / English**, **RTL / LTR**) web experience for administrators, teachers, floor supervisors, staff, students, and parents.

---

## 2. Core Product & Architectural Rules

1. **Independent Single-School Installation:** Each school runs its own dedicated Laravel application, MySQL database, Redis instance, and file storage.
2. **NOT Multi-Tenant:** There is no shared SaaS database, no cross-school user accounts, and no developer-owned global Super Admin controlling multiple schools.
3. **Optional Multi-Branch Inside One School:** A single school installation supports either a simple single-branch mode (default `Main Branch`) or multi-branch operations with branch-scoped data and authorization.
4. **Native Ubuntu Runtime (No Docker):** The system targets native Ubuntu Linux (`PHP 8.5`, `Laravel 13`, `MySQL 8.4 LTS`, `Redis 8.x`, `React 19`, `TypeScript`, `Inertia.js 3`, `Tailwind CSS 4`, `shadcn/ui`). Docker, Sail, and container tooling are excluded.
5. **Bilingual & Bidirectional by Default:** Every user-facing interface and configurable domain entity supports **Arabic (`ar` / RTL)** and **English (`en` / LTR)** natively.
6. **Configurable, Never Hardcoded:** Educational stages, grade levels, subjects, curricula, grading scales, attendance policies, working days, and branding are configured per school—never hardcoded to a single country's curriculum.
7. **Historical Data Immutability:** Academic years, historical classes, offerings, curricula, and future student/grade records are archived rather than destructively deleted.
8. **Mandatory Domain Terminology:**
   - **Subject** (never *Course*)
   - **Homework** (never *Assignment*)
   - **Floor Supervisor** (*مشرف الدور*)
   - **Parent Summons** (*استدعاء ولي الأمر*)
   - **Student Class Card** (*بطاقة الفصل*)
   - **Academic Class / Section** (`school_classes`, student group) strictly separated from physical **Classroom** (`classrooms`, room/facility)

---

## 3. Product Scope — Core vs. Optional Modules

### A. Core Modules (Always Enabled)

| Module | Phase | Current Status | Purpose |
|---|---|---|---|
| **Core Platform** (`core`) | 02 | **Implemented** | Modular foundation, shared exceptions/enums, Horizon, `app:health-check`. |
| **Authentication & RBAC** (`auth`) | 03 | **Implemented** | Fortify username/email auth, account lifecycle, Spatie Permission (24 roles, 176 perms), branch context, auth logs. |
| **School Setup & Configuration** (`school_setup`) | 05 | **Implemented** | Single school profile, dynamic branding, branches, admin departments, localization, academic years/terms, calendar, schedule, grading & attendance policies, module registry, setup wizard. |
| **Academic Structure** (`academic`) | 06 | **Implemented** | Stages, grade levels, branch academic availability, academic departments, subject categories, subjects, subject offerings, curricula/versions/units/objectives, teaching plans, academic classes, physical classrooms. |
| **Staff & Teacher Management** (`staff`) | 07 | **PLANNED** | Teacher & staff profiles, branch/department/subject assignments, Floor Supervisor designation, contract metadata, leave requests. |
| **Student Information & Admissions** (`students`) | 08 | **PLANNED** | Admissions pipeline (application, documents, review, interview, waitlist, enrollment), Student Profiles, Guardians, Class Enrollments, **Student Class Card**. |
| **Student Affairs** (`student_affairs`) | 09 | **PLANNED** | Behavioral incidents, **Parent Summons**, parent meetings, student requests/excuses. |
| **Timetable & Classroom Scheduling** (`timetable`) | 10 | **PLANNED** | Weekly period schedules, teacher/room conflict detection, substitute allocation. |
| **Attendance & Floor Supervision** (`attendance`) | 11 | **PLANNED** | Daily/period student attendance, staff attendance, Floor Supervisor daily supervision & handovers. |
| **LMS** (`lms`) | 12 | **PLANNED** | Lessons, learning materials, **Homework** distribution & submission. |
| **Examinations** (`examinations`) | 13 | **PLANNED** | Exam schedules, exam rooms, exam papers/assessments, marks entry. |
| **Grades, Results & Promotion** (`grades_promotion`) | 14 | **PLANNED** | Term/year grade calculation, report cards, one-click academic year promotion & repeating-student handling. |
| **Student & Parent Portals** (`portals`) | 15 | **PLANNED** | Dedicated self-service views for students and guardians (schedule, attendance, homework, grades, summons, optional online admission). |
| **Communication & Notifications** (`communication`) | 16 | **PLANNED** | In-app notifications, announcements, email notifications, channel dispatchers. |
| **Reports & Analytics** (`reports`) | 19 | **PLANNED** | Cross-module operational, academic, attendance, and financial dashboards & exports. |
| **Integrations, Security & Deployment** (`platform_ops`) | 20 | **PLANNED** | Cloudflare R2 storage, Audit Log Explorer UI, backups, Ubuntu production hardening. |

### B. Optional Modules (Configurable per School — Disabled by Default)

Currently registered in `app/Modules/SchoolSetup/Support/ModuleRegistry.php` (plus approved `hr_payroll` planned for registration):

| Module Key | Target Phase | Registry Status | Dependencies | Scope |
|---|---|---|---|---|
| `finance` | Phase 17 | Registered (`available` flag, **PLANNED** impl) | `school_setup` | Tuition fees, invoicing, partial payments, receipts. |
| `installments` | Phase 17 | Registered (`available` flag, **PLANNED** impl) | `finance` | Tuition installment plans & due schedules. |
| `online_payments` | Phase 17 / 20 | Registered (`not_yet_implemented`) | `finance` | Electronic payment gateway adapters. |
| `hr_payroll` | Phase 17B | **PLANNED** (Approved Decision 3) | `school_setup`, `staff` *(opt: `attendance`, `finance`)* | Payroll runs, salaries, allowances/deductions, payslips, formal performance evaluations. |
| `library` | Phase 18 | Registered (`available` flag, **PLANNED** impl) | `school_setup` | Book catalog, borrowing, returns. |
| `transportation` | Phase 18 | Registered (`available` flag, **PLANNED** impl) | `school_setup` | Bus routes, drivers, student transport assignments. |
| `clinic` | Phase 18 | Registered (`available` flag, **PLANNED** impl) | `school_setup` | Student clinic visits & health logs. |
| `activities` | Phase 18 | Registered (`available` flag, **PLANNED** impl) | `school_setup` | Clubs, trips, extracurricular activities. |
| `inventory` | Phase 18 | Registered (`available` flag, **PLANNED** impl) | `school_setup` | School assets & supplies tracking. |
| `sms` | Phase 16 / 20 | Registered (`not_yet_implemented`) | `school_setup` | SMS notification gateway. |
| `whatsapp` | Phase 16 / 20 | Registered (`not_yet_implemented`) | `school_setup` | WhatsApp guardian notifications. |
| `video_conferencing` | Phase 12 / 20 | Registered (`not_yet_implemented`) | `school_setup` | Live online lessons & virtual parent meetings. |

---

## 4. Explicit Out-of-Scope Items

- Multi-tenant SaaS control plane, subscription billing for schools, or shared cross-school databases.
- University / higher-education paradigms (credit-hour registration, GPAs across faculties, "Courses" / "Assignments").
- Native iOS/Android mobile apps (web-first responsive SPA via Inertia + React; mobile APIs are out of current roadmap scope).
- Docker / Kubernetes / containerized deployment pipelines.
- Full general-ledger corporate ERP accounting (Finance module covers school fees, installments, and payment tracking—not full statutory double-entry corporate ERP).
