# Events & Background Jobs Standards

**Project:** School Management System & LMS

---

## 1. Domain Events

- Dispatch an **Event** when a meaningful business fact has occurred and other modules may react asynchronously or optionally (e.g., future `StudentEnrolled`, `HomeworkPublished`, `ParentSummonsIssued`).
- Name events in **past tense** and keep payloads lightweight (IDs or immutable scalar values rather than heavy Eloquent graphs).
- Dispatch events **after** database transactions commit (`DB::afterCommit(...)` or `$afterCommit = true`) so listeners never observe uncommitted or rolled-back state.

---

## 2. Event Listeners

- Keep listeners focused on a single reaction.
- Implement `ShouldQueue` for any listener that sends emails, generates files, or calls external services so HTTP requests stay fast.

---

## 3. Background Jobs (`ShouldQueue`)

- **Naming:** Imperative verb + task + `Job` (e.g., `VerifyQueueConnectivityJob`, future `GenerateReportCardPdfJob`).
- **Queue Assignment:**
  - `high`: Time-sensitive notifications and interactive exports.
  - `default`: Standard asynchronous workflows.
  - `low`: Bulk reports, archival cleanup, and analytics aggregation.
- **Reliability Rules:**
  - Explicitly define `$tries` (default `3`), `$timeout` (default `60`s), and `$backoff` (e.g., `[10, 60, 300]`).
  - **Idempotency is mandatory:** Every job must tolerate retries without creating duplicate financial entries, duplicate enrollments, or duplicate emails.
  - Implement `failed(Throwable $exception): void` for critical jobs to log sanitized diagnostics to the `queue` channel.

---

## 4. Failed Jobs & Monitoring

- Local monitoring runs via **Laravel Horizon** (`php artisan horizon`) backed by native Redis 8.0.5.
- Inspect failed jobs via `php artisan queue:failed` and retry via `php artisan queue:retry <id>`.
- Infrastructure baseline job (`App\Modules\Core\Jobs\VerifyQueueConnectivityJob`) verified end-to-end against native Redis on 2026-12-20 (`4.10ms DONE`).
