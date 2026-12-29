# Security & Authorization Architecture

- **Review Date:** 2026-12-28
- **Permission Matrix Snapshot:** `docs/audit/permission-matrix/` (25 roles × 743 route-method rows across 27 modules, verified by `tests/Feature/Hardening/PermissionMatrixTest.php`)

---

## 1. Guardian Authorization (`P0-7`)
- **Single Source of Truth:** `App\Modules\Portals\Policies\GuardianAccessPolicy` + `App\Modules\Portals\Enums\GuardianAbility` (`Academic`, `Financial`, `General`).
- **Enforced Checks:**
  1. Guardian account exists and is linked to the target student (`student_guardians`).
  2. `portal_access_blocked` is `false`.
  3. Current date is within `[effective_from, effective_to]` (when set).
  4. `can_view_academic = true` for `GuardianAbility::Academic`; `can_view_financial = true` for `GuardianAbility::Financial`.
- **Where Applied:** `Student::scopeVisibleToGuardianUser()`, `PortalAccessService`, `ParentPortalController` (`fees`, `payments`, `homework`, `onlineExams`, `examSchedule`), `GateMovementController::parentIndex()`, `ParentCheckoutController`, and `ParentFinanceOverviewService`.
- **Fail-Closed Rule:** Any tampered `child_id` belonging to another family or lacking the required ability returns `403 Forbidden`.

---

## 2. Teaching Scope Authorization (`LR-1`, `X-6`)
- **Single Source of Truth:** `App\Modules\Academic\Services\TeachingScopeResolver` (intentionally **uncached** across requests so assignment changes take effect immediately).
- **Authorization Chain:**
  `User → StaffProfile → TeacherProfile → TeachingAssignment (is_active=true, status='active', within effective dates, current academic_year_id) → Subject → SchoolClass (grade_level_id, branch_id)`.
- **Where Applied:**
  - `LearningActionController` & `QuestionBankController` (teachers cannot create, edit, archive, or manage resources/questions for subjects they do not currently teach).
  - `ExamTimetableService::forTeacher()` (teachers see only published exams for their actively assigned subjects, grades, and branches; invigilation assignments are returned separately).

---

## 3. Finance Branch Scope (`P0-2`, `D1`, `D8`)
- **Single Source of Truth:** `App\Modules\Finance\Support\FinanceBranchScope`.
- **Default-Deny Rule:** `allowedBranchIds(User)` returns `null` (school-wide) **only** for `School Administrator`, `Finance Manager`, or users with `finance.scope.all_branches`. All other users receive their assigned branch IDs, or `[]` (no access) when unassigned.
- **Cross-Branch Transfer Rule (`D8`):**
  - `assertCanCollectForAccount()` permits cashiers in the student's current branch to collect outstanding charges across the unified account.
  - `assertCanViewCharge()` permits the student's previous branch read-only access to charges originally issued in that branch.

---

## 4. Private File Storage & Download Authorization (`FS-1`, `FS-2`, `D12`)
- **Storage Service:** `App\Modules\Core\Services\FileStorageService` writes to `private` (local) or `r2` (Cloudflare R2 via `FILES_DISK`), generating server-controlled UUID paths and tracking metadata in `stored_files`.
- **Download Gate:** `StoredFileDownloadController` (`files.download`) authorizes every request via `StoredFilePolicy::download(User, StoredFile)` before streaming or returning a short-lived signed URL. Raw user-supplied paths are never accepted.

---

## 5. School Gate Device Trust Model (`GA-2`, `D11`)
- **Endpoint:** `POST /api/gate/events` (rate-limited `throttle:60,1`, CSRF-excluded for machine-to-machine ingestion).
- **Authentication:** Bearer token (`Authorization: Bearer <token>` or `X-Gate-Device-Token`), hashed with SHA-256 and compared via `hash_equals()` against `school_gate_devices.api_token_hash` where `is_active = true`. Invalid/inactive tokens return `401`.
- **Trust Boundaries:**
  - Devices **never** pass raw internal `student_id`; students are resolved strictly by `card_identifier` (`student_number` or `national_id`).
  - Each device is bound to a single `branch_id`; events for students whose active enrollment (`ActiveEnrollmentResolver`) is in another branch are rejected (`branch_mismatch`).
  - Offline batches are deduplicated idempotently by `(device_id, idempotency_key)`.
  - Manual fallback (`POST /attendance/gate-movements`) requires `attendance.gate.record`, a mandatory reason, and branch authorization. Students and parents receive `403`.
