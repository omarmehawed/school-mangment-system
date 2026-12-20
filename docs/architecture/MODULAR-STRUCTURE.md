# Modular Monolith Structure

**Project:** School Management System & LMS  
**Framework:** Laravel 13 (Native PSR-4 Autoloading — no third-party module package required)

---

## 1. Current Active Directory Layout (`app/`)

Only genuine foundation directories are created in Phase 02. Native Laravel and Starter Kit directories (`Http/`, `Models/`, `Actions/Fortify/`, `Providers/`, `Console/`) remain in place so official conventions and updates stay frictionless.

```text
app/
├── Console/
│   └── Commands/
│       └── AppHealthCheckCommand.php
├── Modules/
│   └── Core/
│       ├── Contracts/
│       │   └── HealthChecker.php
│       ├── Jobs/
│       │   └── VerifyQueueConnectivityJob.php
│       ├── Providers/
│       │   └── CoreServiceProvider.php
│       ├── Services/
│       │   └── SystemHealthService.php
│       └── Support/
│           └── HealthCheckResult.php
├── Shared/
│   ├── Enums/
│   │   └── Locale.php
│   ├── Exceptions/
│   │   ├── ApplicationException.php
│   │   ├── BusinessRuleViolationException.php
│   │   ├── ExternalIntegrationException.php
│   │   └── InvalidOperationException.php
│   └── Support/
│       └── StoragePaths.php
├── Actions/Fortify/       (Starter Kit — untouched)
├── Concerns/              (Starter Kit — untouched)
├── Http/                  (Starter Kit — untouched)
├── Models/                (Starter Kit — untouched)
└── Providers/             (AppServiceProvider, FortifyServiceProvider, HorizonServiceProvider)
```

---

## 2. Canonical Future Module Template

When business modules are implemented in Phase 04+, each module lives under `app/Modules/<ModuleName>/` and creates **only** the subdirectories it actually uses:

```text
app/Modules/<ModuleName>/
├── Actions/        (Single-use-case operations, e.g. CreateStudentAction)
├── Contracts/      (Public interfaces exposed to other modules)
├── Data/           (Readonly DTOs when structured payloads are needed)
├── Enums/          (Backed PHP enums specific to the module)
├── Events/         (Domain events broadcast when significant state changes)
├── Exceptions/     (Module-specific ApplicationException subclasses)
├── Http/
│   ├── Controllers/
│   └── Requests/
├── Jobs/           (Queued background jobs)
├── Listeners/      (Event listeners)
├── Models/         (Eloquent models owned by this module)
├── Policies/       (Authorization policies)
├── Providers/      (<ModuleName>ServiceProvider for DI bindings & routes)
├── Routes/         (web.php / api.php loaded by the module's ServiceProvider)
└── Services/       (Reusable domain services)
```

---

## 3. Dependency & Communication Rules

1. **Shared Kernel (`App\Shared\*`):** May be imported by any module. Must **never** depend on any business module.
2. **Core Module (`App\Modules\Core\*`):** Provides cross-cutting infrastructure (health checks, future school settings, audit utilities). Must **never** depend on business modules.
3. **Cross-Module Communication:**
   - **Reads / Queries:** Communicate through explicit public **Contracts** (`App\Modules\<Target>\Contracts\*`) or dedicated Actions/Services — avoid reaching directly into another module's internal tables or private services.
   - **Side Effects:** Prefer **Laravel Events & Listeners** (e.g., `StudentEnrolled` → Finance module listens to generate installment schedule when Finance is enabled) so optional modules remain decoupled.
4. **Module Registration:** Each module with bindings or routes exposes a `<ModuleName>ServiceProvider` registered in `bootstrap/providers.php`.
5. **No Third-Party Module Package:** Standard PSR-4 (`App\` → `app/`) handles `App\Modules\*` and `App\Shared\*` natively with zero external dependencies.
