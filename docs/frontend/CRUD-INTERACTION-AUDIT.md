# CRUD INTERACTION AUDIT — CREATE/EDIT VIA HEADER BUTTON + MODAL

**Date:** 2026-12-21  
**Scope:** All 56 Inertia pages under `resources/js/pages/`.

---

## 1. Per-Page Audit Table (Before Fix)

| Page Path | Current Pattern | Approx. Fields | Target Pattern |
|---|---|---|---|
| `academic/stages.tsx` | Inline right-hand Create Card (`lg:grid-cols-3`) | 4 | **Header Button + Modal** (`FormDialog` Create/Edit + `ConfirmDialog` Delete) |
| `academic/grade-levels.tsx` | Inline right-hand Create Card (`lg:grid-cols-3`) | 5 | **Header Button + Modal** (`FormDialog` Create/Edit) |
| `academic/departments.tsx` | Inline right-hand Create Card (`lg:grid-cols-3`) | 3 | **Header Button + Modal** (`FormDialog` Create/Edit) |
| `academic/subject-categories.tsx` | Inline right-hand Create Card (`lg:grid-cols-3`) | 3 | **Header Button + Modal** (`FormDialog` Create/Edit) |
| `academic/subjects.tsx` | Inline right-hand Create Card (`lg:grid-cols-3`) | 6 | **Header Button + Modal** (`FormDialog` Create/Edit) |
| `academic/subject-offerings.tsx` | Inline right-hand Create Card (`lg:grid-cols-3`) | 5 | **Header Button + Modal** (`FormDialog`) |
| `academic/curricula.tsx` | Inline right-hand Create Card (`lg:grid-cols-3`) | 6 | **Header Button + Modal** (`FormDialog`) |
| `academic/teaching-plans.tsx` | Inline right-hand Create Card (`lg:grid-cols-3`) | 3 | **Header Button + Modal** (`FormDialog`) |
| `academic/classes.tsx` | Inline right-hand Bulk Create Card (`lg:grid-cols-3`) | 5 | **Header Button + Modal** (`FormDialog`) |
| `academic/classrooms.tsx` | Inline right-hand Create Card (`lg:grid-cols-3`) | 7 | **Header Button + Modal** (`FormDialog`) |
| `academic/branch-structure.tsx` | Toggle matrix (no create form) | 0 | Keep toggle matrix |
| `academic/dashboard.tsx` | Overview stats & links | 0 | Keep overview |
| `school-setup/academic-years.tsx` | Inline right-hand Create Card (`lg:grid-cols-3`) | 5 | **Header Button + Modal** (`FormDialog`) |
| `school-setup/branches.tsx` | Inline right-hand Create Card (`lg:grid-cols-3`) | 5 | **Header Button + Modal** (`FormDialog`) |
| `school-setup/calendar.tsx` | Inline right-hand Create Card (`lg:grid-cols-3`) | 6 | **Header Button + Modal** (`FormDialog`) |
| `school-setup/departments.tsx` | Inline right-hand Create Card (`lg:grid-cols-3`) | 5 | **Header Button + Modal** (`FormDialog`) |
| `school-setup/grading.tsx` | Inline Create Card below list | 6 | **Header Button + Large Modal** (`FormDialog lg`) |
| `school-setup/attendance.tsx` | Inline Create Card below list | 7 | **Header Button + Large Modal** (`FormDialog lg`) |
| `school-setup/profile.tsx` | Single-record settings form | 17 | Keep single-record settings form |
| `school-setup/branding.tsx` | Single-record branding + logo upload | 6 | Keep single-record settings form |
| `school-setup/localization.tsx` | Single-record settings form | 6 | Keep single-record settings form |
| `school-setup/schedule.tsx` | Single-record schedule form | 6 | Keep single-record settings form |
| `school-setup/modules.tsx` | Module toggle cards | 0 | Keep toggle cards |
| `school-setup/wizard.tsx` | 13-step guided setup wizard | 18 | **Documented Page Exception** (multi-step wizard) |
| `staff/teaching-assignments.tsx` | 2 inline right-hand Create Cards (`lg:grid-cols-3`) | 7 + 2 | **Header Buttons + Modals** (`FormDialog` x2) |
| `staff/floor-supervisors.tsx` | Inline right-hand Create Card (`lg:grid-cols-3`) | 6 | **Header Button + Modal** (`FormDialog`) |
| `staff/leave.tsx` | Inline right-hand Submit Card (`lg:grid-cols-3`) | 6 | **Header Button + Modal** (`FormDialog`) |
| `staff/show.tsx` | Contracts & Documents tabs have inline right-hand Create Cards | 5 + 4 | **Tab Action Buttons + Modals** (`FormDialog`) |
| `staff/index.tsx` | Header button → `/staff/create` | — | Keep Header Button (dedicated page exception) |
| `staff/create.tsx` & `staff/edit.tsx` | Dedicated pages | 15+ | **Documented Page Exception** (15+ grouped personal/org/sensitive fields) |
| `staff/self-service.tsx` | Self-service contact + leave | 3 + 4 | Contact form + Leave Modal button |
| `admin/roles/index.tsx` | Header button → `/admin/roles/create` | — | Keep Header Button |
| `admin/roles/create.tsx` & `edit.tsx` | Dedicated pages | 4 + 201 perms | **Documented Page Exception** (201-permission matrix across 20+ modules) |
| `admin/users/index.tsx` | Header button → `/admin/users/create` | — | Keep Header Button |
| `admin/users/create.tsx` & `edit.tsx` | Dedicated pages | 10 + 24 roles | **Documented Page Exception** (multi-role matrix + account security + existing tests) |
| `auth/*` (11), `settings/*` (3), `dashboard.tsx`, `welcome.tsx` | Auth / Account / Overview | — | No CRUD list inline cards |

---

## 2. Documented Dedicated-Page Exceptions

| Exception | Reason | Entry Point |
|---|---|---|
| `admin/roles/{create,edit}.tsx` | Renders the full 201-permission matrix grouped across 20+ modules. | Header button on `/admin/roles` |
| `admin/users/{create,edit}.tsx` | Combines 10 account/security fields with a 24-role assignment grid and existing Phase 03 test routes. | Header button on `/admin/users` |
| `staff/{create,edit}.tsx` | 15+ bilingual personal, organizational, encrypted National ID, and teacher-department fields. | Header button on `/staff` |
| `school-setup/wizard.tsx` | 13-step guided initial school configuration wizard. | Sidebar navigation |
