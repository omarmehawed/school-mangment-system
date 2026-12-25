# Phases 13–15 Prerequisites

**Date:** 2026-12-25  
**Scope:** Gate before Stage 13A. No examination, results, or portal code starts until prerequisites and addendum rules are verified.  
**Environment:** Native Ubuntu (NO Docker, Sail, or containers).

## Verdict

Codebase prerequisites **a**, **b**, and **c** are present and verified. **Environment action required before running MySQL/E2E gates:** native Ubuntu `mysql.service` is currently `inactive` (starting it requires interactive `sudo systemctl start mysql`). Playwright Chromium is installed and `ChromiumPdfService` passes `php artisan app:health-check`.

| Check | Status | Evidence |
|---|---|---|
| a) Hardening Pass 2 & 2.1 | **Pass** | Versioned permissions (`PermissionCatalog::CURRENT_VERSION = 12` + SHA-256 hash), PHPStan Level 7 baseline (`phpstan-baseline.neon`), unified `ChromiumPdfService` + `batch_pdf_jobs`, streamed `XlsxExporter`, 200/403 `RouteSmokeTest`, `I18nConsistencyGuardTest`, Playwright E2E runner (`scripts/run-e2e.sh` supporting `E2E_USE_MYSQL=1`). |
| b) Correction package | **Pass** | Single-language person names and teacher-authored content, `Teach-` / `EMP-` numbers, admission wizard & public application, class distribution, Student Affairs hub. |
| c) Phases 11 and 12A | **Pass** | Modules `attendance` and `learning` registered, completion docs written (`docs/development/PHASE-11-COMPLETION.md`, `docs/development/PHASE-12A-COMPLETION.md`), `HomeworkScoreSummaryService`, `questions`, `question_options`, and `notifications` in place. |
| d) Native MySQL & Health Check | **MySQL blocked; Chromium PASS** | `mysql.service` is `inactive` (`sudo -n systemctl start mysql` requires interactive password). `php artisan app:health-check` passes Laravel, PHP 8.5.4, Redis, Queue, Private Storage, Mail, Horizon, and **PDF Renderer (Chromium)** (`binary=chrome (15546 bytes)` via `~/.cache/ms-playwright/chromium-1260`); fails only MySQL (`Unable to connect to database`). |

---

## a) Hardening Pass 2 & 2.1

- **Versioned permission seeding:** `PermissionCatalog::CURRENT_VERSION = 12` with `CURRENT_VERSION_HASH` verified by `tests/Feature/Auth/VersionedPermissionSeedingTest.php`. Each stage bumps the version (`13` -> `14` -> `15`) and hash.
- **PHPStan Level 7 baseline:** No excluded modules (`docs/standards/STATIC-ANALYSIS-POLICY.md`). Phase 13+ code must add **zero** baseline entries; touching a baselined file must reduce its count.
- **One PDF engine:** `App\Support\Pdf\ChromiumPdfService` + `batch_pdf_jobs` (`docs/standards/PDF-GENERATION-STANDARDS.md`). No second PDF renderer.
- **XLSX exporter:** `App\Support\Exports\XlsxExporter` for all spreadsheets; offline grade imports must validate rows before persisting any score.
- **Route smoke allow/deny matrix:** `tests/Feature/Hardening/RouteSmokeTest.php` asserts 200/302/403 per role. Every new GET route (and Stage 15 `/guardian/*` -> `/portal/parent/*` redirects) must be covered.
- **Playwright E2E:** `scripts/run-e2e.sh` supports `E2E_USE_MYSQL=1` against `school_management_e2e` (never touching `school_management_dev`). Stage 13B adds mobile offline/online exam autosave recovery; Stage 15 adds Student & Parent portal flows.

## b) Correction Package

- **Single-language person names and teacher-authored content:** `questions.text` and homework titles are single-language; institutional entities keep `name_en` / `name_ar`.
- **`Teach-` and `EMP-` numbers:** Managed by `StaffLifecycleService`.
- **Admission wizard & public application:** `PublicAdmissionController`, `AdmissionWorkflowService`.
- **Class distribution:** Phase 08 enrollment & class placement; Stage 14 Promotion creates new `student_enrollments` and links to Class Distribution.
- **Student Affairs redesign:** `BehavioralIncident` (`behavioral_incidents`) and `BehaviorAndSummonsHubController`. Exam incidents never auto-create disciplinary records; they only offer an explicit manual escalation action.

