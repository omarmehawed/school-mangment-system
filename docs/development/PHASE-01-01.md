# PHASE 01.01 — Native Local Development Environment Documentation

**Project:** School Management System & LMS  
**Phase:** 01.01 — Native Local Development Environment Setup  
**Runtime Model:** 100% Native Ubuntu Linux (No Docker / No Containers)  
**Last Verified:** 2026-12-20

---

## 1. Development Environment Overview

This project runs natively on Ubuntu Linux without Docker, Docker Compose, or Laravel Sail. All runtimes, databases, caching/queue brokers, and email testing services are installed directly on the host OS and managed via `systemd`.

```text
NATIVE LOCAL ENVIRONMENT (Ubuntu 26.04.1 LTS)
├── PHP 8.5.4 CLI + Composer 2.9.5
├── Node.js v24.15.0 (NVM 0.40.1) + npm 11.12.1
├── MySQL 8.4.13 LTS (mysql.service — 127.0.0.1:3306)
├── Redis 8.0.5 (redis-server.service — 127.0.0.1:6379, [::1]:6379)
└── Mailpit v1.35.1 (user mailpit.service — 127.0.0.1:1025 SMTP, 127.0.0.1:8025 Web UI)
```

All services are bound strictly to localhost (`127.0.0.1` / `::1`) with zero public network exposure.

---

## 2. Ubuntu Version

| Property | Value |
|---|---|
| Operating System | Ubuntu 26.04.1 LTS (`resolute`) |
| Kernel | `7.0.0-48-generic` (`PREEMPT_DYNAMIC`) |
| Architecture | `x86_64` |
| Total RAM | 14 GiB (4.0 GiB Swap) |
| Workspace Filesystem | `/dev/nvme0n1p5` mounted at `/mnt/105` (`fuseblk` / NTFS, ~19 GiB free) |
| Root Filesystem | `/dev/nvme0n1p6` mounted at `/` (~11 GiB free) |
| Development User | `omar` (`uid=1000`, member of `sudo`) |

---

## 3. Installed PHP Version

- **Version:** `PHP 8.5.4 (cli)` (NTS)
- **Binary:** `/usr/bin/php` (`/usr/bin/php8.5`)
- **CLI Configuration:** `/etc/php/8.5/cli/php.ini`
- **Additional INI Directory:** `/etc/php/8.5/cli/conf.d/`
- **CLI Defaults:** `memory_limit = -1`, `max_execution_time = 0`, `date.timezone = UTC`, `upload_max_filesize = 2M`, `post_max_size = 8M`
- **Compatibility:** Compatible with Laravel 13.

---

## 4. Installed Composer Version

- **Version:** `Composer 2.9.5` (2026-01-29)
- **Binary:** `/usr/bin/composer`
- **PHP Runtime:** `/usr/bin/php8.5` (PHP 8.5.4)
- **Compatibility:** Compatible with Laravel 13 and PHP 8.5.

---

## 5. Installed Node.js Version

- **Version:** `v24.15.0` (`lts/krypton`, active LTS)
- **Version Manager:** NVM `0.40.1` (`~/.nvm`)
- **Binary:** `/home/omar/.nvm/versions/node/v24.15.0/bin/node`
- **Compatibility:** Fully compatible with React 19, TypeScript, Inertia.js 3, Vite, and Tailwind CSS 4.

---

## 6. Installed npm Version

- **Version:** `11.12.1`
- **Binary:** `/home/omar/.nvm/versions/node/v24.15.0/bin/npm`

---

## 7. Installed MySQL Version

- **Version:** `MySQL 8.4.13-0ubuntu0.26.04.1` (Community Server, Official Ubuntu 26.04 LTS package)
- **Server Binary:** `/usr/sbin/mysqld`
- **Client Binary:** `/usr/bin/mysql`
- **Version Compatibility Note:** The target stack lists MySQL 9.7 LTS subject to official package availability and compatibility. Ubuntu 26.04's official apt repositories (`resolute`, `resolute-updates`, `resolute-security`) ship **MySQL 8.4 LTS** (`8.4.13`). MySQL 9.7 LTS is not available in the official Ubuntu 26.04 repositories. Per Phase 01.01 policy (reuse existing compatible official packages, avoid unverified packages), the existing native **MySQL 8.4.13 LTS** installation is retained and is fully compatible with Laravel 13.

---

## 8. Installed Redis Version

- **Server Version:** `Redis server v=8.0.5` (`/usr/bin/redis-server`)
- **CLI Version:** `redis-cli 8.0.5` (`/usr/bin/redis-cli`)
- **PHP Extension:** `phpredis 6.2.0` (`25-redis.ini`)
- **Compatibility:** Matches approved Redis 8.x baseline; ready for Laravel Cache, Queues, Horizon, Sessions, and Rate Limiting.

