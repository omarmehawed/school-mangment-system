# MODULE TREE & DEPENDENCY MAP

**Date:** 2026-12-21  
**Architecture:** Modular Monolith (`app/Modules/<ModuleName>/`)  
**Rule:** Strict Directed Acyclic Graph (DAG) — no circular dependencies between modules.

---

## 1. Current Repository Module State (`app/Modules/`)

| Directory | Module Key | Phase | Status | Key Exports / Contracts |
|---|---|---|---|---|
| `app/Modules/Core/` | `core` | 02 | **IMPLEMENTED** | `HealthChecker`, `SystemHealthService`, `VerifyQueueConnectivityJob` |
| `app/Modules/Auth/` | `auth` | 03 | **IMPLEMENTED** | `User`, `Role`, `Permission`, `AuthenticationLog`, `BranchContext`, `PermissionCatalog`, `RoleCatalog` |
| `app/Modules/SchoolSetup/` | `school_setup` | 05 | **IMPLEMENTED** | `SchoolProfile`, `SchoolBranding`, `Branch`, `SchoolDepartment`, `AcademicYear`, `AcademicTerm`, `GradingPolicy`, `AttendancePolicy`, `ModuleRegistry` |
| `app/Modules/Academic/` | `academic` | 06 | **IMPLEMENTED** | `EducationalStage`, `GradeLevel`, `BranchGradeLevel`, `AcademicDepartment`, `Subject`, `SubjectOffering`, `Curriculum*`, `TeachingPlan*`, `SchoolClass`, `Classroom`, `AcademicIntegrityService` |
| `app/Modules/Staff/` | `staff` | 07 | **IMPLEMENTED** | `StaffProfile`, `TeacherProfile`, `TeachingAssignment`, `ClassTeacherAssignment`, `FloorSupervisorAssignment`, `StaffContract`, `StaffDocument`, `LeaveType`, `LeaveBalance`, `LeaveRequest`, `LeaveService`, `StaffLifecycleService`, `TeachingAssignmentService` |
| `app/Modules/Examinations/` | `examinations` | 13A | **IMPLEMENTED** | `Exam`, `ExamType`, `ExamPeriod`, `ExaminationSetting`, `ExamPaper`, `ExamPaperVersion`, `QuestionTag`, `ExamCommittee`, `ExamCommitteeRoom`, `ExamSeatAllocation`, `ExamSeatAllocationEvent`, `ExamInvigilatorAssignment`, `ExamParticipation`, `ExamScore`, `ExamQuestionScore`, `ExamGradingLog`, `ExamIncident`, `ExamLifecycleMachine`, `GradingLifecycleMachine`, `AttemptLifecycleMachine`, `ExaminationScoreSummaryService` |
| `app/Modules/Results/` | `results` | 14 | **IMPLEMENTED** | `StudentAssessmentScore`, `SubjectResult`, `TermResult`, `AnnualResult`, `ResultModerationLog`, `PromotionRun`, `PromotionRunItem`, `ReportCardTemplate`, `IssuedAcademicDocument`, `GradeAppeal`, `ResultCalculationEngine` |
| `app/Modules/Portals/` | `portals` | 15 | **IMPLEMENTED** | Pure presentation & request layer over Attendance, Learning, Examinations, Results, and Student Affairs; Student Portal (per-stage gated + mobile bottom tab bar), Parent Portal (child switcher + All Children overview + per-link `portal_access_blocked`), unified My Requests, Light PWA (`manifest.webmanifest` + static-only `sw.js`), `portal_document_download_logs`, Phase 17 Finance readiness hook |

*(Shared primitives live in `app/Shared/`: `Enums/Locale`, `Exceptions/*`, `Support/StoragePaths`.)*

---

## 2. Full 20-Phase Module Tree (Implemented & Planned)

