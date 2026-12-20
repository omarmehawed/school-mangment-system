# Configuration Management Standards

**Project:** School Management System & LMS

---

## 1. Core Principles

1. **Never Call `env()` Outside `config/*.php`:** All application code must read configuration via `config('key')` or `Config::get('key')` so `php artisan config:cache` works safely in production.
2. **Never Commit `.env`:** `.env` is ignored by Git; `.env.example` is the canonical, credential-free template documenting every required variable.
3. **Strict Boundary Between Infrastructure & School Settings:**
   - **Infrastructure Config (`.env` + `config/*.php`):** App key, DB host/credentials, Redis, Horizon prefix, Mail transport, Cloudflare R2 credentials, log levels.
   - **School Business Config (Future DB-backed settings module):** School name/branding, logo, branches, grading scales, attendance policies, enabled optional modules.

---

## 2. Environment Separation

| Environment | `APP_ENV` | `APP_DEBUG` | Database | Cache / Queue / Session | Mail | Horizon Gate |
|---|---|---|---|---|---|---|
| **Local** | `local` | `true` | `school_management_dev` (MySQL) | Native Redis (`phpredis`) | Mailpit (`127.0.0.1:1025`) | Allowed locally |
| **Testing** | `testing` | `true` | SQLite `:memory:` (Unit/Feature) or `school_management_test` (MySQL Integration) | `array` / `sync` | `array` | Denied by default |
| **Staging** | `staging` | `false` | Isolated staging MySQL DB | Dedicated Redis DB/prefix | Sandbox SMTP | Restricted (Phase 03 RBAC) |
| **Production** | `production` | `false` | Dedicated school MySQL DB | Dedicated Redis + Horizon | Production transactional SMTP | Strictly restricted (Phase 03 RBAC) |

---

## 3. Required `.env.example` Categories

`.env.example` is organized into:
1. Application (`APP_NAME`, `APP_ENV`, `APP_KEY`, `APP_DEBUG`, `APP_URL`, `APP_LOCALE`)
2. Logging (`LOG_CHANNEL`, `LOG_STACK`, `LOG_LEVEL`)
3. Database (`DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`)
4. Redis, Cache, Session & Queue (`REDIS_*`, `CACHE_STORE`, `SESSION_DRIVER`, `QUEUE_CONNECTION`)
5. Mail (`MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_FROM_*`)
6. Filesystem & Production Cloudflare R2 (`FILESYSTEM_DISK`, `CLOUDFLARE_R2_*`)
7. Horizon (`HORIZON_PREFIX`)
