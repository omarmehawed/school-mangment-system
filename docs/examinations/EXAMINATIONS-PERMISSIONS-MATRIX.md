# Examinations Permissions Matrix (Stages 13A & 13B — Catalog Version 14)

**Catalog Version:** `PermissionCatalog::CURRENT_VERSION = 14`  
**Module Key:** `examinations`  
**Sources of Truth:** `app/Modules/Auth/Support/PermissionCatalog.php` and `app/Modules/Auth/Support/RoleCatalog.php`

---

## 1. Stages 13A & 13B `examinations.*` Permission Catalog (18 Permissions)

| # | Permission Key | Module | English Display Name | Arabic Display Name | Primary Purpose |
|---:|---|---|---|---|---|
| 1 | `examinations.view` | `examinations` | View Examinations | عرض الامتحانات | Access examinations hub, schedule, and scoped exam details. |
| 2 | `examinations.create` | `examinations` | Create Examinations | إنشاء الامتحانات | Create new exams within authorized branch/scope. |
| 3 | `examinations.manage` | `examinations` | Manage Examinations | إدارة الامتحانات | Manage exam types, periods, settings, scheduling, and lifecycle transitions. |
| 4 | `examinations.bank.view` | `examinations` | View Exam Question Bank | عرض بنك أسئلة الامتحانات | Browse/search shared questions, units, lessons, difficulty, and tags. |
| 5 | `examinations.bank.manage` | `examinations` | Manage Exam Question Bank | إدارة بنك أسئلة الامتحانات | Create, edit, archive questions and manage `question_tags`. |
| 6 | `examinations.papers.manage` | `examinations` | Manage Exam Papers | إدارة أوراق الامتحانات | Build draft `exam_papers` & `exam_paper_versions` (manual & random draw). |
| 7 | `examinations.papers.approve` | `examinations` | Approve Exam Papers | اعتماد أوراق الامتحانات | Approve paper versions and freeze immutable `frozen_snapshot`. |
| 8 | `examinations.committees.manage` | `examinations` | Manage Exam Committees & Seating | إدارة لجان الامتحانات وتوزيع المقاعد | Manage `exam_committees`, `exam_committee_rooms`, seat allocations/reallocations, and invigilator assignments. |
| 9 | `examinations.invigilate` | `examinations` | Invigilate Examinations | المراقبة في الامتحانات | Access invigilator exam-day screen, record roll call/participation, and submit committee end report. |
| 10 | `examinations.grading.grade` | `examinations` | Grade Examinations | تصحيح الامتحانات | Run auto-grading, enter manual/offline scores, and import score sheets. |
| 11 | `examinations.grading.moderate` | `examinations` | Moderate Examination Grades | مراجعة واعتماد درجات الامتحانات | Review/moderate grades, cancel/adjust questions with recalculation, and approve grading. |
| 12 | `examinations.publish` | `examinations` | Publish Examinations & Results | نشر الامتحانات والنتائج | Publish preliminary exam scores and perform audited publication withdrawal. |
| 13 | `examinations.incidents.manage` | `examinations` | Manage Examination Incidents | إدارة مخالفات وحوادث الامتحانات | Report/resolve `exam_incidents` and perform explicit manual escalation to `behavioral_incidents`. |
| 14 | `examinations.reports.view` | `examinations` | View Examination Reports | عرض تقارير الامتحانات | View the 6 examination reports in the Examinations hub. |
| 15 | `examinations.reports.export` | `examinations` | Export Examination Reports | تصدير تقارير الامتحانات | Export examination reports to `.xlsx` and Chromium PDF (including seat lists & slips). |
| 16 | `examinations.online.take` | `examinations` | Take Online Examinations | أداء الامتحانات الإلكترونية | *(Stage 13B, v14)* Access pre-flight readiness, start/resume own online attempts, autosave answers, and submit online exams. |
| 17 | `examinations.online.monitor` | `examinations` | Monitor Online Examinations | مراقبة الامتحانات الإلكترونية | *(Stage 13B, v14)* Monitor live online exam attempts, view light activity logs (`exam_attempt_events`), grant time extensions, invalidate attempts, and authorize technical reopens. |
| 18 | `examinations.accommodations.manage` | `examinations` | Manage Exam Accommodations | إدارة التسهيلات الامتحانية | *(Stage 13B, v14)* Configure and audit student extra-time accommodations (`exam_accommodations`) with reference to special-needs flags. |

> **Note on Shared Questions:** `questions.view` and `questions.manage` (module `learning`) continue to govern Phase 12A Homework question access; `examinations.bank.view` and `examinations.bank.manage` govern the Stage 13A Examination Question Bank workspace.

---

## 2. Default Role Mapping Matrix (`RoleCatalog`)

