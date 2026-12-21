# UI LAYOUT DIAGNOSIS — DUPLICATED SHELL, HEADER & SIDEBAR

**Date:** 2026-12-21  
**Observed URL:** `/admin/roles` (and verified across all 48 Inertia pages)  
**Status:** Root Cause Confirmed

---

## 1. Confirmed Root Cause

**Layouts are applied twice on 32 of 48 pages.**

1. **`resources/js/app.tsx` (lines 13–24)** registers an Inertia 3 central persistent layout resolver:
   - `welcome` → `null`
   - `auth/*` → `AuthLayout`
   - `settings/*` → `[AppLayout, SettingsLayout]`
   - **All other pages (`default`)** → `AppLayout`
2. **Every page in `admin/*` (8 pages), `school-setup/*` (12 pages), and `academic/*` (12 pages)** *also* manually imports and wraps its JSX in either:
   - `<AdministrationLayout>` (`resources/js/layouts/administration/layout.tsx` → `WorkspaceLayout` → **`<AppLayout>`**), or
   - `<AppLayout>` directly (`admin/roles/{create,edit,show}` and `admin/users/{create,edit,show}`).

Because `AppLayout` (`resources/js/layouts/app-layout.tsx`) renders `AppSidebarLayout` (`AppShell` → `SidebarProvider` + `AppSidebar` + `AppContent`/`SidebarInset` + `AppSidebarHeader`), wrapping a page in `AppLayout` or `AdministrationLayout` **nests a second full shell inside the outer `AppLayout`'s `<main>`**:

- **Duplicated header:** Outer `AppSidebarHeader` (empty breadcrumbs + sidebar toggle + bell + theme + language) renders at the top, and inner `AppSidebarHeader` (page breadcrumbs + second sidebar toggle + bell + theme + language) renders inside the page card.
- **Left empty gap / shifted content:** The inner `<AppSidebar>` renders a second fixed sidebar on top of the outer sidebar *and* a second `w-(--sidebar-width)` spacer `<div>` inside the outer `<SidebarInset>`, pushing the inner `<SidebarInset>` ~16rem to the right (or left in RTL), leaving a large empty gap and shrinking usable width.
- **Duplicated title & missing outer breadcrumbs:** Outer `AppLayout` receives `breadcrumbs = []`, while the inner `AppLayout` receives a single-item breadcrumb (`Roles & Permissions`) immediately above `<PageHeader title="Roles & Permissions" />`.

---

## 2. Layout Components Inventory (`resources/js/layouts/`)

| Layout File | Renders Shell / Sidebar / Header? | Current Issue |
|---|---|---|
| `app-layout.tsx` | Delegates to `app/app-sidebar-layout.tsx` | Correct as the single root authenticated shell. |
| `app/app-sidebar-layout.tsx` | **Yes:** `AppShell` (`SidebarProvider`), `AppSidebar`, `AppContent` (`SidebarInset`), `AppSidebarHeader` | Correct as the single root shell; must never be nested. |
| `app/app-header-layout.tsx` | **Yes:** `AppShell variant="header"`, `AppHeader`, `AppContent` | Unused starter-kit variant. |
| `workspace-layout.tsx` | **Yes (BUG):** Wraps children in `<AppLayout>` | **Causes double-wrapping** whenever used on a page already wrapped by `app.tsx` (`default: AppLayout`). Should be a **content-only nested layout** like `SettingsLayout`. |
| `administration/layout.tsx` | **Yes (via `WorkspaceLayout`)** | Inherits `WorkspaceLayout` double-wrapping bug. |
| `teacher/layout.tsx` | **Yes (via `WorkspaceLayout`)** | Inherits `WorkspaceLayout` double-wrapping bug. |
| `student/layout.tsx` | **Yes (via `WorkspaceLayout`)** | Inherits `WorkspaceLayout` double-wrapping bug. |
| `parent/layout.tsx` | **Yes (via `WorkspaceLayout`)** | Inherits `WorkspaceLayout` double-wrapping bug. |
| `staff/layout.tsx` | **Yes (via `WorkspaceLayout`)** | Inherits `WorkspaceLayout` double-wrapping bug. |
| `settings/layout.tsx` | **No** (content-only sub-nav wrapper) | Correct pattern (`[AppLayout, SettingsLayout]` in `app.tsx`); minor RTL fix needed (`lg:space-x-12` → `lg:gap-12`). |
| `auth-layout.tsx` + `auth/*` | Guest auth layout only (no app shell) | Correct. |

---

## 3. Header Widget Audit

| File | Renders |
|---|---|
| `resources/js/components/app-sidebar-header.tsx` (lines 16, 21–23) | `SidebarTrigger`, `Breadcrumbs`, `NotificationDropdown`, `ThemeToggle`, `LanguageSwitcher` — **only authenticated header component** (duplicated solely because `AppSidebarLayout` is rendered twice). |
| `resources/js/pages/auth/{login,change-password,access-denied,account-disabled,account-pending}.tsx` | `LanguageSwitcher` only (guest/status screens without AppShell — intentional). |

---

## 4. Per-Page Layout Audit (All 48 Pages Under `resources/js/pages/`)

