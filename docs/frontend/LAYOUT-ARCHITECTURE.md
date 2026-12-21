# Role-Based Layout Architecture

## Mandatory Frontend Standard

> **Pages never render the shell or header. Layouts are applied in one place only.**

1. **Single Layout Resolution Point (`resources/js/app.tsx`):**
   - `welcome` → `null`
   - `auth/*` → `AuthLayout` (guest layout — never renders the authenticated app shell)
   - `settings/*` → `[AppLayout, SettingsLayout]`
   - `admin/*`, `school-setup/*`, `academic/*`, `staff/*` → `[AppLayout, AdministrationLayout]`
   - Other authenticated pages (e.g., `dashboard`) → `AppLayout`
2. **Single Authenticated Shell (`AppLayout` → `AppSidebarLayout`):**
   - Renders `AppShell` (`SidebarProvider`), `AppSidebar`, `AppContent` (`SidebarInset`), and `AppSidebarHeader` **exactly once**.
3. **Nested Content Layouts (`WorkspaceLayout`, `AdministrationLayout`, `TeacherLayout`, `StudentLayout`, `ParentLayout`, `StaffLayout`, `SettingsLayout`):**
   - Compose inside `AppLayout` via `app.tsx` (`[AppLayout, <RoleLayout>]`).
   - Provide only the inner full-width content container (`mx-auto flex w-full max-w-7xl flex-1 flex-col gap-6 p-4 md:p-6`).
   - **Never** import `AppLayout` or render `AppShell`, `AppSidebar`, or `AppSidebarHeader`.
4. **Breadcrumbs (`useBreadcrumbs`):**
   - Pages set bilingual hierarchical breadcrumbs on the single persistent header via `useBreadcrumbs([...])` (`resources/js/hooks/use-breadcrumbs.ts`), which calls Inertia 3's `setLayoutProps({ breadcrumbs })`.
5. **CRUD Interaction Standard (`CRUD-INTERACTION-STANDARDS.md`):**
   - List pages render `<PageHeader>` with a primary Create button that opens `<FormDialog>` (`resources/js/components/forms/form-dialog.tsx`) managed by `useResourceDialog` (`resources/js/hooks/use-resource-dialog.ts`). Never render always-visible inline create cards on list pages.
6. **Automated Regression Guards:**
   - `tests/Unit/Frontend/LayoutArchitectureGuardTest.php` fails CI if any page under `resources/js/pages/` imports from `@/layouts/` or renders shell/header primitives, or if any nested workspace layout wraps itself in `AppLayout`/`AppShell`.
   - `tests/Unit/Frontend/CrudInteractionGuardTest.php` fails CI if an undocumented `create.tsx`/`edit.tsx` page or inline list-page create form is introduced.

---

## Implemented Layout Variants

| Variant | File | Target Users |
|---|---|---|
| Administration | `resources/js/layouts/administration/layout.tsx` | School Administrator, Principal, Vice Principal, Branch Manager, Officers |
| Teacher | `resources/js/layouts/teacher/layout.tsx` | Teacher, Assistant Teacher |
| Student | `resources/js/layouts/student/layout.tsx` | Student |
| Parent | `resources/js/layouts/parent/layout.tsx` | Parent / Guardian |
| Staff | `resources/js/layouts/staff/layout.tsx` | Floor Supervisor, HR, Finance, Library, Clinic, Transport, Inventory |

All 5 variants compose inside the single persistent `AppLayout` shell—reusing the identical Header, Sidebar, Breadcrumbs (with RTL chevron rotation), NotificationDropdown, ThemeToggle, LanguageSwitcher, and responsive mobile drawer without duplicating layout code. Frontend layout selection never grants backend authorization.
