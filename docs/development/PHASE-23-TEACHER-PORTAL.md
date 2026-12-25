# Phase 23 — Teacher Portal

**Module:** `app/Modules/TeacherPortal/` (`teacher_portal` registered in `ModuleRegistry`)  
**Service Provider:** `App\Modules\TeacherPortal\TeacherPortalServiceProvider` (loads `routes/teacher_portal.php`)  
**Environment:** Native Ubuntu (PHP 8.5, Laravel 13, MySQL 8.4 LTS, Redis 8 — **NO DOCKER**)

---

## 1. Architecture Overview

Phase 23 delivers a **first-class Teacher Portal shell** (`/teacher/*`) designed as a focused, daily-operations workspace for teaching staff. Rather than rebuilding parallel engines, the Teacher Portal acts as a **strictly scoped presentation, workflow, and teacher-workspace layer** that reuses existing core modules as single sources of truth:

- **Zero Duplicated Engines:** Timetable, Attendance, LMS/Homework, Question Bank, Examinations, Gradebook/Results, and Student Affairs remain authoritative in their respective modules.
- **Single-School Independent Installation:** Supports optional multi-branch assignments within one school (never multi-tenant).
- **Additive Schema Only:** Adds only the 6 genuinely missing teacher-workspace tables (`teacher_notes`, `student_referrals`, `teacher_requests`, `teacher_request_attachments`, `teacher_request_reviews`, `teacher_portal_preferences`). No existing module tables are duplicated, dropped, or destructively altered.
- **Bilingual & RTL-First UI:** Inertia/React pages under `resources/js/pages/teacher/` using a dedicated `TeacherPortalLayout` with full Arabic (RTL) and English (LTR) support.
- **Strict Scope & Privacy Isolation:** Every query and action is enforced server-side against the authenticated teacher's resolved `StaffProfile` and active `teaching_assignments` (branch, class, subject, and academic year).

### Reused Modules Matrix

| Existing Module | Directory | Teacher Portal Usage |
|---|---|---|
| **Auth & RBAC** | `app/Modules/Auth` | Session authentication, `teacher` role & granular `teacher_portal.*` permissions, account security & password management |
| **School Setup** | `app/Modules/SchoolSetup` | Branch metadata, active academic year/term context, school branding & working days |
| **Academic Structure** | `app/Modules/Academic` | Grades, classes (`school_classes`), subjects, and subject offerings |
| **Staff & Teachers** | `app/Modules/Staff` | `staff_profiles`, specializations, workload rules, availability, and `teaching_assignments` |
| **Students** | `app/Modules/Students` | Scoped class rosters (academic identity only; zero finance/medical/confidential fields) |
| **Student Affairs** | `app/Modules/StudentAffairs` | Referral handoff target, approved behavioral/support visibility boundaries |
| **Timetable** | `app/Modules/Timetable` | Published teacher schedule, daily/weekly periods, room assignments, and temporary exceptions |
| **Attendance** | `app/Modules/Attendance` | Period/daily attendance taking and attendance history for assigned classes only |
| **LMS & Learning** | `app/Modules/Lms`, `app/Modules/Learning` | Lesson materials, homework/assignments creation, submissions review, and feedback |
| **Examinations** | `app/Modules/Examinations` | Question bank authoring, exam creation/scheduling, and exam grading for assigned subjects |
| **Gradebook & Results** | `app/Modules/Results` | Mark entry, gradebook calculations, and class/subject performance summaries |

---

## 2. Gap Analysis & Reuse Table

### 2.1 Reused Capabilities (No New Tables)

| Capability | Authoritative Source | Teacher Portal Layer |
|---|---|---|
| Teacher identity & profile | `Staff` (`staff_profiles`, `users`) | Read-only employment summary + editable portal preferences |
| Teaching scope (branches, classes, subjects) | `Staff` + `Timetable` (`teaching_assignments`) | Central `TeacherScopeService` resolving active assignments |
| Daily & weekly teaching schedule | `Timetable` (`TimetableQueryService`) | Teacher schedule views + today's agenda on Dashboard |
| Class & period attendance | `Attendance` | Scoped attendance marking & summary views |
| Lessons, resources & homework | `Lms` / `Learning` | Scoped course/homework management & submission grading |
| Question bank & exams | `Examinations` | Scoped question authoring, exam management & grading |
| Gradebook & mark entry | `Results` | Scoped mark entry sheets & subject analytics |
| Class student roster | `Students` (active enrollments) | Sanitized academic-only student cards (no sensitive PII/finance/medical) |

