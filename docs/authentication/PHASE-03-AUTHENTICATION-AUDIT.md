# PHASE 03 — Authentication Audit

**Project:** School Management System & LMS  
**Audit Date:** 2026-12-20  
**Scope:** Pre-Phase 03 audit of the Laravel 13 Official React Starter Kit authentication stack

---

## 1. Existing Authentication Stack

| Component | Current Implementation | Phase 03 Action |
|---|---|---|
| **Backend Auth** | Laravel Fortify `1.45.0` (`config/fortify.php`, `app/Providers/FortifyServiceProvider.php`) | Preserve Fortify; customize `Fortify::authenticateUsing()` for username/email login + account status checks; disable public registration by default. |
| **User Model** | `app/Models/User.php` (`MustVerifyEmail`, `PasskeyUser`, `TwoFactorAuthenticatable`, no `HasTeams`) | Extend with `HasRoles` (Spatie), additive identity columns, `AccountStatus` enum cast, `Locale` cast, and nullable-email verification handling. |
| **Users Migration** | `0001_01_01_000000_create_users_table.php` (`id`, `name`, `email` unique NOT NULL, `email_verified_at`, `password`, `remember_token`, `timestamps`) + `password_reset_tokens` + `sessions` | Preserve existing migrations untouched; add new additive migration for `username`, nullable `email`, `status`, `phone`, `preferred_locale`, `last_login_at`, `password_changed_at`, `must_change_password`. |
| **Public Registration** | Enabled via `Features::registration()` in `config/fortify.php` | Disable by default (`FORTIFY_REGISTRATION_ENABLED=false`) while preserving Starter Kit code. |
| **Rate Limiting** | `login` (5/min per identifier+IP), `two-factor` (5/min), `passkeys` (10/min) | Preserve and align key with username/email login identifier. |
| **Sessions** | `sessions` table exists; `.env` currently uses `SESSION_DRIVER=redis` | Support active session listing & revocation cleanly (database-backed session enumeration when `SESSION_DRIVER=database`, plus session invalidation/revocation support). |
| **Frontend Auth Pages** | `resources/js/pages/auth/{login,register,forgot-password,reset-password,confirm-password,two-factor-challenge,verify-email}.tsx` | Enhance with Arabic/English bilingual support, RTL/LTR switching, username-or-email login, and add dedicated `change-password`, `account-disabled`, `account-pending`, and `access-denied` pages. |
| **Authorization** | None installed yet | Install `spatie/laravel-permission 8.x` (no `HasTeams` conflict on `User`). |

---

## 2. Key Architectural Decisions From Audit

1. **Single Auth Backend:** Keep Laravel Fortify as the sole authentication engine — do not build a parallel login controller.
2. **Additive Schema Evolution:** Never alter existing migration files or drop tables; apply additive migrations on top of Starter Kit migrations.
3. **Zero `HasTeams` Conflict:** `App\Models\User` does not use any `HasTeams` trait, so `Spatie\Permission\Traits\HasRoles` integrates cleanly.
4. **Accounts Without Email:** `email` becomes nullable (preserving unique constraint on non-null emails in MySQL) and `User::hasVerifiedEmail()` returns `true` when `email === null` so non-email accounts (e.g., young students) can authenticate without being blocked by `verified`.