| Permission | School Admin | Examination Officer | Principal | Vice Principal | Branch Manager | Academic Supervisor | Department Head | Teacher | Assistant Teacher | Floor Supervisor | Student Affairs Officer | Student |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|
| `examinations.view` | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | — | — |
| `examinations.create` | ✅ | ✅ | — | — | — | — | — | — | — | — | — | — |
| `examinations.manage` | ✅ | ✅ | — | — | — | — | — | — | — | — | — | — |
| `examinations.bank.view` | ✅ | ✅ | — | — | — | ✅ | ✅ | ✅ | — | — | — | — |
| `examinations.bank.manage` | ✅ | ✅ | — | — | — | ✅ | ✅ | ✅ | — | — | — | — |
| `examinations.papers.manage` | ✅ | ✅ | — | — | — | ✅ | ✅ | ✅ | — | — | — | — |
| `examinations.papers.approve` | ✅ | ✅ | ✅ | — | — | ✅ | ✅ | — | — | — | — | — |
| `examinations.committees.manage` | ✅ | ✅ | — | ✅ | ✅ | — | — | — | — | — | — | — |
| `examinations.invigilate` | ✅ | ✅ | — | — | — | — | — | ✅ | ✅ | ✅ | — | — |
| `examinations.grading.grade` | ✅ | ✅ | — | — | — | — | ✅ | ✅ | — | — | — | — |
| `examinations.grading.moderate` | ✅ | ✅ | ✅ | — | — | ✅ | ✅ | — | — | — | — | — |
| `examinations.publish` | ✅ | ✅ | ✅ | — | — | — | — | — | — | — | — | — |
| `examinations.incidents.manage` | ✅ | ✅ | — | ✅ | ✅ | — | — | ✅ | — | ✅ | — | — |
| `examinations.reports.view` | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | — | — | — | — | — |
| `examinations.reports.export` | ✅ | ✅ | ✅ | — | — | ✅ | — | — | — | — | — | — |
| `examinations.online.take` | — | — | — | — | — | — | — | — | — | — | — | ✅ |
| `examinations.online.monitor` | ✅ | — | ✅ | — | ✅ | — | — | ✅ | — | ✅ | — | — |
| `examinations.accommodations.manage` | ✅ | — | ✅ | — | ✅ | — | — | — | — | — | ✅ | — |

- **Other Administrative/Operations Roles** (Admission Officer, Finance Manager, Accountant, Cashier, HR Manager, HR Officer, Librarian, Transportation Officer, Clinic Staff, Activity Coordinator, Inventory Officer): no `examinations.*` permissions by default.
- **Student & Parent Roles:** Students receive `examinations.online.take` in Stage 13B (Catalog Version 14) strictly scoped to their own eligible online exams and attempts. Parents have no `examinations.*` permissions; students and guardians continue to receive database notifications (`ExamScheduledNotification`, `ExamSeatAssignedNotification`, `ExamScoresPublishedNotification`) subject to `student_guardians.can_receive_school_communications` and `can_view_academic`. Dedicated student/parent portals are delivered in Phase 15.

---

## 3. Authorization Scopes & IDOR Protection

Every route in `routes/examinations.php` runs behind `['web', 'auth', 'verified']` plus `permission:examinations.*` middleware, and backend policies/controllers enforce data-level scoping:

1. **School-Wide Roles** (`School Administrator`, `Principal`):
   - Can access examinations across all branches (filtered by active `BranchContext` selection when viewing a specific branch).
2. **Branch-Scoped Roles** (`Examination Officer`, `Vice Principal`, `Branch Manager`, `Academic Supervisor`, `Department Head`, `Floor Supervisor`):
   - Strictly restricted to `exams.branch_id`, `exam_periods.branch_id`, and `exam_committees.branch_id` matching the user's authorized branches (`BranchContext`). Cross-branch access returns HTTP `403`.
3. **Teacher Scope** (`Teacher`, `Assistant Teacher`):
   - Restricted to exams whose `subject_id` and `targetClasses` intersect the teacher's active Phase 07 `teaching_assignments` (for authoring papers and grading), plus any committees where the staff member is explicitly assigned as an invigilator.
4. **Invigilator Scope** (`examinations.invigilate`):
   - On the Invigilator Exam-Day screen (`/examinations/invigilator/exam-day`), staff see **only** exams and committees where they have an active row in `exam_invigilator_assignments` (`staff_profile_id` matches the authenticated user's `StaffProfile` and not replaced).
5. **Private Evidence & Print Downloads:**
   - `exam_incidents.evidence_path` files are stored on the private disk and served only through authorized controller endpoints verifying both permission and branch/exam scope.
   - Printable exam papers containing answer keys require grading/paper management permissions; student-safe prints never expose answer keys.
6. **Student Online Attempt Scope (`examinations.online.take` — Stage 13B):**
   - Students can access **only** exams targeting their enrolled class/participation within the active exam window, and **only** `exam_attempts` rows where `exam_attempts.student_id` matches the authenticated student's ID. Attempting to read, autosave, or submit another student's attempt returns HTTP `403`.
   - Correct answers, scoring keys, and question explanations are stripped server-side from all student-facing payloads before publication rules allow.
7. **Online Monitor & Accommodations Scope (`examinations.online.monitor`, `examinations.accommodations.manage` — Stage 13B):**
   - Live monitoring actions (time extensions, attempt invalidations, technical reopens) are branch-scoped (and teacher-scoped to assigned subjects/classes where applicable) and record `actor_id` and mandatory reason metadata in `exam_attempt_events` / `exam_attempts`.
   - Accommodation management is branch-scoped for branch roles (`Branch Manager`, `Student Affairs Officer`) and school-wide for `School Administrator` and `Principal`, recording `granted_by` and `reason` on `exam_accommodations`.
