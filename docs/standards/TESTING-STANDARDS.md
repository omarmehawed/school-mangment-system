# Testing & Code Quality Standards

**Project:** School Management System & LMS  
**Tools:** Pest 5.4 · PHPUnit · Laravel Pint 1.33 · Larastan / PHPStan Level 7 · TypeScript (`tsc --noEmit`)

---

## 1. Test Organization (`tests/` & `phpunit.xml`)

```text
tests/
├── Unit/           (Pure logic, Enums, Exceptions, isolated helpers — no DB)
├── Feature/        (HTTP/Inertia routes, Artisan commands, Starter Kit auth — SQLite :memory:)
└── Integration/    (Infrastructure contracts: DB, Cache, Storage, Queue, Horizon gate)
```

- `tests/Pest.php` binds `Tests\TestCase` + `RefreshDatabase` to `Feature/`, and `Tests\TestCase` (without destructive refresh) to `Integration/`.

---

## 2. Database Isolation Policy (Option A)

- **Never** run tests against `school_management_dev`.
- `phpunit.xml` defaults `Unit/` and `Feature/` tests to fast isolated `sqlite` `:memory:`, `CACHE_STORE=array`, `QUEUE_CONNECTION=sync`, `MAIL_MAILER=array`.
- **Dedicated MySQL Test Database (`school_management_test`):** When running MySQL-specific integration tests, create a separate `school_management_test` database via privileged MySQL once:
  ```bash
  sudo mysql -e "CREATE DATABASE IF NOT EXISTS school_management_test CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci; GRANT ALL PRIVILEGES ON school_management_test.* TO 'school_dev'@'127.0.0.1'; FLUSH PRIVILEGES;"
  ```
  Then configure `.env.testing` (git-ignored) to point `DB_DATABASE=school_management_test` without ever touching `school_management_dev`.

---

## 3. Required Quality Gate Before Merging

```bash
composer lint:check       # Laravel Pint formatting check
composer types:check      # Larastan / PHPStan Level 7 static analysis
php artisan test          # Full Pest test suite (Unit, Feature, Integration)
npm run types:check       # TypeScript strict check
npm run build             # Vite production build
php artisan app:health-check
```

---

## 4. Baseline Foundation Tests (Phase 02)

- `tests/Unit/Shared/LocaleEnumTest.php` — verifies Arabic RTL / English LTR enum behavior.
- `tests/Unit/Shared/ApplicationExceptionTest.php` — verifies shared exception status codes, error codes, and context.
- `tests/Feature/Core/HealthCheckCommandTest.php` — verifies `app:health-check` healthy pass and critical-failure non-zero exit code.
- `tests/Integration/InfrastructureFoundationTest.php` — verifies application boot, DB ping, cache write/read/delete, private/public/temporary/R2 storage configuration, queue job dispatch, and Horizon non-local access restriction.
