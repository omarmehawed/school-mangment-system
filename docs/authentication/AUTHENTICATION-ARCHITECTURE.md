# Authentication Architecture

**Project:** School Management System & LMS  
**Backend Engine:** Laravel Fortify `1.45.0` (single authentication backend — no parallel login controller)

---

## 1. Authentication Flow

1. User submits **username or email** + password via `/login` (`resources/js/pages/auth/login.tsx`).
2. Fortify rate limiter (`login`, 5 attempts/min per identifier + IP) evaluates throttling.
3. `Fortify::authenticateUsing()` in `app/Providers/FortifyServiceProvider.php`:
   - Resolves `User` by case-insensitive `username` OR `email`.
   - Verifies hashed password via `Hash::check()`.
   - Validates `AccountStatus::canAuthenticate()` (`active` only).
   - Records `login_succeeded`, `login_failed`, or `login_blocked_status` in `authentication_logs`.
   - Updates `users.last_login_at`.
4. Post-authentication middleware (`bootstrap/app.php`):
   - `ApplyUserLocale`: applies `preferred_locale` (`en`/`ar`, LTR/RTL).
   - `EnsureAccountIsActive`: immediately logs out and redirects accounts suspended/disabled/pending mid-session.
   - `EnsurePasswordChanged`: enforces `/password/force-change` when `must_change_password = true`.
5. `Logout` and `PasswordReset` events are captured by `AuthModuleServiceProvider` to record audit events and clear `must_change_password`.

## 2. Public Registration Policy

Public self-registration is **disabled by default** in `config/fortify.php` (`FORTIFY_REGISTRATION_ENABLED=false`). Accounts are provisioned by authorized school staff via `/admin/users` or via `php artisan school:admin:create`.