---

## 9. Mailpit Installation

- **Version:** `mailpit v1.35.1` (compiled with `go1.27.5` on `linux/amd64`)
- **Binary:** `/home/omar/.local/bin/mailpit`
- **Database File:** `/home/omar/.local/share/mailpit/mailpit.db`
- **SMTP Binding:** `127.0.0.1:1025`
- **Web UI Binding:** `http://127.0.0.1:8025/`
- **Service Unit:** `/home/omar/.config/systemd/user/mailpit.service` (enabled, managed via `systemctl --user`)
- **Purpose:** Captures all local development emails safely without sending real external emails.

---

## 10. PHP Extensions

### Required Laravel 13 Extensions (15/15 Loaded)
`bcmath`, `ctype`, `curl`, `dom`, `fileinfo`, `gd`, `intl`, `mbstring`, `openssl`, `PDO`, `pdo_mysql`, `session`, `tokenizer`, `xml`, `zip`

### Image Processing & Queue Extensions
- **GD (`2.3.3`):** Loaded — FreeType, JPEG, PNG, GIF (Read/Create), WebP, BMP, XPM, XBM, TGA supported.
- **EXIF:** Loaded — supports reading image metadata/orientation for uploaded photos.
- **Redis (`6.2.0`):** Loaded — native PHP client for Redis 8.x.
- **PCNTL & POSIX:** Loaded — required for Laravel Horizon worker supervision.
- **Zend OPcache & Sodium:** Loaded.
- **Imagick (`php8.5-imagick`):** Not currently installed (optional per Phase 01.01; `php8.5-imagick 3.8.0-3ubuntu1` and `imagemagick 8:7.1.2.18` are available via Ubuntu `universe` apt repository if a future package requires Imagick).

---

## 11. MySQL Configuration

- **Service:** `mysql.service` (`enabled`, `active (running)`)
- **Bind Address:** `127.0.0.1` (ports `3306` and X-protocol `33060` bound strictly to localhost)
- **Storage Engine:** `InnoDB` (default, transactional, foreign key support)
- **Character Set / Collation:** `utf8mb4` / `utf8mb4_0900_ai_ci` (full Arabic, English, and Unicode support)
- **Data Directory:** `/var/lib/mysql/` (native persistent storage)
- **Development Database:** `school_management_dev` (empty, 0 tables, `utf8mb4` / `utf8mb4_0900_ai_ci`)
- **Development User:** `school_dev@127.0.0.1` with `ALL PRIVILEGES` scoped exclusively to `school_management_dev.*`
- **Client Auth:** Local credentials stored privately in `~/.my.cnf` (`0600`, never committed to version control).

---

## 12. Redis Configuration

- **Service:** `redis-server.service` (`enabled`, `active (running)`)
- **Bind:** `127.0.0.1 -::1` (port `6379`, localhost-only)
- **Protected Mode:** `yes`
- **Persistence:** RDB snapshots enabled (`save 3600 1 300 100 60 10000`), stored at `/var/lib/redis/dump.rdb`
- **Append-Only File (`appendonly`):** `no` (default RDB mode; can be enabled in `/etc/redis/redis.conf` if strict AOF durability is desired later).

---

## 13. Local Storage Structure

