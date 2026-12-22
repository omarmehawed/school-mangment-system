# Academic Structure Refactoring & UX Improvements

**Module:** Academic Structure (`app/Modules/Academic` + `app/Modules/SchoolSetup` Academic Year Context)  
**Stack:** Laravel 13 / PHP 8.5, React 19, TypeScript, Inertia.js 3, Tailwind CSS 4, shadcn/ui, Recharts, MySQL 8.4 LTS

---

## 1. Final Academic Navigation Structure

The Academic sidebar (`resources/js/config/navigation.ts`) is consolidated to **exactly 5 top-level items**:

| Sidebar Item | Route | Purpose |
|---|---|---|
| Academic Structure | `/academic` | Central dashboard with Quick Access shortcuts, 9 real DB KPI cards, filters, and 5 Recharts visualizations |
| Academic Departments | `/academic/departments` | Department dashboard + 6-tab Department Details (`/academic/departments/{department}`) |
| Subjects | `/academic/subjects` | Global subject catalog, Manage Subject Availability modal, Manage Categories link, + 7-tab Subject Details (`/academic/subjects/{subject}`) |
| Academic Classes | `/academic/classes` | Table-based class & section management with real occupancy counts, classroom assignment, bulk generation, and previous-year structural copy |
| Classrooms | `/academic/classrooms` | Table-based physical facility management with assigned class visibility |

### Relocated Pages (Routes & Data Preserved)

The following 8 pages were removed from the Academic sidebar without deleting their routes, controllers, models, or database tables:

- **Academic Years** (`/school-setup/academic-years`) → Academic Dashboard Quick Access
- **Educational Stages** (`/academic/stages`) → Academic Dashboard Quick Access
- **Grade Levels** (`/academic/grade-levels`) → Academic Dashboard Quick Access
- **Branch Academic Availability** (`/academic/branch-structure`) → Academic Dashboard Quick Access
- **Subject Categories** (`/academic/subject-categories`) → Secondary action (`Manage Categories`) on `/academic/subjects`
- **Subject Offerings** (`/academic/subject-offerings`) → `Manage Subject Availability` modal on `/academic/subjects` + Availability tab on `/academic/subjects/{subject}`
- **Curricula** (`/academic/curricula`) → Curriculum tab on `/academic/subjects/{subject}`
- **Teaching Plans (Curriculum Coverage Plans)** (`/academic/teaching-plans`) → Curriculum Coverage Plan tab on `/academic/subjects/{subject}`

---

## 2. Core Academic Entity Relationships

- **Hierarchy:** `EducationalStage` → `GradeLevel` → `branch_grade_levels` (branch availability)
- **Academic Departments (`academic_departments`):**
  - Distinct from administrative `school_departments` and distinct from `subject_categories` (classification only).
  - `AcademicDepartment` → `AcademicDepartmentHead` (transactional appointment history linked to `TeacherProfile → StaffProfile → User`).
  - `AcademicDepartment` → `TeacherProfile` (`teacher_profiles.academic_department_id`).
  - `AcademicDepartment` → `Subject` (`subjects.academic_department_id`).
  - `AcademicDepartment` → `AcademicDepartmentResponsibility` (operational academic department tasks).
- **Subjects (`subjects`):**
  - Global catalog entity with manually entered unique `code`, `subject_type` (requirement type), `delivery_nature` (theoretical/practical/co-curricular), optional `subject_category_id`.
  - Availability is stored in `subject_offerings` with unique key `(academic_year_id, branch_id, grade_level_id, subject_id)`.
  - Content hierarchy: `Subject → Curriculum → CurriculumVersion → CurriculumUnit → CurriculumLearningObjective`.
- **Academic Classes & Physical Classrooms:**
  - `SchoolClass` (student cohort per year/branch/grade/section) optionally references `Classroom` (`classroom_id`).
  - Backend validates same branch, active classroom status, and `class.capacity <= classroom.capacity`.

---

## 3. Global Academic Year View Context

Implemented via `App\Modules\SchoolSetup\Services\AcademicYearContext` and `App\Modules\SchoolSetup\Http\Middleware\ProtectHistoricalAcademicYear`:

- **View (`POST /school-setup/academic-years/{academicYear}/view`):** Stores `selected_academic_year_id` in the authenticated user's session and redirects to `/academic`. Never modifies `is_current`, status, dates, or records.
- **Set as Current (`POST /school-setup/academic-years/{academicYear}/set-current`):** Separate business action that updates the school's active current year.
- **Reset (`POST /school-setup/academic-years/reset-context`):** Clears the viewing override and returns to the school's current academic year.
- **Header Indicator:** Shared via `HandleInertiaRequests` (`academicYearContext`) and displayed in `app-sidebar-header.tsx` with a clear `Return to Current Academic Year` button.
- **Historical Read-Only Protection:** When viewing a `closed` or `archived` academic year, `is_historical_read_only` is `true`. Year-scoped write endpoints are protected by `ProtectHistoricalAcademicYear` middleware on the backend, and write actions are disabled in the UI.
- **Scoped Modules:** Academic Dashboard, Academic Classes, Subject Offerings, Teaching Plans, Student Enrollments, Admission Applications, and Timetable Versions default to `AcademicYearContext::selectedYearId()`.

---

## 4. Academic Department Management & Authorization

- **Granular Permissions:** `academic_departments.*`, `academic_department_heads.assign`, `academic_department_teachers.manage`, `academic_department_responsibilities.{view,create,update,delete}`, `academic_department_reports.view`.
- **Department-Scoped Access:** `AcademicDepartment::scopeVisibleTo(User $user)` and `AcademicDepartmentPolicy` restrict Department Heads to their own actively headed department while allowing global academic administrators (`Super Admin`, `School Admin`, `Academic Coordinator`) full access.
- **Head Assignment Rules:** Only an active teacher belonging to the same department with an active linked `User` account can be appointed. Changing heads executes inside a database transaction, marking the previous head appointment inactive with an `ended_at` date to preserve history.

---

## 5. Subject Availability Workflow

- Accessible via **Manage Subject Availability** on `/academic/subjects` (`POST /academic/subjects/availability`).
- Single-branch schools automatically bind to their default branch and hide the branch selector.
- Multi-branch schools display the branch selector and allow selecting one or more grade levels + multiple subjects in a single transaction.
- Uses `firstOrCreate` against `(academic_year_id, branch_id, grade_level_id, subject_id)` to prevent duplicate offerings without ever duplicating `Subject` catalog records.

---

## 6. Curriculum Coverage Plan vs. LMS Learning Content

- **Curriculum Coverage Plan (`teaching_plans` / `teaching_plan_items`):** Scheduled academic pacing plan mapping curriculum units to planned start/end dates. Remains optional.
- **Learning Content & Homework (Subject Details Tabs):** Reserved for the upcoming LMS module where teachers upload lessons (PDFs, videos, documents) and attach homework with teacher ownership and timestamps. No placeholder/fake records are generated in Academic Structure.
