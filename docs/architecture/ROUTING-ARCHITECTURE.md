# Backend Routing Architecture

**Project:** School Management System & LMS  
**Bootstrap Entry:** `bootstrap/app.php`

---

## 1. Route Categories

| Category | File / Location | Middleware Group | Purpose |
|---|---|---|---|
| **Web / Inertia Routes** | `routes/web.php`, `routes/settings.php` | `web` (+ `auth`, `verified`) | Primary Laravel + Inertia.js 3 React pages. |
| **Health Endpoint** | Built-in `/up` (`bootstrap/app.php`) | Default | Lightweight framework liveness probe. |
| **Console Commands** | `routes/console.php` & `app/Console/Commands/` | CLI | Artisan commands including `app:health-check`. |
| **Horizon Dashboard** | `/horizon` (registered by `laravel/horizon`) | `web`, Horizon `Authenticate` gate | Queue monitoring (local only until Phase 03 RBAC). |
| **Future Module Routes** | `app/Modules/<Module>/Routes/web.php` | `web`, `auth`, module middleware | Loaded cleanly by each module's ServiceProvider. |
| **Future Versioned API** | Reserved prefix `/api/v1/` | `api`, `throttle:api` | Reserved for future mobile apps or external integrations (not created in Phase 02). |

---

## 2. Routing Standards

1. **Route Naming:** Dot-separated lowercase resource names prefixed by module/domain when applicable (e.g., `settings.profile.edit`, future `students.index`, `homework.publish`).
2. **HTTP Methods:** Follow REST semantics (`GET` read, `POST` create/action, `PUT`/`PATCH` update, `DELETE` remove).
3. **Controller Binding:** Always use tuple class references (`[ProfileController::class, 'edit']`) or invokable single-action controllers — never string-based controller paths.
4. **Route Groups:** Group by `middleware`, `prefix`, and `name` to prevent repetition and guarantee consistent auth/RBAC enforcement.
5. **Wayfinder Compatibility:** Keep route names explicit and stable so `@laravel/vite-plugin-wayfinder` generates clean TypeScript route helpers for React.
6. **Module Route Registration Pattern (Phase 04+):**
   ```php
   // Inside a future module's ServiceProvider::boot()
   $this->loadRoutesFrom(__DIR__.'/../Routes/web.php');
   ```
   This keeps `routes/web.php` clean and prevents merge conflicts as modules grow.