Prepared under the project root (not yet wired to Laravel's filesystem):

```text
storage/
├── public/
│   ├── school-assets/
│   └── public-images/
├── private/
│   ├── students/
│   ├── staff/
│   ├── homework/
│   ├── examinations/
│   └── finance/
└── temporary/
```

### Security & Filesystem Notes
- `storage/private/.gitignore` and `storage/temporary/.gitignore` prevent accidental commits of sensitive or temporary files.
- **Workspace Filesystem Note:** `/mnt/105` is mounted as `fuseblk` (NTFS) with `user_id=0,group_id=0,allow_other`, which does not enforce POSIX `chmod` permission bits. In local development, private files are isolated by keeping `storage/private/` completely outside the future web document root (`public/`). In production on Linux (`ext4`/`xfs`), enforce strict POSIX ownership/modes (`0750`/`0640`) and store objects in private Cloudflare R2 buckets.

---

## 14. Service Management

### System Services (require `sudo`)
```bash
# MySQL
sudo systemctl status mysql
sudo systemctl start mysql
sudo systemctl stop mysql
sudo systemctl restart mysql
sudo journalctl -u mysql -n 50 --no-pager

# Redis
sudo systemctl status redis-server
sudo systemctl start redis-server
sudo systemctl stop redis-server
sudo systemctl restart redis-server
sudo journalctl -u redis-server -n 50 --no-pager
```

### User Service (no `sudo` required)
```bash
# Mailpit
systemctl --user status mailpit
systemctl --user start mailpit
systemctl --user stop mailpit
systemctl --user restart mailpit
journalctl --user -u mailpit -n 50 --no-pager
```

---

## 15. Local Development Commands

Run from the project root:

```bash
# Full tool, extension, and storage check
./scripts/check-environment.sh

# Native services, Redis PING, Mailpit SMTP/UI, and localhost-only port check
./scripts/check-services.sh

# MySQL connectivity, InnoDB, utf8mb4, and school_management_dev check
./scripts/check-database.sh
```

Quick manual checks:
```bash
php --version && php -m
composer --version
node --version && npm --version
mysql --version
redis-server --version && redis-cli ping
mailpit version
```

---

## 16. Troubleshooting

- **MySQL connection refused:** Check `systemctl status mysql` and verify `127.0.0.1:3306` is listening (`ss -tlnp | grep 3306`).
- **MySQL access denied:** Verify `~/.my.cnf` exists with `chmod 600 ~/.my.cnf` and connects as `school_dev` to `127.0.0.1`.
- **Redis not responding:** Check `systemctl status redis-server` and test `redis-cli -h 127.0.0.1 -p 6379 ping`.
- **Mailpit Web UI or SMTP unreachable:** Check `systemctl --user status mailpit` and inspect logs via `journalctl --user -u mailpit -n 50`.
- **Node/npm not found in non-interactive shells:** Source NVM first: `source ~/.nvm/nvm.sh`.
- **Script permission denied on NTFS (`/mnt/105`):** Run via `bash scripts/check-environment.sh` (or `./scripts/...` since `fuseblk` mounts files executable).

---

## 17. Environment Variables

Reference `.env` template for **Phase 01.02** (do not commit real secrets):

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=school_management_dev
DB_USERNAME=school_dev
DB_PASSWORD=<set-locally-never-commit>

REDIS_CLIENT=phpredis
REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379

CACHE_STORE=redis
QUEUE_CONNECTION=redis
SESSION_DRIVER=redis

MAIL_MAILER=smtp
MAIL_HOST=127.0.0.1
MAIL_PORT=1025
MAIL_USERNAME=null
MAIL_PASSWORD=null
MAIL_ENCRYPTION=null

FILESYSTEM_DISK=local
```

---

## 18. Future Laravel Integration (Phase 01.02+)

- Laravel 13 will connect natively to MySQL (`127.0.0.1:3306`, `school_management_dev`), Redis (`127.0.0.1:6379`, via `phpredis`), and Mailpit (`127.0.0.1:1025`).
- Laravel Horizon will run natively on PHP 8.5 (`pcntl` and `posix` are already loaded) against Redis 8.0.5.
- Vite + React 19 + TypeScript + Inertia.js 3 + Tailwind CSS 4 will run via Node.js v24.15.0 and npm 11.12.1.
- Note: When installing Laravel in Phase 01.02, preserve `docs/`, `scripts/`, and align the `storage/` subdirectories cleanly with Laravel's `storage/app/public` and `storage/app/private` disks.

---

## 19. Future Cloudflare R2 Integration

Production deployments will use **Cloudflare R2** (S3-compatible object storage) via Laravel's `s3` filesystem driver (`league/flysystem-aws-s3-v3`):

- Separate public bucket (school branding/logos) and private bucket (student/staff documents, homework, exams, finance receipts) with signed temporary URLs for private downloads.
- No R2 credentials are created in Phase 01.01.
- Future production environment variables:
  - `FILESYSTEM_DISK=r2`
  - `CLOUDFLARE_R2_ACCESS_KEY_ID`
  - `CLOUDFLARE_R2_SECRET_ACCESS_KEY`
  - `CLOUDFLARE_R2_BUCKET`
  - `CLOUDFLARE_R2_ENDPOINT`
  - `CLOUDFLARE_R2_URL` (for public assets only)

---

## 20. Verification Results

All checks executed on 2026-12-20 from the project root:

| Verification Suite | Passed | Warnings | Failed | Result |
|---|---:|---:|---:|---|
| `scripts/check-environment.sh` | 17 | 0 | 0 | **PASS** |
| `scripts/check-services.sh` | 10 | 0 | 0 | **PASS** |
| `scripts/check-database.sh` | 6 | 0 | 0 | **PASS** |
| Storage Write Test (`storage/temporary`) | 1 | 0 | 0 | **PASS** |
| Mailpit Service Restart Persistence (`systemctl --user restart mailpit`) | 1 | 0 | 0 | **PASS** |

- **System Service Restart Note:** `mysql.service` and `redis-server.service` are both `enabled`, `active (running)`, and configured with native persistent data directories (`/var/lib/mysql/` and `/var/lib/redis/dump.rdb`). Performing an automated `sudo systemctl restart` on system-level services requires interactive `sudo` authentication and was not executed non-interactively; both services were confirmed active and healthy after startup.