```text
app/Modules/
├── Core/                [Phase 02 — IMPLEMENTED]   Platform health, queues, core providers
├── Auth/                [Phase 03 — IMPLEMENTED]   Users, Fortify auth, Spatie RBAC, branch context, auth logs
├── SchoolSetup/         [Phase 05 — IMPLEMENTED]   Profile, branding, branches, years/terms, policies, module registry
├── Academic/            [Phase 06 — IMPLEMENTED]   Stages, grades, subjects, offerings, curricula, classes, classrooms
│
├── Staff/               [Phase 07 — PLANNED]       Teacher/staff profiles, assignments, Floor Supervisors, contracts, leave
├── Students/            [Phase 08 — PLANNED]       Admissions pipeline, Student Profiles, Guardians, Enrollments, Student Class Cards
├── StudentAffairs/      [Phase 09 — PLANNED]       Incidents, Parent Summons, parent meetings, student requests
├── Timetable/           [Phase 10 — PLANNED]       Period slots, class/teacher schedules, room conflict checks
├── Attendance/          [Phase 11 — PLANNED]       Student/staff attendance, Floor Supervision daily reports
├── Lms/                 [Phase 12 — PLANNED]       Lessons, learning materials, Homework
├── Examinations/        [Phase 13A — IMPLEMENTED]  Exam types/periods, shared question bank, immutable papers, committees/seating, invigilators, grading/moderation, incidents, Phase 14 contract
├── Results/             [Phase 14 — IMPLEMENTED]   Score aggregation, pure calculation engine, immutable versioned snapshots, readiness & moderation, idempotent Promotion Wizard, report cards & QR verification, grade appeals
├── Portals/             [Phase 15 — IMPLEMENTED]   Student & Parent Portals (pure presentation + request layer, stage-gated Student Portal, Parent child switcher & access blocking, unified My Requests, Light PWA, audited document downloads)
├── Communication/       [Phase 16 — PLANNED]       In-app notifications, announcements, email/SMS/WhatsApp dispatch
├── Finance/             [Phase 17 — PLANNED OPT]   Pricing catalog, versioned price lists, charges/invoices/installments, internal payment ledger, D13 FinanceChargeContract, 3 Phase 17 adapters (Cash/Bank/Fake Sandbox), refunds, cash drawer, branded PDFs
├── HrPayroll/           [Phase 17B — PLANNED OPT]  Payroll runs, salaries, payslips, performance evaluations
├── Operations/          [Phase 18 — PLANNED OPT]   Library, transportation, clinic, activities/trips, uniforms/inventory (consumes Finance D13 contract; zero local pricing/payment tables)
├── Reports/             [Phase 19 — PLANNED]       Cross-module analytics, KPIs, printable/CSV exports
└── Integrations/        [Phase 20 — PLANNED]       Cloudflare R2, live PaymentGatewayInterface adapters (Fawry/Paymob/Stripe), Audit Log Explorer, deployment ops
```

---

## 3. Module Dependency Map (Mermaid DAG)

```mermaid
flowchart TD
    Core["Core (Ph 02 — Implemented)"]
    Auth["Auth & RBAC (Ph 03 — Implemented)"]
    Setup["SchoolSetup (Ph 05 — Implemented)"]
    Academic["Academic Structure (Ph 06 — Implemented)"]

    Staff["Staff & Teachers (Ph 07 — Planned)"]
    Students["Students & Admissions (Ph 08 — Planned)"]
    Affairs["Student Affairs (Ph 09 — Planned)"]
    Timetable["Timetable (Ph 10 — Planned)"]
    Attendance["Attendance & Floor Sup. (Ph 11 — Planned)"]
    LMS["LMS & Homework (Ph 12 — Planned)"]
    Exams["Examinations (Ph 13A — Implemented)"]
    Grades["Results & Promotion (Ph 14 — Implemented)"]
    Portals["Student & Parent Portals (Ph 15 — Implemented)"]
    Comm["Communication (Ph 16 — Planned)"]
    Finance["Finance & Installments (Ph 17 — Optional)"]
    HR["HR & Payroll (Ph 17B — Optional)"]
    Ops["School Operations (Ph 18 — Optional)"]
    Reports["Reports & Analytics (Ph 19 — Planned)"]
    Integ["Integrations & Security (Ph 20 — Planned)"]

    Auth --> Core
    Setup --> Auth
    Academic --> Setup

    Staff --> Setup
    Staff --> Academic

    Students --> Setup
    Students --> Academic
    Students --> Staff

    Affairs --> Students
    Affairs --> Staff

    Timetable --> Setup
    Timetable --> Academic
    Timetable --> Staff

    Attendance --> Students
    Attendance --> Staff
    Attendance --> Timetable

    LMS --> Academic
    LMS --> Staff
    LMS --> Students

    Exams --> Academic
    Exams --> Staff
    Exams --> Students
    Exams --> LMS
    Exams --> Setup

    Grades --> Students
    Grades --> LMS
    Grades --> Exams
    Grades --> Attendance
    Grades --> Setup

    Portals --> Students
    Portals --> Affairs
    Portals --> Timetable
    Portals --> Attendance
    Portals --> LMS
    Portals --> Grades
    Portals -.-> Finance

    Comm --> Auth
    Comm --> Students
    Comm --> Staff

    Finance --> Setup
    Finance --> Academic
    Finance --> Students

    HR --> Staff
    HR -.-> Attendance
    HR -.-> Finance

    Ops --> Setup
    Ops --> Students
    Ops --> Staff
    Ops -.-> Finance

    Reports --> Academic
    Reports --> Students
    Reports --> Attendance
    Reports --> Grades
    Reports -.-> Finance

    Integ --> Core
    Integ --> Auth
    Integ --> Comm
    Integ -.-> Finance
```