### 2.2 Additive Tables (6 New Tables in `database/migrations/2026_12_25_150001_*` .. `150002_*`)

| # | Table | Purpose | Key Columns & Constraints |
|---|---|---|---|
| 1 | `teacher_notes` | Private or selectively shared academic/behavioral/support notes recorded by a teacher about an assigned student | `staff_profile_id` FK, `student_id` FK, `subject_id` nullable FK, `school_class_id` nullable FK, `category` (`academic\|behavioral\|support\|commendation`), `content` text, `visibility` (`teacher_only\|academic_staff\|student_affairs`), `note_date` date, timestamps |
| 2 | `student_referrals` | Formal teacher-initiated referrals of a student to academic supervisors, department heads, student affairs, or counselors | `referral_number` unique, `staff_profile_id` FK, `student_id` FK, `subject_id` nullable FK, `school_class_id` nullable FK, `target_department` (`academic_supervisor\|department_head\|student_affairs\|counselor`), `reason` text, `priority` (`low\|normal\|high\|urgent`), `status` (`submitted\|under_review\|in_progress\|resolved\|closed`), `assigned_to_user_id` nullable FK, `decision_note` text nullable, `resolved_at` timestamp nullable, timestamps |
| 3 | `teacher_requests` | Teacher operational & HR/school-service requests (leave, substitution, room prep, printing, maintenance, tech support, etc.) | `request_number` unique, `staff_profile_id` FK, `branch_id` nullable FK, `category` (`leave\|early_departure\|schedule_change\|substitution\|absence_notice\|room_prep\|materials\|maintenance\|printing\|meeting\|tech_support`), `title` string, `description` text, `priority` (`low\|normal\|high\|urgent`), `status` (`submitted\|under_review\|approved\|rejected\|completed\|cancelled`), `assigned_to_user_id` nullable FK, `requested_date` date, `decision_note` text nullable, `decided_at` timestamp nullable, timestamps |
| 4 | `teacher_request_attachments` | Private-disk supporting files attached to a `teacher_requests` record | `teacher_request_id` FK, `file_path` string (private disk), `original_name` string, `mime_type` string, `file_size` unsignedBigInteger, `uploaded_by` FK (`users`), timestamps |
| 5 | `teacher_request_reviews` | Append-only audit trail of review actions on teacher requests (`UPDATED_AT = null`) | `teacher_request_id` FK, `reviewer_user_id` FK, `action` string, `comment` text nullable, `created_at` timestamp |
| 6 | `teacher_portal_preferences` | Per-user Teacher Portal UI & notification preferences | `user_id` unique FK (`users`), `default_branch_id` nullable FK, `calendar_view` string default `'week'`, `notification_digest` bool default `true`, timestamps |

### 2.3 Domain Enums & Models (`app/Modules/TeacherPortal/`)

- **Enums:** `TeacherNoteCategory`, `TeacherNoteVisibility`, `StudentReferralTarget`, `StudentReferralStatus`, `TeacherRequestCategory`, `TeacherRequestStatus`, `RequestPriority`.
- **Models:** `TeacherNote`, `StudentReferral`, `TeacherRequest`, `TeacherRequestAttachment`, `TeacherRequestReview` (append-only, `const UPDATED_AT = null`), `TeacherPortalPreference`.

---

## 3. Teacher Identity & Multi-Branch / Multi-Subject / Multi-Class Scope Rules

