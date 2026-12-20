# Notification UI Foundation

**Component:** `NotificationDropdown` (`resources/js/components/feedback/notification-dropdown.tsx`) mounted in `AppSidebarHeader`.

---

## Capabilities

- Header Bell trigger with unread count badge (`1–9`, `9+`).
- Category tags prepared for future modules: `academic`, `attendance`, `homework`, `examinations`, `student_affairs`, `parent_summons`, `finance`, `announcement`.
- Client-side filter tabs: **All**, **Unread**, **Read**.
- Callbacks for `onMarkRead(id)` and `onMarkAllRead()`.
- Renders clean bilingual empty state when no backend notifications are present (no fabricated persistent notification records).
