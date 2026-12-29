# Permission Matrix Index (T-PERM-2)

**Generated:** 2026-12-28 · **Roles:** 25 (all roles in `RoleCatalog`) · **Total Route-Method Entries:** 743.
**Legend:** `allow` = full school access · `scoped` = allowed within branch / class / own-record scope · `403` = denied by middleware.
**Enforcement:** `tests/Feature/Hardening/PermissionMatrixTest.php` verifies 100% route coverage, sensitive endpoint policy registration (`config/security-sensitive-routes.php`), and all 25 roles.

| Module | Route-Method Entries | File |
|---|---:|---|
| `academic` | 55 | [academic.md](academic.md) |
| `admin` | 25 | [admin.md](admin.md) |
| `attendance` | 23 | [attendance.md](attendance.md) |
| `audit-logs` | 1 | [audit-logs.md](audit-logs.md) |
| `consent-forms` | 10 | [consent-forms.md](consent-forms.md) |
| `context` | 2 | [context.md](context.md) |
| `examinations` | 81 | [examinations.md](examinations.md) |
| `files` | 1 | [files.md](files.md) |
| `finance` | 91 | [finance.md](finance.md) |
| `global-search` | 1 | [global-search.md](global-search.md) |
| `guardian` | 7 | [guardian.md](guardian.md) |
| `learning` | 43 | [learning.md](learning.md) |
| `notifications` | 2 | [notifications.md](notifications.md) |
| `password` | 1 | [password.md](password.md) |
| `portal` | 56 | [portal.md](portal.md) |
| `profile` | 4 | [profile.md](profile.md) |
| `reports` | 2 | [reports.md](reports.md) |
| `results` | 28 | [results.md](results.md) |
| `school-setup` | 41 | [school-setup.md](school-setup.md) |
| `staff` | 53 | [staff.md](staff.md) |
| `student` | 11 | [student.md](student.md) |
| `student-affairs` | 62 | [student-affairs.md](student-affairs.md) |
| `students` | 74 | [students.md](students.md) |
| `teacher` | 30 | [teacher.md](teacher.md) |
| `timetable` | 34 | [timetable.md](timetable.md) |
| `user-password` | 1 | [user-password.md](user-password.md) |
| `users` | 4 | [users.md](users.md) |

**Non-GET routes accepting `.view` permissions flagged:** 1
