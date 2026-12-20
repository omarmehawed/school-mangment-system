# PHASE 02 — Initial Project Audit

**Project:** School Management System & LMS  
**Audit Date:** 2026-12-20  
**Scope:** Pre-Phase 02 baseline audit of Phase 01.01 and Phase 01.02 deliverables

---

## 1. Existing Architecture

The application is currently a freshly scaffolded **Laravel 13.48.0** monolith using the official **React Starter Kit** with Inertia.js 3, Laravel Fortify authentication scaffolding, and Wayfinder typed routes.

- **Bootstrap (`bootstrap/app.php`):** Uses Laravel 13 fluent configuration (`Application::configure()`), registering `routes/web.php`, `routes/console.php`, `/up` health endpoint, `HandleAppearance`, `HandleInertiaRequests`, and `AddLinkHeadersForPreloadedAssets` middleware, plus JSON exception rendering for `api/*` and JSON requests.
- **Providers (`bootstrap/providers.php`):** `AppServiceProvider`, `FortifyServiceProvider`.
- **Current `app/` layout:** Standard flat starter kit layout (`Actions/Fortify`, `Concerns`, `Console/Commands`, `Http/Controllers/Settings`, `Http/Middleware`, `Http/Requests/Settings`, `Models/User`, `Providers`). No Modular Monolith directories (`Modules/Core`, `Shared`) exist yet.
- **Frontend (`resources/`):** React `19.3.1`, TypeScript `5.9.3`, Inertia.js `3.12.0`, Tailwind CSS `4.3.5`, Vite+ (`8.3.8001` / `1.8.0`), shadcn/ui (`components.json`, `new-york` style, `lucide-react` `0.475.0`).

---

## 2. Existing Dependencies

### Backend (Composer)
- **Production:** `laravel/framework` `13.48.0`, `inertiajs/inertia-laravel` `3.8.0`, `laravel/fortify` `1.45.0`, `laravel/wayfinder` `0.1.23`, `laravel/tinker` `3.2.0`, `laravel/chisel` `0.1.1`.
- **Development:** `pestphp/pest` `5.4.0`, `pestphp/pest-plugin-laravel` `5.0.1`, `larastan/larastan` `3.16.0` (configured at PHPStan Level 7), `laravel/pint` `1.33.0`, `laravel/pail` `1.3.0`, `laravel/pao` `1.1.6`, `fakerphp/faker` `1.24.1`, `mockery/mockery` `1.6.15`, `nunomaduro/collision` `8.9.6`.
- **Docker / Sail:** Zero Docker files and `laravel/sail` removed in Phase 01.02.
- **Missing Approved Stack Dependency:** `laravel/horizon` (for Redis queue monitoring) — to be installed in Phase 02.09.

### Frontend (npm)
- 236 packages installed; TypeScript (`tsc --noEmit`) and production build (`vp build`) pass cleanly.

---

## 3. Existing Configuration

| Area | Current State | Assessment |
|---|---|---|
| **Database (`config/database.php`)** | Connected to native MySQL `8.4.13` (`127.0.0.1:3306`), database `school_management_dev` (`utf8mb4` / `utf8mb4_0900_ai_ci`, `InnoDB`). | Healthy. MySQL 8.4.13 LTS is Ubuntu 26.04's official LTS release. |
| **Redis (`config/database.php`, `cache.php`, `queue.php`)** | Native Redis `8.0.5` (`127.0.0.1:6379`) via `phpredis 6.2.0`; `.env` uses `redis` for cache, sessions, and queues. | Healthy. Needs Horizon installation and live cache/job verification. |
| **Filesystems (`config/filesystems.php`)** | `local` (`storage/app/private`), `public` (`storage/app/public`), `s3`. | Good separation; needs explicit `temporary` disk and credential-free `r2` disk template. |
| **Logging (`config/logging.php`)** | Standard Laravel channels (`stack`, `single`, `daily`, etc.). | Needs dedicated operational channels (`health`, `queue`, `integration`) and redaction standards. |
| **Mail (`config/mail.php`)** | `.env` configured for native Mailpit (`127.0.0.1:1025`). | Needs controlled test email delivery verification. |
| **Testing (`phpunit.xml`)** | `Unit` and `Feature` suites using SQLite `:memory:`. | Needs `Integration` suite and documented `school_management_test` MySQL separation. |
| **Static Analysis (`phpstan.neon`)** | Larastan Level 7 scanning `app/`, `bootstrap/app.php`, `config/`, `database/`, `routes/`. | Strong baseline; all Phase 02 code must satisfy Level 7. |

---

## 4. Existing Migration Files

All 5 migrations are untouched framework/starter-kit defaults; `school_management_dev` currently contains **0 tables**:

1. `0001_01_01_000000_create_users_table.php` (Laravel default)
2. `0001_01_01_000001_create_cache_table.php` (Laravel default)
3. `0001_01_01_000002_create_jobs_table.php` (Laravel default)
4. `2024_01_01_000000_create_passkeys_table.php` (Starter Kit / Passkeys)
5. `2025_08_14_170933_add_two_factor_columns_to_users_table.php` (Starter Kit / Fortify)

---

## 5. Existing Issues & Constraints Identified

1. **No Modular Monolith Structure Yet:** `app/Modules/Core` and `app/Shared` are not yet established.
2. **Horizon Not Installed:** Redis queue monitoring via Laravel Horizon is pending installation and access-gate hardening.
3. **No Dedicated Health Check Command:** `php artisan app:health-check` does not exist yet.
4. **MySQL Test Database Grants:** `school_dev@127.0.0.1` currently has grants only on `school_management_dev.*`; creating `school_management_test` requires a one-time `sudo mysql` grant by the system administrator (Unit/Feature tests remain isolated on SQLite `:memory:` per Option A).
5. **No Dedicated Operational Log Channels or Shared Exception Hierarchy:** Standard Laravel exceptions/logs are in place, but domain-level `ApplicationException` types and structured channels (`health`, `queue`, `integration`) are not yet configured.

---

## 6. Recommended Architecture Changes (Phase 02 Scope)

1. Introduce `app/Modules/Core/` and `app/Shared/` strictly for genuine foundation needs (Core provider, health service, shared exceptions, `Locale` enum, `StoragePaths` support) without moving or breaking Starter Kit files.
2. Install and configure `laravel/horizon` with local-only default gate protection.
3. Add `temporary` and `r2` (Cloudflare R2 template) disks to `config/filesystems.php` and `health`/`queue`/`integration` channels to `config/logging.php`.
4. Implement `php artisan app:health-check` and baseline Pest tests (including `tests/Integration/`).
5. Publish the complete Phase 02 architecture and engineering standards documentation suite under `docs/architecture/` and `docs/standards/`.
