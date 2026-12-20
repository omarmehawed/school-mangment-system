# User Account & Identity Architecture

**Project:** School Management System & LMS

---

## 1. Separation of Digital Identity vs. School Profiles

The `users` table represents **only** the digital authentication identity. Future business profiles (`Student`, `Teacher/Employee`, `Guardian`, `Admin` profiles) will link to `users.id` in later phases without overloading `users`.

## 2. Identity Schema (`users` Additive Extensions)

| Column | Type | Policy |
|---|---|---|
| `username` | `string(100)` UNIQUE | Required, lowercase, primary login identifier. |
| `email` | `string(255)` NULLABLE UNIQUE | Optional (supports students without email); unique when provided. |
| `status` | `string(32)` INDEX | Backed by `App\Modules\Auth\Enums\AccountStatus` (`pending_activation`, `active`, `suspended`, `disabled`, `archived`). |
| `phone` | `string(30)` NULLABLE | Optional contact number. |
| `preferred_locale` | `string(5)` | Backed by `App\Shared\Enums\Locale` (`en` / `ar`). |
| `last_login_at` | `timestamp` NULLABLE | Updated on every successful login. |
| `password_changed_at` | `timestamp` NULLABLE | Updated on creation, self-change, or password reset. |
| `must_change_password` | `boolean` | Forces password update on next login via `EnsurePasswordChanged`. |

## 3. Multi-Role Identity

No single `account_type` column is used. Any user may simultaneously hold multiple roles (e.g., `Teacher` + `Floor Supervisor`) via Spatie `HasRoles`.
