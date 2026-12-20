# Role-Based Layout Architecture

**Shared Shell:** `resources/js/layouts/workspace-layout.tsx` wrapping `AppLayout` (`AppSidebarLayout` + `AppSidebarHeader` + `AppSidebar`)

---

## Implemented Layout Variants

| Variant | File | Target Users |
|---|---|---|
| Administration | `resources/js/layouts/administration/layout.tsx` | School Administrator, Principal, Vice Principal, Branch Manager, Officers |
| Teacher | `resources/js/layouts/teacher/layout.tsx` | Teacher, Assistant Teacher |
| Student | `resources/js/layouts/student/layout.tsx` | Student |
| Parent | `resources/js/layouts/parent/layout.tsx` | Parent / Guardian |
| Staff | `resources/js/layouts/staff/layout.tsx` | Floor Supervisor, HR, Finance, Library, Clinic, Transport, Inventory |

All 5 variants reuse the identical Header, Sidebar, Breadcrumbs, NotificationDropdown, ThemeToggle, LanguageSwitcher, and responsive drawer logic. Multi-role users can render any authorized workspace page without duplicating layout code, and layout selection never grants backend permissions.
