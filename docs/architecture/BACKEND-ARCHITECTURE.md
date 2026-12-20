# Backend Architecture — Modular Monolith

**Project:** School Management System & LMS  
**Architecture Style:** Modular Monolith (Single Laravel 13 Application)  
**Deployment Model:** Independent single-school installation per school (not multi-tenant; optional multi-branch within a school)

---

## 1. Architectural Vision & Goals

The backend is structured as a **Modular Monolith** inside a single Laravel 13 codebase:
- **Logical module isolation** without microservice deployment or network overhead.
- **High maintainability** via thin controllers, explicit use-case Actions, focused Services, and strict static analysis (Larastan Level 7).
- **Single-school independence:** Each school receives its own application instance, database, and storage configuration; optional modules (e.g., Finance, Multi-Branch) can be enabled per installation without modifying core business logic.
- **Bilingual first-class support:** Arabic (`ar`, RTL) and English (`en`, LTR) supported from the Shared foundation (`App\Shared\Enums\Locale`).

---

## 2. Architectural Layers

| Layer | Responsibility | Examples |
|---|---|---|
| **1. Presentation Layer** | Renders UI via Inertia.js 3 + React 19 + TypeScript + Tailwind CSS 4 + shadcn/ui. | `resources/js/pages/*`, `resources/js/components/*` |
| **2. HTTP Layer** | Receives HTTP requests, enforces middleware/auth/rate-limiting, validates input via Form Requests, returns Inertia/JSON/Redirect responses. | `routes/*`, `Controllers`, `FormRequests`, `Middleware` |
| **3. Application Layer** | Orchestrates specific user/system use cases, coordinates database transactions, dispatches domain events and background jobs. | `Actions` (e.g., `CreateStudentAction`), `Jobs`, `Commands` |
| **4. Business Logic Layer** | Encapsulates reusable or multi-step domain rules, calculations, and invariants; throws domain `ApplicationException` subclasses. | `Services`, `Enums`, `Policies`, `Exceptions` |
| **5. Infrastructure Layer** | Integrates with MySQL, Redis, Horizon, Filesystem (Local / Cloudflare R2), Mailpit/SMTP, and Logging channels. | `CoreServiceProvider`, `SystemHealthService`, `config/*` |
| **6. Persistence Layer** | Maps relational entities, relationships, scopes, and casts to MySQL via Eloquent ORM. | `Models`, `database/migrations/*`, `Factories` |

---

## 3. Request Lifecycle

```text
Browser / Client
       │
       ▼
  Laravel Route  (routes/web.php, future module routes, /api/v1/*)
       │
       ▼
   Middleware    (Auth, Inertia, Appearance, future RBAC / Locale)
       │
       ▼
   Controller    (Thin coordinator — zero business logic)
       │
       ▼
  Form Request   (Input validation & basic authorization)
       │
       ▼
 Action / Service (Use-case orchestration, DB::transaction, domain rules)
       │
       ▼
Eloquent / MySQL (Persistence, relationships, constraints)
       │
       ▼
Inertia / JSON   (Typed response back to React UI or API consumer)
```

---

## 4. Non-Negotiable Architectural Rules

1. **Thin Controllers:** Controllers accept requests, invoke Form Requests, delegate to an Action or Service, and return a response. Never place multi-step business logic or raw complex queries in controllers.
2. **Actions for Use Cases:** Each discrete write operation or workflow maps to a single-responsibility Action class (e.g., `PublishHomeworkAction`).
3. **Services for Reusable/Complex Domain Logic:** Use Services when logic spans multiple operations or requires interface-backed DI (e.g., `HealthChecker` → `SystemHealthService`).
4. **No Blanket Repositories:** Do not wrap every Eloquent Model in a generic `RepositoryInterface` by default. Eloquent models, query scopes, and dedicated query classes are preferred unless a concrete abstraction need exists.
5. **Selective DTOs:** Introduce readonly Data/DTO classes only when passing structured multi-field payloads across boundaries (e.g., `HealthCheckResult`).
6. **Policies for Authorization:** All resource authorization (Phase 03+) lives in Laravel Policies and Gates.
7. **Approved Product Terminology:** Always use `Subject` (not Course), `Homework` (not Assignment), `FloorSupervisor` (مشرف الدور), `ParentSummons` (استدعاء ولي الأمر), and `StudentClassCard` (بطاقة الفصل).
