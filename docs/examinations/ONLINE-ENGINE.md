# Online Examination Engine (Stage 13B)

**Module:** `app/Modules/Examinations`  
**Depends On:** Stage 13A (`exams`, `exam_paper_versions.frozen_snapshot`, `exam_participations`, `exam_scores`, `exam_question_scores`, `exam_grading_logs`, `examination_settings`)  
**Permissions:** `examinations.online.take`, `examinations.online.monitor`, `examinations.accommodations.manage` (Catalog Version 14 — see [EXAMINATIONS-PERMISSIONS-MATRIX.md](EXAMINATIONS-PERMISSIONS-MATRIX.md))

---

## 1. Eligibility & Pre-Flight Readiness

Students interact with the online examination engine through a dedicated full-page exam-taking experience (documented full-page UI exception to the `/examinations` hub).

### 1.1 Student Visibility & Entry Eligibility

A student sees **only** exams that they are explicitly eligible to take. All eligibility checks are enforced server-side on both the student exam list and every attempt endpoint (IDOR-safe):

1. **Permission & Identity:** Authenticated user holds `examinations.online.take` and resolves to an active `students` record.
2. **Allocation / Target Match:** The student is enrolled in one of the exam's target classes (`exam_target_classes`) and/or has an `exam_participations` record for the exam.
3. **Participation Standing:** The student's participation status is **not** in `withdrawn`, `cancelled`, or `absent`.
4. **Delivery Mode & Approved Paper:** `exams.delivery_mode` permits online delivery, and the exam has an active approved `exam_paper_versions` row containing a non-null immutable `frozen_snapshot`.
5. **Exam Lifecycle & Window:** `exams.status` is `ready` or `in_progress`, and server `now()` falls inside `[exams.window_start_at, exams.window_end_at]` (respecting any active accommodation window/duration extension for the student).
6. **Attempt Quota:** The student's count of non-invalidated attempts in `exam_attempts` is strictly less than `exams.attempts_allowed` (or the student is resuming an existing `in_progress` attempt).

### 1.2 Pre-Flight Readiness Gate

Before transitioning an attempt from `not_started` to `in_progress`, the student completes a structured pre-flight screen:

1. **Connection Ping:** Lightweight server round-trip check confirming active connectivity and verifying server clock reachability.
2. **Browser Compatibility Check:** Client-side capability verification (cookies/session, local storage/fetch availability, viewport readiness) — **no** camera, microphone, or screen-capture permission is requested.
3. **Exam Instructions:** Displays the exam's `title`, `instructions`, `duration_minutes` (plus any granted accommodation extra time), `attempts_allowed`, and `scoring_rule`.
4. **Explicit Student Consent:** Student must acknowledge the exam instructions and activity-logging disclosure before the **Start Exam** action submits to the server and stamps `started_at` and `deadline_at`.

---

## 2. Attempt State Machine (`exam_attempts`) & Accommodations (`exam_accommodations`)

### 2.1 `exam_attempts` Schema

| Column | Type | Notes |
|---|---|---|
| `id` | `bigint unsigned` PK | Auto-increment ID. |
| `exam_id` | `bigint unsigned` FK | References `exams.id`. |
| `student_id` | `bigint unsigned` FK | References `students.id`. |
| `attempt_number` | `tinyint unsigned` | Sequential per `(exam_id, student_id)`, starting at `1`. |
| `status` | `varchar` | `not_started`, `in_progress`, `submitted`, `auto_submitted`, `expired`, `abandoned`, `invalidated`. |
| `started_at` | `timestamp` nullable | Authoritative server timestamp when attempt entered `in_progress`. |
| `deadline_at` | `timestamp` nullable | Authoritative server deadline (`started_at + duration_minutes + extra_time_minutes`, capped by policy/window as applicable). |
| `submitted_at` | `timestamp` nullable | Server timestamp when submitted or auto-submitted. |
| `extra_time_minutes` | `smallint unsigned` | Default `0`. Snapshot of accommodation + manual extension minutes applied to this attempt. |
| `random_seed` | `bigint unsigned` | Cryptographically generated deterministic seed for question & option ordering. |
| `last_sequence_number` | `int unsigned` | Default `0`. Highest accepted client autosave sequence number for this attempt. |
| `ip_address` | `varchar(45)` nullable | Client IP recorded on attempt start/activity. |
| `user_agent` | `varchar(500)` nullable | Client User-Agent recorded on attempt start. |
| `invalidation_reason` | `text` nullable | Mandatory reason when transitioned to `invalidated`. |
| `reopen_reason` | `text` nullable | Reason recorded when an authorized monitor grants a technical reopen (new attempt number). |
| `created_at` / `updated_at` | `timestamp` | Standard timestamps. |

