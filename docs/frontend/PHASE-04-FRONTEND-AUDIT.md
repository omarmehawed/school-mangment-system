# PHASE 04 — Frontend Audit

**Project:** School Management System & LMS  
**Audit Date:** 2026-12-20  
**Scope:** Pre-Phase 04 audit of the React 19 + TypeScript + Inertia.js 3 + Tailwind CSS 4 + shadcn/ui codebase

---

## 1. Existing Frontend Inventory

- **Entry & Build:** `resources/js/app.tsx`, `vite.config.ts` (`vite-plus` 1.8.0 / `vite-plus-core` 8.3.8001, `@laravel/vite-plugin-wayfinder`), `tsconfig.json` (strict TypeScript 5.9.3).
- **Styling:** `resources/css/app.css` (Tailwind CSS 4.3.5 with OKLCH light/dark CSS variables, `@custom-variant dark`). Missing explicit status color tokens (`--success`, `--warning`, `--info`), configurable school branding variables (`--brand-primary`, `--brand-secondary`, `--brand-accent`), Arabic font stack, and RTL logical utility refinements.
- **shadcn/ui Primitives (26 installed):** `alert`, `avatar`, `badge`, `breadcrumb`, `button`, `card`, `checkbox`, `collapsible`, `dialog`, `dropdown-menu`, `icon`, `input`, `input-otp`, `label`, `navigation-menu`, `placeholder-pattern`, `select`, `separator`, `sheet`, `sidebar`, `skeleton`, `sonner`, `spinner`, `toggle`, `toggle-group`, `tooltip`.
- **Missing Approved Stack Libraries:** `@tanstack/react-table` (data tables) and `recharts` (charts).
- **Existing Layouts:** `app-sidebar-layout.tsx`, `app-header-layout.tsx`, `auth-layout.tsx`, `settings/layout.tsx`. No role-based layout variants (`administration`, `teacher`, `student`, `parent`, `staff`) or standardized `PageHeader` / `PageContainer` yet.
- **Existing Phase 03 Pages:** `auth/{login,register,forgot-password,reset-password,change-password,account-disabled,account-pending,access-denied}`, `admin/users/{index,create,edit,show}`, `admin/roles/{index,create,edit,show}`, `settings/*`.
- **i18n & RTL:** Basic `resources/js/lib/i18n.ts` and `LanguageSwitcher` exist from Phase 03, plus server-side `<html dir="rtl|ltr">` in `app.blade.php`. Needs structured dot-notation translation keys (`navigation.*`, `actions.*`, `common.*`, `status.*`, `notifications.*`), mixed-content LTR isolation (`dir="ltr"` for emails/phones/IDs), and RTL-aware sidebar positioning (`side={isRtl ? 'right' : 'left'}`).

---

## 2. Gaps Addressed in Phase 04

1. Add configurable school branding & semantic status tokens (`--brand-*`, `--success`, `--warning`, `--info`) and Arabic typography stack (`Cairo` / `Tajawal` / `Noto Sans Arabic` fallback) in `resources/css/app.css`.
2. Upgrade i18n under `resources/js/i18n/` with structured dot-notation translation keys and mixed-content helpers.
3. Centralize permission-aware navigation under `resources/js/config/navigation.ts` with structural groups (`overview`, `administration`, `academic`, `student_affairs`, `operations`, `finance`, `reports`, `settings`).
4. Upgrade Global Application Shell (`AppSidebarHeader` with Language Switcher, Theme toggle, Notification dropdown, RTL-aware `AppSidebar` with configurable school branding placeholder, and `PageHeader`).
5. Create 5 reusable role-based layout variants (`administration`, `teacher`, `student`, `parent`, `staff`).
6. Build reusable shared components: `Textarea`, `Switch`, `Tabs`, `Table`, `StatCard`, `StatusBadge`, `EmptyState`, `ErrorState`, `PageLoader`, `TableSkeleton`, `ConfirmDialog`, `FormField`, `FileUpload`, `DataTable` (TanStack Table), `ChartCard` (Recharts Line/Bar/Area/Pie/Donut), and `NotificationCenter` / `NotificationDropdown`.
7. Integrate existing Phase 03 pages (`admin/users`, `admin/roles`, `dashboard`) into the standardized shell and components.
