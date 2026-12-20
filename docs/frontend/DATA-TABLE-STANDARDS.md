# Data Table Standards

**Engine:** `@tanstack/react-table` (`9.3.1`) via `resources/js/components/tables/data-table.tsx`

---

## Capabilities

- **Server-Side Pagination:** Renders Laravel paginator links via Inertia visits (`preserveScroll: true`) so large school datasets are never loaded into browser memory.
- **Sorting & Column Visibility:** Built-in column sort toggles and column visibility dropdown (`SlidersHorizontal`).
- **Row Selection & Bulk Actions:** Optional selection state with a contextual bulk-action toolbar.
- **Toolbar Slot:** Flexible search, dropdown filter, and export action slot.
- **Loading & Empty States:** Renders `TableSkeleton` when `loading={true}` and bilingual `EmptyState` when `data.length === 0`.
- **Integrated Pages:** Active on `/admin/users` and `/admin/roles`, ready for reuse by future Students, Teachers, Subjects, Classes, Attendance, Homework, Examinations, Grades, and Finance tables.