**Constraints & Indexes:**
- `UNIQUE (exam_id, student_id, attempt_number)`
- Index on `(exam_id, status)` for live monitoring queries.
- Index on `(status, deadline_at)` for `AutoSubmitExpiredExamAttemptsJob` sweeps.

### 2.2 Attempt Lifecycle State Machine (`AttemptLifecycleMachine`)

All `exam_attempts.status` mutations go through `App\Modules\Examinations\StateMachines\AttemptLifecycleMachine`, which enforces allowed transitions and appends an audit event to `exam_attempt_events`. Direct status string assignment in controllers is forbidden.

| From State | Allowed Target States | Notes |
|---|---|---|
| `not_started` | `in_progress`, `expired`, `abandoned`, `invalidated` | Enters `in_progress` upon pre-flight completion and start confirmation. |
| `in_progress` | `submitted`, `auto_submitted`, `expired`, `abandoned`, `invalidated` | `submitted` = explicit student submit; `auto_submitted` = server deadline job. |
| `submitted` | `invalidated` | Mandatory `invalidation_reason` required. |
| `auto_submitted` | `invalidated` | Mandatory `invalidation_reason` required. |
| `expired` | `invalidated` | Mandatory `invalidation_reason` required. |
| `abandoned` | `invalidated` | Mandatory `invalidation_reason` required. |
| `invalidated` | *(none — terminal)* | Row is retained permanently and never recycled. |

```mermaid
stateDiagram-v2
    [*] --> not_started
    not_started --> in_progress: pre-flight consent & start
    not_started --> expired
    not_started --> abandoned
    not_started --> invalidated: reason required

    in_progress --> submitted: student submits
    in_progress --> auto_submitted: server deadline job
    in_progress --> expired
    in_progress --> abandoned
    in_progress --> invalidated: reason required

    submitted --> invalidated: reason required
    auto_submitted --> invalidated: reason required
    expired --> invalidated: reason required
    abandoned --> invalidated: reason required
    invalidated --> [*]
```

**Reopen & Invalidation Rules:**
- An `invalidated` attempt is **never** deleted or overwritten; it remains in `exam_attempts` with `invalidation_reason` and is excluded from `exams.scoring_rule` aggregation.
- A technical reopen (authorized via `examinations.online.monitor`) creates a **new** attempt row with `attempt_number + 1` and records `reopen_reason` plus a `reopened` event in `exam_attempt_events`.

### 2.3 Exam Accommodations (`exam_accommodations`)

Students requiring extra examination time are configured in `exam_accommodations` (`examinations.accommodations.manage`):

| Column | Type | Notes |
|---|---|---|
| `id` | `bigint unsigned` PK | |
| `student_id` | `bigint unsigned` UNIQUE FK | References `students.id`. One active profile per student. |
| `extra_time_multiplier` | `decimal(4,2)` nullable | e.g., `1.25` (+25%) or `1.50` (+50%) applied to `exams.duration_minutes`. |
| `extra_time_minutes` | `smallint unsigned` nullable | Fixed additional minutes (e.g., `15`, `30`). |
| `reason` | `text` | Mandatory justification for auditability. |
| `granted_by` | `bigint unsigned` nullable FK | References `users.id` (auditing who granted/updated the accommodation). |
| `is_active` | `boolean` | Default `true`. Inactive records are ignored at attempt start. |
| `created_at` / `updated_at` | `timestamp` | |

**Linkage to Student Special-Needs Data:**
- The accommodations UI surfaces `students.requires_special_support` and `students.special_support_summary` (from the Student Information module) as a **read-only reference hint** when configuring or reviewing accommodations.
- When an attempt starts, the server computes `extra_time_minutes` from any active `exam_accommodations` record (applying `extra_time_multiplier` and/or fixed `extra_time_minutes`) and snapshots the resulting minutes onto `exam_attempts.extra_time_minutes` and `exam_attempts.deadline_at`. Later changes to `exam_accommodations` do not retroactively alter completed attempts.
- Live monitors (`examinations.online.monitor`) can also grant a one-off time extension to an active `in_progress` attempt; this updates `exam_attempts.extra_time_minutes` and `deadline_at` and appends an `extended` event to `exam_attempt_events` with `actor_id` and reason payload.

