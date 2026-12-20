# Cache, Queue, Horizon, Storage & Mailpit Integration

**Project:** School Management System & LMS  
**Infrastructure:** 100% Native Ubuntu Services (MySQL 8.4.13, Redis 8.0.5, Mailpit v1.35.1)

---

## 1. Redis Cache Integration

- **Driver:** `CACHE_STORE=redis` via `phpredis 6.2.0` (`REDIS_CLIENT=phpredis`) on `127.0.0.1:6379`.
- **Cache Prefix:** Derived automatically from `APP_NAME` (`school-management-system-cache-`), overrideable via `CACHE_PREFIX`.
- **Key Naming Convention:** `<module>:<entity>:<identifier>:<qualifier>` (e.g., `core:health:last-run`, future `academics:timetable:class-12`).
- **TTL Standards:**
  - Short-lived / volatile lookups: `60–300` seconds.
  - Reference / configuration lookups: `900–3600` seconds with explicit invalidation on write.
  - Never cache unencrypted secrets or private student documents.
- **Verification:** Live `Cache::store('redis')->put/get/forget` test passed (`Read='ok-redis-cache'`, `Deleted=true`, `After=NULL`).

---

## 2. Laravel Queues & Horizon

- **Queue Connection:** `QUEUE_CONNECTION=redis` (`config/queue.php`).
- **Horizon Package:** `laravel/horizon v5.52.0` (`config/horizon.php`, `app/Providers/HorizonServiceProvider.php`).
- **Configured Queues (Priority Order):** `['high', 'default', 'low']`.
- **Worker Defaults (`config/horizon.php`):**
  - `tries`: `3`
  - `backoff`: `[10, 60, 300]` seconds
  - `timeout`: `60` seconds
  - `memory`: `128` MB
  - `local.maxProcesses`: `3` | `production.maxProcesses`: `10`
- **Access Security (`HorizonServiceProvider::gate()`):**
  - Accessible in `local` environment by default.
  - **Explicitly returns `false` in all non-local environments** until Phase 03 RBAC authorizes system administrators.
- **Commands:**
  ```bash
  php artisan horizon              # Start Horizon master supervisor
  php artisan horizon:status       # Check supervisor status
  php artisan horizon:terminate    # Graceful shutdown
  php artisan queue:failed         # Inspect failed jobs
  ```
- **Verification:**
  - `VerifyQueueConnectivityJob` dispatched to Redis `default` queue and processed by `php artisan queue:work redis --queue=default --once --stop-when-empty` in `4.10ms` (`Verified Job Result='ok-from-worker'`).
  - `php artisan horizon` started and reported `Horizon is running.`, then terminated cleanly.

---

## 3. Filesystem & Storage Isolation (`config/filesystems.php`)

| Disk | Driver | Root / Target | Visibility | Purpose |
|---|---|---|---|---|
| `local` (`StoragePaths::DISK_PRIVATE`) | `local` | `storage/app/private` | Private | Sensitive school documents (students, staff, exams, finance). Never directly web-accessible. |
| `public` (`StoragePaths::DISK_PUBLIC`) | `local` | `storage/app/public` | Public | Public school branding assets (logos, public notices) exposed via `public/storage`. |
| `temporary` (`StoragePaths::DISK_TEMPORARY`) | `local` | `storage/app/private/temporary` | Private | Ephemeral exports/uploads subject to scheduled cleanup. |
| `r2` (`StoragePaths::DISK_CLOUD`) | `s3` | Cloudflare R2 (`CLOUDFLARE_R2_*`) | Private | Production object storage template (no credentials configured in local dev). |

- **Security Rules:** Sensitive files must never be written to `public`; filenames must use UUIDs/opaque keys rather than exposing student names or IDs; temporary files must be cleaned up after processing.

---

## 4. Mailpit Local Email Integration

- **Configuration:** `MAIL_MAILER=smtp`, `MAIL_HOST=127.0.0.1`, `MAIL_PORT=1025` (native user `mailpit.service`).
- **Web UI:** `http://127.0.0.1:8025/`
- **Verification:** Dispatched a controlled test email (`Subject: Phase 02 Mailpit Verification`, `To: dev-check@school-lms.local`) via `Mail::raw(...)` and confirmed receipt via `GET http://127.0.0.1:8025/api/v1/messages` (`total: 1`).
