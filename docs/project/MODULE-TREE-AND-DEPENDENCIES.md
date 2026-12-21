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
├── Examinations/        [Phase 13 — PLANNED]       Exam schedules, papers, seating, raw mark entry
├── GradesPromotion/     [Phase 14 — PLANNED]       Result aggregation, report cards, year-end promotion & repeaters
├── Portals/             [Phase 15 — PLANNED]       Student Portal & Parent Portal views/controllers
├── Communication/       [Phase 16 — PLANNED]       In-app notifications, announcements, email/SMS/WhatsApp dispatch
├── Finance/             [Phase 17 — PLANNED OPT]   Fee structures, invoices, partial payments, installments
├── HrPayroll/           [Phase 17B — PLANNED OPT]  Payroll runs, salaries, payslips, performance evaluations
├── Operations/          [Phase 18 — PLANNED OPT]   Library, transportation, clinic, activities, inventory
├── Reports/             [Phase 19 — PLANNED]       Cross-module analytics, KPIs, printable/CSV exports
└── Integrations/        [Phase 20 — PLANNED]       Cloudflare R2, external gateways, Audit Log Explorer, deployment ops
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
    Exams["Examinations (Ph 13 — Planned)"]
    Grades["Grades & Promotion (Ph 14 — Planned)"]
    Portals["Student & Parent Portals (Ph 15 — Planned)"]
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

    Grades --> Students
    Grades --> LMS
    Grades --> Exams
    Grades --> Setup

    Portals --> Students
    Portals --> Affairs
    Portals --> Timetable
    Portals --> Attendance
    Portals --> LMS
    Portals --> Grades

    Comm --> Auth
    Comm --> Students
    Comm --> Staff

    Finance --> Setup
    Finance --> Students

    HR --> Staff
    HR -.-> Attendance
    HR -.-> Finance

    Ops --> Setup
    Ops --> Students
    Ops --> Staff

    Reports --> Academic
    Reports --> Students
    Reports --> Attendance
    Reports --> Grades
    Reports -.-> Finance

    Integ --> Core
    Integ --> Auth
    Integ --> Comm
```

*(Solid arrows = hard module dependencies; dashed arrows = optional integrations when the target optional module is enabled.)*

---

## 4. Dependency Rules

1. **Lower layers never import upper layers:** `Core`, `Auth`, `SchoolSetup`, and `Academic` must never import models or services from Phases 07–20.
2. **Optional modules must be safely removable/disableable:** Core modules (`Students`, `Attendance`, `Grades`, `Portals`) must never hard-depend on `Finance`, `HrPayroll`, or `Operations`; cross-module hooks use Laravel Events or nullable service contracts.
3. **Registry alignment note:** `ModuleRegistry.php` currently lists `core`, `auth`, `school_setup`, and 11 optional modules. Registering `academic` (core) and `hr_payroll` (optional, disabled by default) is tracked for the next code phase.