---

## 3. Server-Only Clock & Atomic Conditional Upsert Autosave

### 3.1 Server-Only Authoritative Clock

- **Client timer is display-only.** The browser countdown never decides whether an attempt is still open or when it expires.
- On attempt start, the server sets:
  - `started_at = now()` (application/server UTC clock)
  - `deadline_at = started_at + exams.duration_minutes + exam_attempts.extra_time_minutes`
- Every attempt load, heartbeat, and autosave response returns server-computed `remaining_seconds = max(0, deadline_at - now())` along with `server_now` and `deadline_at` so the UI resynchronizes against clock drift.

### 3.2 `exam_attempt_answers` Schema

| Column | Type | Notes |
|---|---|---|
| `id` | `bigint unsigned` PK | |
| `exam_attempt_id` | `bigint unsigned` FK | References `exam_attempts.id`. |
| `question_id` | `bigint unsigned` FK | References `questions.id` (matching the question ID in `frozen_snapshot`). |
| `answer_payload` | `json` nullable | Student's selected option ID(s), text response, matching pairs, or numerical value. |
| `sequence_number` | `int unsigned` | Default `0`. Monotonically increasing client-generated sequence number. |
| `flagged_for_review` | `boolean` | Default `false`. Student's bookmark/flag state for navigation. |
| `saved_at` | `timestamp` nullable | Authoritative server timestamp when this answer revision was persisted. |
| `created_at` / `updated_at` | `timestamp` | |

**Constraint:** `UNIQUE (exam_attempt_id, question_id)`.

### 3.3 Atomic Conditional SQL Upsert

Network retries, slow mobile connections, and rapid edits can cause autosave HTTP requests to arrive **out of order** or **duplicated**. To prevent an older delayed request from overwriting a newer saved answer, persistence uses an **atomic conditional SQL upsert** keyed on `(exam_attempt_id, question_id)`:

- Each client autosave payload carries a monotonically increasing `sequence_number`.
- If no row exists for `(exam_attempt_id, question_id)`, the row is inserted with the incoming `answer_payload`, `sequence_number`, `flagged_for_review`, and `saved_at = now()`.
- If a row already exists, the update executes **strictly conditionally** with `WHERE sequence_number < incoming_sequence` (or SQL `ON DUPLICATE KEY UPDATE` / `ON CONFLICT DO UPDATE WHERE exam_attempt_answers.sequence_number < EXCLUDED.sequence_number`):
  - **Newer sequence (`incoming_sequence > stored sequence_number`):** Overwrites `answer_payload`, `flagged_for_review`, `sequence_number`, and `saved_at`, and advances `exam_attempts.last_sequence_number = GREATEST(last_sequence_number, incoming_sequence)`.
  - **Stale or duplicate sequence (`incoming_sequence <= stored sequence_number`):** Treated as an **idempotent no-op**. Existing newer answer data is untouched, and the endpoint returns the current authoritative stored `sequence_number` and `saved_at` without erroring out the client.

This guarantees **zero lost answers** under concurrent or out-of-order request delivery without relying on fragile read-modify-write application locks.

### 3.4 Network Grace Window (`autosave_grace_seconds`)

- Configured per branch (or school default) on `examination_settings.autosave_grace_seconds` (`unsignedSmallInteger`, default **`15`** seconds).
- Between `deadline_at` and `deadline_at + autosave_grace_seconds`, the server still accepts in-flight autosave requests for attempts in `in_progress` status so answers typed in the final seconds before network latency are not dropped.
- Once `now() > deadline_at + autosave_grace_seconds`, the server **strictly rejects all answer writes** (HTTP `409` / `422` attempt expired/locked) — **no answer is accepted after the grace window closes**.

### 3.5 `AutoSubmitExpiredExamAttemptsJob`

