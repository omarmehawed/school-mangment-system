# Permission Catalog

**Project:** School Management System & LMS  
**Source of Truth:** `App\Modules\Auth\Support\PermissionCatalog` (**109 permissions** across **27 modules**)

---

## Naming Standard

Stable English identifiers using `module.resource.action` (or `resource.action` for top-level modules), paired with bilingual `display_name_en` and `display_name_ar` labels. Uses approved terminology: `subjects`, `homework`, `floor_supervision`, `parent_summons`, `student_affairs.class_cards` (no `courses` or `assignments`).

## Covered Modules

- **Core Platform (`core`):** `core.dashboard.view`, `core.settings.view`, `core.settings.manage`, `core.audit_logs.view`, `core.horizon.view`
- **Users (`users`):** `users.view`, `users.create`, `users.update`, `users.archive`, `users.activate`, `users.suspend`, `users.disable`, `users.assign_roles`, `users.assign_permissions`, `users.revoke_sessions`, `users.reset_password`
- **Roles & Permissions (`roles`):** `roles.view`, `roles.create`, `roles.update`, `roles.delete`, `roles.assign_permissions`, `permissions.view`
- **School Administration (`school_administration`):** `school.settings.{view,update}`, `school.branches.{view,manage}`
- **Students & Student Affairs (`students`, `student_affairs`, `admission`):** `students.{view,create,update,archive,export,import,promote}`, `student_affairs.incidents.{view,manage}`, `student_affairs.class_cards.{view,manage}`, `admission.applications.{view,create,approve,reject}`
- **Academics (`academics`, `subjects`, `classes`, `teachers`, `timetable`):** `academics.years.{view,manage}`, `academics.grades_structure.manage`, `subjects.{view,create,update,archive}`, `classes.{view,create,update,assign}`, `teachers.{view,create,update,assign}`, `timetable.{view,manage,publish}`
- **Attendance & Floor Supervision (`attendance`, `floor_supervision`):** `attendance.{view,record,submit,approve}`, `floor_supervision.{view,manage,report}`
- **LMS, Homework, Exams, Grades & Results (`lms`, `homework`, `examinations`, `grades`, `results`):** `lms.lessons.{view,create,publish}`, `homework.{view,create,publish,submit,grade}`, `examinations.{view,create,publish,manage}`, `grades.{view,record,approve}`, `results.{view,publish,export}`
- **Parent Summons (`parent_summons`):** `parent_summons.{view,create,approve,close}`
- **Finance & Installments (`finance`, `installments`):** `finance.{view,create_payment,refund,export}`, `installments.{view,create,manage}`
- **Operations & Reports (`hr`, `library`, `transportation`, `clinic`, `activities`, `inventory`, `reports`):** view/manage/export permissions for each operational department.
