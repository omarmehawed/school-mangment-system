# User & Role Management Specification

**Project:** School Management System & LMS

---

## 1. User Management (`/admin/users`)

- **Dashboard Statistics:** Total, Active, Pending Activation, Suspended, Disabled, and Recently Created (7 days).
- **Search & Filters:** Name/username/email search, role filter, status filter, created date range, last login filter (`active_30d`, `never`), server-side pagination (15/page).
- **Operations:** Create, View, Edit, Activate, Suspend, Disable, Archive, Reactivate, Assign/Remove Multiple Roles & Direct Permissions, Revoke Single/All Active Sessions, Initiate Password Reset (force password change + optional session revocation + reset link when email exists).
- **UI:** Bilingual English/Arabic with RTL/LTR support (`resources/js/pages/admin/users/{index,create,edit,show}.tsx`).

## 2. Role & Permission Management (`/admin/roles`)

- **List:** Shows system/protected/custom badges, scope, user count, permission count, and active status.
- **Operations:** Create Custom Role (bilingual EN/AR names & descriptions), Edit Role, Duplicate Role (clones permissions), Interactive Module-Grouped Permission Matrix, Delete Unused Custom Role.
- **UI:** Bilingual English/Arabic with RTL/LTR support (`resources/js/pages/admin/roles/{index,create,edit,show}.tsx`).