*(Solid arrows = hard module dependencies; dashed arrows = optional integrations when the target optional module is enabled.)*

---

## 4. Dependency Rules

1. **Lower layers never import upper layers:** `Core`, `Auth`, `SchoolSetup`, and `Academic` must never import models or services from Phases 07–20.
2. **Optional modules must be safely removable/disableable:** Core modules (`Students`, `Attendance`, `Grades`, `Portals`) must never hard-depend on `Finance`, `HrPayroll`, or `Operations`; cross-module hooks use Laravel Events or nullable service contracts.
3. **Registry alignment note (Updated Phase 11, 12A, 13A, 14 & 15):** `ModuleRegistry.php` now registers `core`, `auth`, `school_setup`, `academic`, `staff`, `students`, `admissions`, `student_affairs`, `timetable`, `attendance` (depends on `students`, `staff`, `school_setup`, `timetable`), `learning` (depends on `academic`, `staff`, `students`), `examinations` (depends on `learning`, `students`, `staff`, `school_setup`), `results` (depends on `examinations`, `learning`, `attendance`, `students`, `school_setup`), and `portals` (depends on `students`, `student_affairs`, `attendance`, `learning`, `examinations`, `results`, `school_setup`) as core modules, plus `hr_payroll` and optional modules.
4. **Cross-module read-only boundaries:**
   - `Attendance` exposes `TeacherAbsenceQueryContract` (implemented via Phase 07 approved leave; no teacher attendance tables).
   - `Learning` reads teachers exclusively from Phase 07 `teaching_assignments` (no parallel teacher-assignment table) and exposes `HomeworkScoreSummaryService` as a read-only contract for Phase 14.
   - `Examinations` reuses Phase 06 `classrooms`, Phase 07 `StaffProfile::scopeOnApprovedLeaveOnDate()`, Phase 08 `student_enrollments`, Phase 09 `behavioral_incidents` (explicit manual escalation only), Phase 11 `attendance_excuses`, and Phase 12A `questions`/`question_options`, and exposes `ExaminationScoreSummaryService` as a read-only contract for Phase 14.
   - `Results` reuses Phase 05 `grading_policies`/`grading_scales`/`grading_components` (additively versioned with copy-on-write locking), Phase 08 `student_enrollments` (promotion inserts new target-year enrollments without mutating history), Phase 12A `HomeworkScoreSummaryService`, Phase 13A `ExaminationScoreSummaryService`, and `ChromiumPdfService` + `batch_pdf_jobs`. Approved `grade_appeals` write corrections to Phase 13 `exam_grading_logs`, mark affected results dirty, and recalculate a new immutable snapshot version (fee-free, ready for Phase 17 D13 `FinanceChargeContract`).
   - `Portals` (Stage 15) is a pure presentation and request-routing layer over `Students`, `StudentAffairs` (`student_requests` + `student_request_replies`), `Attendance` (summaries, excuses, early departures), `Learning` (lessons, resources, homework), `Examinations` (schedules, seating, online attempts), and `Results` (published results, issued report cards, grade appeals) — with zero duplicate domain engines and no Teacher Portal. Enforces `educational_stages.student_portal_enabled`, `student_guardians.portal_access_blocked`, strict IDOR/rate-limiting, static-only Light PWA (`sw.js`), and audited `portal_document_download_logs`.
   - `Finance` *(PLANNED — Phase 17 Optional, docs baseline 2026-12-25)*: exposes `FinanceChargeContract` (Decision D13) + domain events (`ChargeCreated`, `PaymentSucceeded`, `ChargeCancelled`, `ChargeRefunded`). When `finance` is disabled, a `NullFinanceChargeService` pass-through keeps all consuming modules (`Admissions`, `StudentAffairs`, `Results`, `Operations`) working charge-free (D14). Phase 15 `Portals` renders financial widgets only behind the `finance` toggle while honoring `student_guardians.can_view_financial` and `portal_access_blocked`. Phase 18 `Operations` must never create local pricing or payment tables. Phase 20 `Integrations` plugs in live payment providers strictly via `PaymentGatewayInterface` adapters (D10) without altering Finance core. See `docs/finance/FINANCIAL-ARCHITECTURE-DECISIONS.md` and `docs/finance/PHASE-17-BREAKDOWN.md`.