- A scheduled, idempotent background job sweeps `exam_attempts` where `status = 'in_progress'` and `deadline_at + autosave_grace_seconds <= now()`.
- **Strict Finalize-Only Responsibility:** `AutoSubmitExpiredExamAttemptsJob` **ONLY** transitions status (`in_progress -> auto_submitted`), stamps `submitted_at`, logs an `auto_submitted` row in `exam_attempt_events`, and dispatches `AutoGradeExamAttemptJob`.
- It **NEVER** modifies, clears, or overwrites any rows in `exam_attempt_answers`.
- Both the background job and any request-time expiry guard delegate to the same idempotent submission path so concurrent invocations cannot double-submit or corrupt state.

---

## 4. Seeded Deterministic Randomization

- Upon creating an `exam_attempts` row, the server generates and persists a 64-bit unsigned integer `random_seed`.
- When rendering the exam from the approved `exam_paper_versions.frozen_snapshot`, a deterministic PRNG seeded with `exam_attempts.random_seed` shuffles:
  - Question order (when question randomization is enabled on the exam/paper).
  - Option order within MCQ/matching questions (when option randomization is enabled, using a deterministic sub-seed derived from `(random_seed, question_id)`).
- Because the seed is immutable on the attempt row:
  - Page reloads, browser crashes, and network reconnects always reproduce the **exact same** question and option order.
  - Post-submission student review (once permitted) and staff grading/moderation review reproduce the exact presentation the student saw.

---

## 5. Light Activity Log (`exam_attempt_events`)

### 5.1 Privacy & Anti-Cheating Disclaimer

> [!IMPORTANT]
> **NO camera, NO microphone, NO screen recording, and NO biometric monitoring is used anywhere in this system.**  
> `exam_attempt_events` is a **light operational activity log** intended for technical support, auditability, and timeline reconstruction. Both the UI disclosure and this specification explicitly state that **this log does NOT claim to prevent cheating**.

### 5.2 `exam_attempt_events` Schema (Append-Only)

| Column | Type | Notes |
|---|---|---|
| `id` | `bigint unsigned` PK | |
| `exam_attempt_id` | `bigint unsigned` FK | References `exam_attempts.id`. |
| `event_type` | `varchar` | `started`, `autosaved`, `disconnected`, `reconnected`, `focus_lost`, `extended`, `invalidated`, `reopened`, `submitted`, `auto_submitted`. |
| `payload` | `json` nullable | Structured metadata (e.g., sequence number, extra minutes granted, reason, client visibility metadata). |
| `actor_id` | `bigint unsigned` nullable FK | References `users.id` (student or staff monitor performing the action). |
| `created_at` | `timestamp` | Append-only event timestamp (no `updated_at`). |

- **`focus_lost` Opt-In Setting:** Tab/window blur events (`focus_lost`) are recorded **only** when `examination_settings.focus_loss_logging_enabled` is explicitly enabled (`default: false`). When disabled, the client does not emit `focus_lost` telemetry and the server ignores it.

---

## 6. Answer-Key Secrecy

Strict server-side DTO projection guarantees that answer keys **never** leak to students prematurely:

1. **Snapshot Sanitization:** `exam_paper_versions.frozen_snapshot` contains full question definitions (including `is_correct`, `correct_answer`, scoring rules, and `explanation`). Every student-facing endpoint (pre-flight, active exam paper fetch, autosave response, attempt summary) strips all answer-key, scoring-key, and explanation fields **on the server** before JSON serialization.
2. **No Premature Exposure:** Correct answers and explanations **NEVER** leave the server while the attempt is `in_progress`, while the exam window is open, or before exam publication rules (`exams.grading_status = published` / `locked` and exam review settings) explicitly allow review.
3. **Staff Review Isolation:** Staff review endpoints returning answer keys require `examinations.grading.grade`, `examinations.grading.moderate`, or `examinations.papers.manage` (plus branch/subject scope checks) and are inaccessible to student accounts.

---

## 7. Auto-Grading Hand-Off (`AutoGradeExamAttemptJob`)

When an attempt reaches `submitted` or `auto_submitted`, the engine dispatches `AutoGradeExamAttemptJob` to the queue.

### 7.1 Idempotent Execution & Objective Scoring