| # | Page Path | Layout Mechanism (Before Fix) | Resulting Layout Stack | Double-Wrapped? |
|---|---|---|---|---|
| 1 | `welcome.tsx` | `app.tsx` → `null` | None | No |
| 2 | `dashboard.tsx` | `app.tsx` → `AppLayout` + `Dashboard.layout = { breadcrumbs }` | `AppLayout` | No |
| 3–13 | `auth/*.tsx` (11 pages) | `app.tsx` → `AuthLayout` + `Page.layout` / `setLayoutProps` | `AuthLayout` | No |
| 14–16 | `settings/{appearance,profile,security}.tsx` (3 pages) | `app.tsx` → `[AppLayout, SettingsLayout]` + `Page.layout` | `AppLayout` → `SettingsLayout` | No |
| 17 | `admin/roles/index.tsx` | `app.tsx` (`AppLayout`) **+** manual `<AdministrationLayout>` | `AppLayout` → `AppLayout` | **YES** |
| 18 | `admin/roles/create.tsx` | `app.tsx` (`AppLayout`) **+** manual `<AppLayout>` | `AppLayout` → `AppLayout` | **YES** |
| 19 | `admin/roles/edit.tsx` | `app.tsx` (`AppLayout`) **+** manual `<AppLayout>` | `AppLayout` → `AppLayout` | **YES** |
| 20 | `admin/roles/show.tsx` | `app.tsx` (`AppLayout`) **+** manual `<AppLayout>` | `AppLayout` → `AppLayout` | **YES** |
| 21 | `admin/users/index.tsx` | `app.tsx` (`AppLayout`) **+** manual `<AdministrationLayout>` | `AppLayout` → `AppLayout` | **YES** |
| 22 | `admin/users/create.tsx` | `app.tsx` (`AppLayout`) **+** manual `<AppLayout>` | `AppLayout` → `AppLayout` | **YES** |
| 23 | `admin/users/edit.tsx` | `app.tsx` (`AppLayout`) **+** manual `<AppLayout>` | `AppLayout` → `AppLayout` | **YES** |
| 24 | `admin/users/show.tsx` | `app.tsx` (`AppLayout`) **+** manual `<AppLayout>` | `AppLayout` → `AppLayout` | **YES** |
| 25–36 | `school-setup/*.tsx` (12 pages) | `app.tsx` (`AppLayout`) **+** manual `<AdministrationLayout>` | `AppLayout` → `AppLayout` | **YES** |
| 37–48 | `academic/*.tsx` (12 pages) | `app.tsx` (`AppLayout`) **+** manual `<AdministrationLayout>` | `AppLayout` → `AppLayout` | **YES** |

**Summary:** **32 of 48 pages are double-wrapped** (100% of `admin/*`, `school-setup/*`, and `academic/*`).

---

## 5. Cross-Phase Inconsistencies Found

- **Phase 03 (`admin/*`):** Mixed wrappers — `index.tsx` pages wrap in `<AdministrationLayout>` while `create/edit/show.tsx` wrap directly in `<AppLayout>` with ad-hoc `p-4 md:p-6` padding and plain `<h1>` instead of `<PageHeader>`.
- **Phase 05 (`school-setup/*`) & Phase 06 (`academic/*`):** All 24 pages manually wrap in `<AdministrationLayout>`, causing double shell + double header + 16rem horizontal offset. Many Phase 06 pages pass English-only breadcrumb strings (`'Educational Stages'`) instead of bilingual titles, and single-item breadcrumbs repeat the `<PageHeader>` title directly below.

---

## 6. RTL / LTR Findings

1. **`AppSidebar`:** Correctly uses `side={isRtl ? 'right' : 'left'}`.
2. **Double sidebar spacer in RTL:** Because of double-wrapping, the inner sidebar spacer shifts content ~16rem away from the right edge in Arabic RTL just as it shifts from the left edge in English LTR.
3. **`BreadcrumbSeparator` (`resources/js/components/ui/breadcrumb.tsx:78`):** Renders `<ChevronRight />` without `rtl:rotate-180`, so breadcrumb arrows point backward in Arabic RTL.
4. **`SettingsLayout` (`resources/js/layouts/settings/layout.tsx:41`):** Uses physical `lg:space-x-12` instead of logical `lg:gap-12`.

---

## 7. Rendered DOM Structure Before Fix (`/admin/roles`)

```text
div[data-slot="sidebar-wrapper"]              <-- OUTER AppLayout (from app.tsx)
├── div[data-slot="sidebar"] (fixed left)     <-- OUTER AppSidebar
└── main[data-slot="sidebar-inset"]
    ├── header (AppSidebarHeader #1)          <-- Empty breadcrumbs + Toggle + Bell + Theme + Lang
    └── div[data-slot="sidebar-wrapper"]      <-- INNER AppLayout (from AdministrationLayout!)
        ├── div[data-slot="sidebar"]          <-- INNER AppSidebar + 16rem spacer (causes empty gap!)
        └── main[data-slot="sidebar-inset"]   <-- Shifted right into a nested card!
            ├── header (AppSidebarHeader #2)  <-- "Roles & Permissions" + Toggle + Bell + Theme + Lang
            └── div[data-workspace="administration"]
                ├── Badge ("Administration Workspace")
                ├── PageHeader ("Roles & Permissions")  <-- Title repeated
                └── DataTable
```
