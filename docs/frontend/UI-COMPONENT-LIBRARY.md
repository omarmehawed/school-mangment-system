# Shared UI Component Library

**Foundation:** shadcn/ui (editable source in `resources/js/components/ui/`) + Lucide React icons

---

## Component Inventory

- **UI Primitives (`components/ui/`):** `Alert`, `Avatar`, `Badge`, `Breadcrumb`, `Button`, `Card`, `Checkbox`, `Collapsible`, `Dialog`, `DropdownMenu`, `Input`, `InputOTP`, `Label`, `NavigationMenu`, `Select`, `Separator`, `Sheet`, `Sidebar`, `Skeleton`, `Sonner` (Toasts), `Spinner`, `Switch`, `Table`, `Textarea`, `Toggle`, `ToggleGroup`, `Tooltip`.
- **Shared Display (`components/shared/`):** `PageHeader`, `StatCard`, `StatusBadge`, `ChartCard`, `LtrText`, `ThemeToggle`.
- **Forms (`components/forms/`):** `FormDialog` (standard create/edit modal with sticky header/footer, scrollable body, submitting lock, and dirty-form confirmation), `FormField`, `FileUpload`, `PasswordInput`, `InputError`.
- **Hooks (`hooks/`):** `useResourceDialog` (`closed | create | edit(item)` modal state helper), `useBreadcrumbs`.
- **Tables (`components/tables/`):** `DataTable` (TanStack Table v9).
- **Feedback & Notifications (`components/feedback/`):** `EmptyState`, `ErrorState`, `ConfirmDialog`, `PageLoader`, `TableSkeleton`, `NotificationDropdown`.
