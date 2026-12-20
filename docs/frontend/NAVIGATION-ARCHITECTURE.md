# Navigation Architecture

**Source of Truth:** `resources/js/config/navigation.ts`

---

## 1. Structural Navigation Groups

Prepared in canonical order: `overview`, `administration`, `academic`, `student_affairs`, `operations`, `finance`, `reports`, `settings`. Groups with zero visible items are hidden automatically so no empty or placeholder business menus clutter the sidebar.

## 2. Permission-Based Visibility

`getVisibleNavigationGroups(permissions)` filters navigation items against `auth.permissions` shared by Laravel/Inertia (`users.view` → Users, `roles.view` → Roles & Permissions). Frontend visibility is strictly a UX filter — backend routes and Laravel Policies remain the authoritative security boundary.

## 3. Active & Responsive States

- Active/parent route matching uses `useCurrentUrl().isCurrentOrParentUrl(item.href)`.
- Supports desktop expanded, desktop collapsed icon mode with tooltips, mobile slide-out drawer, and RTL right-side / LTR left-side placement.
