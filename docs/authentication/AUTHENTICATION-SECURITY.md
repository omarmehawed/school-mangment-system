# Authentication Security & Audit Controls

**Project:** School Management System & LMS

---

## 1. Implemented Security Controls

- **Rate Limiting:** `login` (5/min per identifier+IP), `two-factor` (5/min), `passkeys` (10/min).
- **Password Hashing:** Bcrypt (`BCRYPT_ROUNDS=12`) via Laravel `hashed` cast; plaintext passwords are never stored, displayed, or logged.
- **Account Status Enforcement:** `suspended`, `disabled`, `archived`, and `pending_activation` accounts are blocked at login AND terminated mid-session by `EnsureAccountIsActive`.
- **Session Revocation:** Suspending, disabling, or archiving a user automatically revokes all active database sessions and rotates `remember_token` (`SessionManagementService`).
- **Initial Admin CLI (`php artisan school:admin:create`):** CLI-only, no hardcoded passwords, blocks duplicate active School Administrators unless `--force-additional` is explicitly passed.
- **Privilege Escalation Prevention (`RoleGovernanceService`):**
  - Only a `School Administrator` may assign `School Administrator`.
  - Non-admin delegates cannot assign roles or permissions they do not hold.
  - The last active `School Administrator` cannot be suspended, disabled, archived, or stripped of the role.
  - System/protected roles cannot be deleted; `School Administrator` permissions cannot be stripped.

## 2. Authentication Audit Log (`authentication_logs`)

Records `login_succeeded`, `login_failed`, `login_blocked_status`, `logout`, `password_reset_requested`, `password_reset_completed`, `password_changed`, `account_created`, `account_activated`, `account_suspended`, `account_disabled`, `account_archived`, `session_revoked`, `roles_updated`, `permissions_updated`, and `admin_created`.

`AuthenticationLogService` automatically strips any `password`, `token`, `secret`, or `recovery_code` keys from metadata. Recommended retention: 180–365 days with scheduled pruning in production.
