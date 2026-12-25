# CRUD Interaction Standards — Header Button + Modal

## Mandatory Frontend Rule

> **Create/Edit = Header Button + Modal (`<FormDialog>`). No inline create cards. Exceptions must be documented with a reason.**

---

## 1. Standard Pattern for List / Resource Pages

Every resource list page MUST follow this structure:

1. **`<PageHeader>`** with:
   - Bilingual `title` and `description` (via `t(...)`).
   - **ONE primary action button** in the `actions` slot (aligned to the end: right in LTR, left in RTL using logical properties) labeled `Create <Resource>` (`en`) / `إنشاء <المورد>` (`ar`).
   - Optional secondary action button (e.g., `Assign Class Teacher`) next to it.
2. **Filters / Search Toolbar** (if applicable).
3. **Full-Width Table or List** inside `<Card>` or `<DataTable>`.
   - **NEVER** place a 2-column or 3-column grid with an always-visible inline "Create" card next to the list.
4. **Create & Edit Modal (`<FormDialog>`):**
   - Located at `resources/js/components/forms/form-dialog.tsx`.
   - Managed via `useResourceDialog<T>()` (`resources/js/hooks/use-resource-dialog.ts`) with states `closed | create | edit(item)`.
   - Supports `size="sm" | "md" | "lg" | "xl"`, scrollable body, sticky header & footer, Enter-to-submit, Escape-to-close (blocked while submitting), outside-click protection while submitting, and a translated EN/AR dirty-form discard confirmation (`<ConfirmDialog>`).
   - On backend success: closes the modal, refreshes list props via Inertia, and shows the server flash toast.
   - On validation error: keeps the modal open and displays field errors from Inertia `useForm`.
5. **Destructive Actions (`<ConfirmDialog>`):**
   - Delete, archive, terminate, deactivate, or close actions MUST use `<ConfirmDialog>` (`resources/js/components/feedback/confirm-dialog.tsx`), never a dedicated page or `window.confirm()` / `window.prompt()`.

---

## 2. Single-Record Settings Pages

Single-record configuration pages (`school-setup/profile.tsx`, `school-setup/branding.tsx`, `school-setup/localization.tsx`, `school-setup/schedule.tsx`, `school-setup/modules.tsx`, `academic/branch-availability.tsx`, `settings/*`) represent editing ONE existing record or matrix rather than creating items in a list. They keep their dedicated form with a clear Save bar and never render fake "Create" cards.

---

## 3. Documented Dedicated-Page Exceptions

Very large or multi-step forms may remain dedicated pages ONLY when entered from a `<PageHeader>` action button and documented below:

| Page Files | Reason for Dedicated Page |
|---|---|
| `resources/js/pages/admin/roles/create.tsx`, `edit.tsx` | Full 201-permission grouped matrix with Select-All per module (~15+ modules) — exceeds modal ergonomics. |
| `resources/js/pages/admin/users/create.tsx`, `edit.tsx` | 24-role multi-select grid, branch scoping, security credentials, and preserved Phase 03 feature test routes. |
| `resources/js/pages/staff/create.tsx`, `edit.tsx` | 15+ grouped personal, organizational, and encrypted National ID fields across 3 sections. |
| `resources/js/pages/school-setup/wizard.tsx` | 13-step initial installation setup wizard. |
| `resources/js/pages/learning/lesson-editor.tsx` | Rich TipTap lesson authoring studio with student preview mode and resource attachment (Phase 12A §2.C exception, entered from Space `PageHeader`). |
| `resources/js/pages/learning/homework-editor.tsx` | Rich TipTap homework authoring page with multi-class selection, shared question attachment, and resource linking (Phase 12A §2.C exception; 15-second Quick Homework stays a `<FormDialog>`). |

Any new `create.tsx` or `edit.tsx` page added outside this table will fail the automated guard test (`tests/Unit/Frontend/CrudInteractionGuardTest.php`).

---

## 4. Accessibility & RTL/LTR Requirements

- Use logical Tailwind properties only (`ms-*`, `me-*`, `ps-*`, `pe-*`, `start-*`, `end-*`).
- `<FormDialog>` renders inside Radix/shadcn `Dialog` with built-in focus trapping, focus restoration to the trigger button, ARIA title/description, and full-width responsive sizing on mobile.
- All modal titles, descriptions, buttons, and unsaved-changes prompts MUST use translation keys present in both `resources/js/i18n/en.ts` and `resources/js/i18n/ar.ts`.

---

## 5. Automated Regression Guard

`tests/Unit/Frontend/CrudInteractionGuardTest.php` runs in `php artisan test` and enforces:
1. No undocumented `create.tsx` / `edit.tsx` pages exist outside the allowlist.
2. No `*CreateCard*` component is referenced in any page.
3. No migrated list page renders a raw `<form` inline outside `<FormDialog>`.
