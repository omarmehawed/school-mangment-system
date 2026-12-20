# Frontend Architecture

**Project:** School Management System & LMS  
**Stack:** React 19.3.1 · TypeScript 5.9.3 · Inertia.js 3.12.0 · Tailwind CSS 4.3.5 · shadcn/ui · TanStack Table 9.3.1 · Recharts 3.11.3 · Vite

---

## Directory Structure (`resources/js/`)

```text
resources/js/
├── app.tsx                     (Inertia 3 + React 19 entry point)
├── config/
│   └── navigation.ts           (Centralized permission-aware navigation registry)
├── i18n/
│   └── messages.ts             (Structured dot-notation EN/AR translation catalog)
├── lib/
│   ├── i18n.ts                 (useLocale hook, RTL sync, number/date formatting)
│   └── utils.ts                (cn Tailwind class merge utility)
├── components/
│   ├── ui/                     (Editable shadcn/ui primitives + Textarea, Switch, Table)
│   ├── shared/                 (PageHeader, StatCard, StatusBadge, ChartCard, LtrText, ThemeToggle)
│   ├── forms/                  (FormField, FileUpload)
│   ├── tables/                 (DataTable powered by TanStack Table)
│   └── feedback/               (EmptyState, ErrorState, ConfirmDialog, LoadingStates, NotificationDropdown)
├── layouts/
│   ├── app/                    (AppSidebarLayout, AppHeaderLayout)
│   ├── workspace-layout.tsx    (Shared workspace shell)
│   ├── administration/         (AdministrationLayout)
│   ├── teacher/                (TeacherLayout)
│   ├── student/                (StudentLayout)
│   ├── parent/                 (ParentLayout)
│   ├── staff/                  (StaffLayout)
│   ├── auth/                   (Auth layouts)
│   └── settings/               (Settings layout)
├── pages/                      (Inertia page components: auth/, dashboard.tsx, admin/users/, admin/roles/, settings/)
├── hooks/                      (useAppearance, useCurrentUrl, useFlashToast, useMobile, etc.)
└── types/                      (Strict TypeScript interfaces)
```

## Core Rules
- Prefer Inertia page props over external client state stores (no Redux/Zustand).
- Keep UI logic cleanly separated from Laravel business rules; backend validation and policies remain authoritative.
- Use strict TypeScript with zero `any` escape hatches; all shared UI uses translation keys and logical RTL/LTR CSS properties.
