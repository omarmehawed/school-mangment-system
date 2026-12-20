# Authorization Matrix & Enforcement

**Project:** School Management System & LMS

---

## 1. Backend Enforcement Layers

Authorization is **always** enforced on the backend (never solely by hiding buttons in React):
1. **Route Middleware:** Spatie `permission:*`, `role:*`, and `role_or_permission:*` middleware aliased in `bootstrap/app.php` and applied to `/admin/users/*` and `/admin/roles/*`.
2. **Laravel Policies:** `UserPolicy` and `RolePolicy` registered in `AuthModuleServiceProvider` and invoked via `$this->authorize(...)` in controllers.
3. **Domain Governance Guards:** `RoleGovernanceService` enforces last-administrator protection, privilege-escalation blocking, and system-role deletion protection.
4. **Horizon Gate:** `HorizonServiceProvider::gate()` restricts `/horizon` in non-local environments to `School Administrator` or `core.horizon.view`.

## 2. Default Role-to-Module Matrix (Summary)

| Role | Users/Roles | Academics & Subjects | Attendance & Floor | Homework & Exams | Parent Summons | Finance & Installments |
|---|---|---|---|---|---|---|
| **School Administrator** | Full (all 109) | Full | Full | Full | Full | Full |
| **Principal** | View | View + Promote | View + Approve | View + Approve/Publish | View + Approve | View + Reports |
| **Vice Principal** | View | View | View + Approve + Floor View | — | View + Approve | — |
| **Teacher** | — | View | Record + Submit | Create + Publish + Grade | — | — |
| **Floor Supervisor** | — | View | Record + Floor Manage/Report | — | View + Create | — |
| **Student Affairs Officer** | — | Students + Class Cards | View | — | Create + Close | — |
| **Examination Officer** | — | — | — | Full Exams + Grades + Results | — | — |
| **Finance Manager** | — | — | — | — | — | Full Finance + Installments |
| **Student** | — | Timetable + LMS View | — | Homework View/Submit + Results View | — | — |
| **Parent** | — | — | Attendance View | Homework View + Results View | View | Installments View |

School Administrators can customize role permission assignments at any time via `/admin/roles/{role}` (except stripping permissions from the protected `School Administrator` role).
