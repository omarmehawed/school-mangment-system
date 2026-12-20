# Default School Role Catalog

**Project:** School Management System & LMS  
**Source of Truth:** `App\Modules\Auth\Support\RoleCatalog` · Seeded idempotently via `Database\Seeders\RolesAndPermissionsSeeder`

---

## Seeded System Roles (24 Roles)

| Group | Role Key (EN) | Arabic Name (AR) | Scope | Protected |
|---|---|---|---|---|
| **School Administration** | `School Administrator` | مدير النظام بالمدرسة | `school_wide` | **Yes** |
| School Administration | `Principal` | مدير المدرسة | `school_wide` | No |
| School Administration | `Vice Principal` | وكيل المدرسة | `branch_scoped` | No |
| School Administration | `Branch Manager` | مدير الفرع | `branch_scoped` | No |
| School Administration | `Academic Supervisor` | المشرف الأكاديمي | `branch_scoped` | No |
| School Administration | `Department Head` | رئيس القسم | `branch_scoped` | No |
| **Academic Staff** | `Teacher` | معلم | `class_scoped` | No |
| Academic Staff | `Assistant Teacher` | معلم مساعد | `class_scoped` | No |
| Academic Staff | `Floor Supervisor` | مشرف الدور | `branch_scoped` | No |
| **Student Affairs** | `Student Affairs Officer` | مسؤول شؤون الطلاب | `branch_scoped` | No |
| Student Affairs | `Admission Officer` | مسؤول القبول والتسجيل | `branch_scoped` | No |
| **Other Departments** | `Examination Officer` | مسؤول الامتحانات والكنترول | `branch_scoped` | No |
| Other Departments | `Finance Manager` | المدير المالي | `school_wide` | No |
| Other Departments | `Accountant` | محاسب | `branch_scoped` | No |
| Other Departments | `Cashier` | أمين خزينة | `branch_scoped` | No |
| Other Departments | `HR Manager` | مدير الموارد البشرية | `school_wide` | No |
| Other Departments | `HR Officer` | أخصائي موارد بشرية | `branch_scoped` | No |
| Other Departments | `Librarian` | أمين المكتبة | `branch_scoped` | No |
| Other Departments | `Transportation Officer` | مسؤول النقل المدرسي | `branch_scoped` | No |
| Other Departments | `Clinic Staff` | طاقم العيادة المدرسية | `branch_scoped` | No |
| Other Departments | `Activity Coordinator` | منسق الأنشطة المدرسية | `branch_scoped` | No |
| Other Departments | `Inventory Officer` | مسؤول المخازن والعهد | `branch_scoped` | No |
| **External Users** | `Student` | طالب | `class_scoped` | No |
| External Users | `Parent` | ولي أمر | `class_scoped` | No |

Each school installation owns its own `School Administrator` role — there is no central multi-school Super Admin.