### 3.1 Identity Resolution
1. Every `/teacher/*` route requires `auth`, active user status, and a valid Teacher Portal permission/role gate.
2. The authenticated `User` is resolved to their active `StaffProfile` (`staff_profiles.user_id = auth()->id()`). Users without an active teacher `StaffProfile` receive `403 Forbidden`.
3. Multi-branch teachers may switch their active working branch filter (persisted in `teacher_portal_preferences.default_branch_id`), but the selected branch **must** belong to the teacher's active `teaching_assignments` or assigned branches.

### 3.2 Strict IDOR Prevention (Zero Trust on Request IDs)
- All route parameters (`student`, `schoolClass`, `subject`, `exam`, `homework`, `teacherNote`, `studentReferral`, `teacherRequest`, `attachment`) are validated server-side against the teacher's active scope:
  - **Classes & Subjects:** Teacher may only read/write attendance, lessons, homework, question bank items, exams, and grades for `(school_class_id, subject_id)` pairs present in their active `teaching_assignments` for the active academic year.
  - **Students:** Teacher may only view or create notes/referrals for students actively enrolled in one of the teacher's assigned classes.
  - **Notes, Referrals & Requests:** A teacher may only view, update, cancel, or download attachments for records where `staff_profile_id` matches their own `StaffProfile` (except where a note's `visibility` is explicitly `academic_staff` and viewed by an authorized peer/supervisor, which still respects class/branch scope).
  - **Attachments:** Served exclusively via authorized controller download routes from the private disk — never exposed via public storage URLs.
- Any out-of-scope ID returns `403 Forbidden` or `404 Not Found` without leaking existence of records in other classes or branches.

### 3.3 Field-Level Authorization (Zero Sensitive Leakage)
Teacher Portal DTOs/resources use **explicit allow-lists** (never `toArray()` on raw Eloquent models). The following data categories are **strictly prohibited** from ever appearing in any Teacher Portal payload, Inertia prop, or JSON response:
- **Finance & Billing:** Student balances, tuition fees, invoices, payment history, discounts, scholarships, or financial holds.
- **Medical & Health:** Medical conditions, diagnoses, medications, clinic visits, or allergy records (unless explicitly surfaced as an emergency classroom flag via a dedicated approved Student Affairs contract).
- **Confidential Family / Legal / Disciplinary:** Guardian financial data, custody/legal documents, confidential counselor case notes, or private administrative disciplinary files.
- **Other Staff HR Data:** Salaries, payroll, contracts, or performance evaluations of other staff members.

---

## 4. Navigation Groups & Routes (`/teacher/*`)

The Teacher Portal sidebar is organized into **6 cohesive navigation groups**:

| Group | Item | Route | Purpose |
|---|---|---|---|
| **Overview** | Dashboard | `/teacher/dashboard` | Today's timetable periods, pending attendance, ungraded homework/exams, active referrals/requests, and quick actions |
| **Teaching** | My Schedule | `/teacher/schedule` | Weekly/daily published timetable, room info, and temporary exceptions (reuses `Timetable`) |
| **Teaching** | My Classes | `/teacher/classes` | Assigned classes & subjects with scoped academic-only student rosters (reuses `Academic` & `Students`) |
| **Teaching** | Attendance | `/teacher/attendance` | Mark and review period/daily attendance for assigned classes (reuses `Attendance`) |
| **Teaching** | Lessons & Homework | `/teacher/lms` | Manage lesson materials, homework, and student submissions (reuses `Lms` / `Learning`) |
| **Assessment** | Question Bank | `/teacher/question-bank` | Author and organize questions for assigned subjects (reuses `Examinations`) |
| **Assessment** | Examinations | `/teacher/exams` | Manage exams, schedules, and exam grading for assigned classes/subjects (reuses `Examinations`) |
| **Assessment** | Gradebook & Results | `/teacher/gradebook` | Enter marks, review grade distributions, and track class performance (reuses `Results`) |
| **Student Follow-up** | Teacher Notes | `/teacher/notes` | Create, filter, and manage `teacher_notes` with visibility controls (`teacher_only`, `academic_staff`, `student_affairs`) |
| **Student Follow-up** | Student Referrals | `/teacher/referrals` | Submit and track `student_referrals` to supervisors, department heads, student affairs, or counselors |
| **School Services** | My Requests | `/teacher/requests` | Submit, attach private files, track review history (`teacher_request_reviews`), and cancel `teacher_requests` |
| **School Services** | Announcements | `/teacher/announcements` | Read-only school/branch/department announcements (Phase 16 integration boundary — see Section 5) |
| **Account** | Profile & Preferences | `/teacher/profile` | View staff profile summary, teaching assignments, and update `teacher_portal_preferences` (default branch, calendar view, notification digest) |

---

## 5. Communication / Announcements Phase 16 Integration Boundary

Phase 23 does **not** build a standalone messaging, chat, or notification-delivery engine:
- **Clean Integration Seam:** `/teacher/announcements` consumes a read-only adapter/contract (`TeacherAnnouncementFeedContract` or equivalent service boundary) that returns school/branch/staff announcements when Phase 16 (Communication & Notifications) is active, and gracefully renders an empty/placeholder feed with zero runtime errors before Phase 16 is wired.
- **Event-Driven Handoff:** Teacher Portal mutations (`StudentReferral` created/status changed, `TeacherRequest` submitted/reviewed) may dispatch domain events for future Phase 16 notification subscribers without coupling to mail, SMS, or push providers.
- **Preferences Ready:** `teacher_portal_preferences.notification_digest` stores the teacher's digest preference so Phase 16 can honor it immediately upon activation.

---

## 6. Test Coverage Plan & Acceptance Criteria

### 6.1 Automated Test Plan (Pest PHP + Playwright E2E)
1. **Authentication & Role Gates:**
   - Unauthenticated users are redirected to login.
   - Non-teacher users (e.g., student, guardian, staff without teacher profile/permission) receive `403 Forbidden` on all `/teacher/*` routes.
2. **Scope & IDOR Isolation:**
   - Teacher A cannot view, mark attendance for, grade, add notes for, or refer students belonging only to Teacher B's classes.
   - Multi-branch teacher can switch between their assigned branches and cannot switch to an unassigned branch.
   - Teacher A cannot view, edit, cancel, or download attachments from Teacher B's `teacher_notes`, `student_referrals`, or `teacher_requests`.
3. **Field-Level Privacy / Zero Leakage:**
   - Assert student roster and student detail responses contain zero finance, medical, or confidential guardian/legal keys.
4. **Additive Workflows:**
   - `teacher_notes`: CRUD, category/visibility validation, date filtering.
   - `student_referrals`: Creation with unique `referral_number`, status lifecycle (`submitted` → `under_review` → `in_progress` → `resolved` → `closed`), target department validation.
   - `teacher_requests`: Creation with unique `request_number`, private-disk attachment upload & authorized download, append-only `teacher_request_reviews` audit log, cancellation rules.
   - `teacher_portal_preferences`: Upsert default branch, calendar view, and notification digest.
5. **Reused Module Integration:**
   - Dashboard KPIs reflect real DB records from `Timetable`, `Attendance`, `Lms`, `Examinations`, `Results`, and `TeacherPortal`.
6. **Code Quality & Static Analysis:**
   - `composer lint:check` passes with 0 issues.
   - `composer types:check` (PHPStan Level 7) passes with 0 new errors.
   - Frontend TypeScript typecheck & Vite build succeed cleanly.

### 6.2 Acceptance Criteria
- [ ] All 6 additive tables migrate cleanly on top of existing schema without modifying or duplicating any core module tables.
- [ ] `TeacherPortalServiceProvider` is registered and `/teacher/*` routes load with strict auth, role/permission, and scope enforcement.
- [ ] All 6 navigation groups render in both Arabic (RTL) and English (LTR) with real database-backed data.
- [ ] Zero finance, medical, or confidential data is exposed in any Teacher Portal endpoint or Inertia payload.
- [ ] IDOR tests pass across multi-branch, multi-class, and multi-subject teacher scenarios.
- [ ] Phase 16 Announcements boundary degrades gracefully without errors.
- [ ] Full Pest test suite, `composer lint:check`, `composer types:check`, and frontend build are green.