## c) Phases 11 & 12A

- **Attendance (`attendance`):** Register, excuses, early departure, floor supervision, `ApprovedLeaveTeacherAbsenceQuery`, `AttendanceNotificationService`.
- **Learning (`learning`):** Content sets, learning units, lessons, homework, shared `questions` & `question_options`, `HomeworkScoreSummaryService`, `LearningNotificationService`.
- **Question bank UI:** Explicitly deferred to Stage 13A; `questions` and `question_options` are extended additively, never replaced.

## d) Host Environment Verification (2026-12-25)

Commands checked:
- `systemctl is-active mysql` -> `inactive` (`mysql.service` loaded, disabled/dead; `sudo -n systemctl start mysql` requires interactive authentication).
- `php artisan app:health-check`:
  - **PASS:** Laravel Application (`v13.48.0`), PHP Runtime (`PHP 8.5.4`), Redis Connection (`PONG`), Queue (`redis`), Private Storage (`local`), Mail (`smtp`), Horizon (`default`), PDF Renderer (`binary=chrome (15546 bytes)` via `~/.cache/ms-playwright/chromium-1260`).
  - **FAIL:** MySQL Connection (`Unable to connect to database`).
- **Required host remediation before running MySQL/E2E gates:**
  1. Start native MySQL: `sudo systemctl start mysql` (optionally `sudo systemctl enable mysql`).
  2. Run additive migrations on `school_management_dev`: `php artisan migrate --force` (NEVER `migrate:fresh`, `db:wipe`, or `DROP`).
  3. Verify/create isolated E2E MySQL database `school_management_e2e` and grant access to `DB_USERNAME` (`school_dev`).
  4. Re-run `php artisan app:health-check` and confirm `Overall Status: HEALTHY`.

## Locked Architectural Rules (15-Point Addendum)

1. **Relational pivots over JSON arrays:** Use `exam_target_classes`, `exam_period_grade_levels`, and normalized `question_tags` + `question_question_tag`. Keep JSON only for frozen snapshots and paper section layout.
2. **Append-only seat allocation events:** Use `exam_seat_allocation_events` instead of `reallocation_history` JSON.
3. **Normalized question scores:** Use `exam_question_scores` (`exam_score_id`, `question_id`, `points`, `status`, `grader_id`) instead of `question_scores` JSON.
4. **Attempts & scoring rules:** `exams.attempts_allowed` and `exams.scoring_rule` (`best|latest|first|average`) govern `exam_scores` production and retake behavior.
5. **Exam room spacing capacity:** `exam_committee_rooms.exam_capacity <= classrooms.capacity`.
6. **Automatic participation sync:** Auto-generate expected `exam_participations` from targets/allocations and keep synced with enrollment changes.
7. **Stage 13B atomic autosave & grace window:** Conditional upsert (`incoming sequence > stored`), short documented network grace after deadline, reject after grace, auto-submit job finalizes status only.
8. **Stage 13B real concurrent HTTP load test:** Real HTTP clients (`k6`/`hey` or equivalent) against MySQL for 200 attempts reporting p95 and `0` lost answers (Pest in-process alone does not satisfy).
9. **Stage 14 copy-on-write grading policies:** Immutable once referenced by an approved result; edits create a new version; results carry `policy_version` and `is_current`.
10. **Stage 14 appeals:** Approved appeal writes a correction to Phase 13 `exam_grading_logs`, marks affected results dirty, and recalculates a new version.
11. **Stage 15 portals & guardian block audit:** Redirect old `/guardian/*` routes to `/portal/parent/*` (update smoke matrix); `student_guardians` block stores `portal_blocked_by`, `portal_blocked_at`, `portal_block_reason` and is audited.
12. **In-app domain notifications:** Emit `DatabaseNotification` records for `exam scheduled`, `seat assigned`, `scores published`, `results published`, `appeal decided`, and `document ready`, respecting guardian flags; external channels wait for Phase 16.
13. **Playwright coverage:** Mobile offline/online exam autosave recovery (13B) + Student & Parent portal flows (15).
14. **MySQL-first gates:** Start MySQL first, run gates on MySQL, and run Playwright E2E once on MySQL (`E2E_USE_MYSQL=1`) per stage.
15. **STOP after each stage:** Stop and report after `13A`, `13B`, `14`, and `15`. Do not auto-continue.