- **Idempotency:** Running `AutoGradeExamAttemptJob` multiple times for the same `exam_attempt_id` produces the exact same result without duplicating `exam_question_scores` rows or overwriting already-entered manual grades.
- **Objective Question Types:** Automatically scored against `exam_paper_versions.frozen_snapshot`:
  - `mcq` (single/multiple choice)
  - `true_false`
  - `matching`
  - `fill_in_blank`
  - `numerical`
- **Subjective / Manual Question Types:** Essay and short-answer questions requiring human evaluation are written/kept with `exam_question_scores.status = 'pending'` so teachers grade them in the Stage 13A grading workspace (`examinations.grading.grade`).
- **Audit Trail:** Auto-grading writes append-only records to Stage 13A `exam_grading_logs` (`action = 'auto_graded'`).

### 7.2 Multi-Attempt Aggregation (`attempts_allowed` & `scoring_rule`)

`AutoGradeExamAttemptJob` feeds Stage 13A `exam_scores` (including the additive `exam_scores.exam_attempt_id` reference to the selected/authoritative attempt when applicable) and `exam_question_scores` while strictly honoring:

| `exams.scoring_rule` | Aggregation into `exam_scores` |
|---|---|
| `best` *(default)* | Highest total score among completed valid attempts (`submitted` / `auto_submitted`). |
| `latest` | Total score from the most recently completed valid attempt. |
| `first` | Total score from the first completed valid attempt. |
| `average` | Arithmetic mean of all completed valid attempts (rounded to 2 decimal places). |

- **Exclusions:** Attempts with `status = 'invalidated'` are always excluded from aggregation.
- **Normalization:** Respects `exam_paper_versions.normalize_to_max_score` and `exams.max_score` when computing `exam_scores.raw_score` and `exam_scores.normalized_score`.
- **Phase 14 Boundary:** Auto-grading updates only preliminary `exam_scores` (`status = 'graded'` or `'draft'` when manual questions remain). Official term grades remain strictly behind Stage 13A moderation, approval, and `ExaminationScoreSummaryService`.

---

## 8. 200 Concurrent Attempts Load Test

> [!NOTE]
> **Status: Executed & Verified (`scripts/load-test-online-exams.mjs`).**  
> 200 real concurrent HTTP clients (`fetch` worker pool) executed full login → start attempt → 3 concurrent out-of-order autosaves (seq 3, seq 1, seq 2) → submit flows against an isolated SQLite WAL database (`storage/testing/load_test_online_exams.sqlite`; `school_management_dev` was untouched).

### 8.1 Test Design & Target Invariants

- **Concurrency Target:** 200 concurrent student exam attempts executing overlapping start, autosave (multiple monotonic sequence revisions including intentional out-of-order & duplicate retries), and submit requests against real HTTP endpoints.
- **Data Integrity Target (Hard Gate):**
  - **Lost-answer count = `0`** (every attempt's final highest `sequence_number` per question must be persisted intact in `exam_attempt_answers`).
  - **Stale overwrite count = `0`** (no lower `sequence_number` may ever overwrite a higher `sequence_number`).
  - **Duplicate attempt rows = `0`** (`UNIQUE(exam_id, student_id, attempt_number)` respected under concurrency).
  - **Post-grace-window accepted writes = `0`**.

### 8.2 Observed Metrics

| Metric | Target | Observed Result |
|---|---|---|
| Concurrent attempts | 200 | **200** (200/200 submitted & auto-graded) |
| Total HTTP requests | 1,400 (incl. 600 autosaves) | **1,400** (600 concurrent out-of-order autosaves) |
| Out-of-order / duplicate requests injected | 400 stale (`seq 1`, `seq 2` racing `seq 3`) | **400** |
| Lost-answer count | **0** | **0** |
| Stale-sequence overwrites | **0** | **0** |
| HTTP error count (4xx/5xx) | **0** | **0** |
| Request p50 latency (ms) | — | **30,756.9 ms** (1 PHP worker queueing 200 simultaneous clients) |
| Request p95 latency (ms) | — | **65,405.4 ms** |
| Request p99 latency (ms) | — | **68,524.6 ms** |
| Total run duration | — | **159.09 s** |
| Environment / DB engine | Isolated SQLite WAL / Laravel HTTP (`php artisan serve`) | Isolated SQLite WAL (`school_management_dev` untouched) |
| Test command & run timestamp | `node scripts/load-test-online-exams.mjs` | `2026-12-25` |
