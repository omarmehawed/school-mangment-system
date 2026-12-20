# Error Handling & Logging Standards

**Project:** School Management System & LMS

---

## 1. Exception Hierarchy (`App\Shared\Exceptions`)

All custom application exceptions inherit from `ApplicationException`:

| Exception Class | HTTP Status | Default Error Code | Usage |
|---|---:|---|---|
| `BusinessRuleViolationException` | `422` | `BUSINESS_RULE_VIOLATION` | Domain rule violations (e.g., invalid state transitions, conflicting rules). |
| `InvalidOperationException` | `409` | `INVALID_OPERATION` | Operations disallowed in the entity's current lifecycle state. |
| `ExternalIntegrationException` | `502` | `EXTERNAL_INTEGRATION_FAILURE` | Upstream storage, mail, or external service failures. |

Standard Laravel exceptions continue to handle validation (`ValidationException` → 422), missing models (`ModelNotFoundException` → 404), and authorization (`AuthorizationException` → 403).

---

## 2. Error Response Consistency (`bootstrap/app.php`)

- **API / JSON Requests (`api/*` or `Accept: application/json`):** `ApplicationException` instances automatically render as structured JSON:
  ```json
  {
    "error": "BUSINESS_RULE_VIOLATION",
    "message": "Human-readable explanation"
  }
  ```
- **Web / Inertia Requests:** Handled natively by Laravel + Inertia so form validation errors, redirects, and error pages follow official starter kit conventions.

---

## 3. Logging Channels (`config/logging.php`)

| Channel | Driver | File | Retention | Purpose |
|---|---|---|---|---|
| `stack` / `single` / `daily` | Laravel default | `storage/logs/laravel.log` | 14 days (daily) | General application errors and warnings. |
| `health` | `daily` | `storage/logs/health.log` | 14 days | System diagnostics and health check events. |
| `queue` | `daily` | `storage/logs/queue.log` | 14 days | Background job execution and failure diagnostics. |
| `integration` | `daily` | `storage/logs/integration.log` | 14 days | External integration failures (R2, SMTP, webhooks). |

---

## 4. Mandatory Log Security & Redaction

**NEVER** write any of the following to logs or exception context arrays:
- Passwords, password hashes, or session cookies
- API keys, OAuth/Bearer tokens, or Cloudflare R2 secrets
- Sensitive financial account details or payment credentials
- Private student documents, national IDs, or medical records
