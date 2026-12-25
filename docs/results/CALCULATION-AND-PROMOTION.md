# Stage 14 — Calculation Engine, Promotion Wizard & Grade Appeals

**Module:** `app/Modules/Results/`  
**Scope:** Pure calculation engine, versioned immutable result snapshots, readiness & moderation workflow, idempotent Promotion Wizard, and Grade Appeals integration with Phase 13 & Phase 17.

---

## 1. Score Collection (`student_assessment_scores`)

All inputs to the calculation engine flow through `student_assessment_scores`:

- **Sources (`AssessmentScoreSource`):**
  - `homework_summary` — imported via Phase 12A `HomeworkScoreSummaryService` (approved homework totals only).
  - `exam_summary` — imported via Phase 13A `ExaminationScoreSummaryService` (approved/published exam totals only).
  - `manual` — entered via the manual score grid (oral, practical, participation, projects) or validated `.xlsx` import.
- **Idempotency Constraint:** `UNIQUE(student_id, subject_id, academic_year_id, academic_term_id, grading_component_id, source_type, source_ref)` named `sas_unique_source`.
- **Approval Gate (`AssessmentScoreStatus`):** `draft` → `submitted` → `approved`. Only `approved` rows are consumed by `ResultCalculationEngine`; unapproved rows are invisible to calculation.

---

## 2. Pure Calculation Engine (`ResultCalculationEngine`)

The calculation engine is implemented as pure, side-effect-free domain logic (no hidden DB writes during math evaluation) so that every formula is deterministic and unit-testable.

### 2.1 Direct Sum vs. Weighted Aggregation
- **Direct Sum:** Component raw scores are summed directly against the sum of component `max_score` values (`final_score = Σ score_i`, `max_score = Σ max_i`, `percentage = (final_score / max_score) * 100`).
- **Weighted Aggregation:** Each component is normalized to its percentage (`score_i / max_i`) and multiplied by its configured `grading_components.weight`, scaled to the policy `max_score`. Total weights exceeding `100%` are rejected at validation time.

### 2.2 Component Minimums (`min_score_threshold` & `is_required`)
- Each `grading_components` row may define `min_score_threshold` (`decimal(6,2)`, nullable) and `is_required` (`bool`, default `true`).
- Even if a student's overall weighted/direct percentage meets the policy's passing mark, failing a component's `min_score_threshold` marks the subject result as `passed = false` (or triggers the configured retake/conditional decision).

### 2.3 Rounding & Precision
- Precision (`decimal_precision`, e.g., `0`, `1`, or `2` decimal places) and rounding mode (`half_up`, `half_down`, `ceil`, `floor`, `none`) are read exclusively from the active `grading_policies` row.
- Rounding is applied consistently at the configured boundary and recorded inside `outputs_snapshot` for auditability.

### 2.4 Missing Score Rules
- When an expected component score is absent (or marked absent/excused in `ExaminationScoreSummaryService`):
  - **Required component missing:** Subject result is flagged as `incomplete` (or treated as `0` if configured for unexcused absence) and cannot silently pass.
  - **Optional / excused excluded component:** Re-weighted proportionally across remaining components (for weighted policies) or excluded from denominator (for direct sum), recorded transparently in `inputs_snapshot`.

### 2.5 Term & Annual Aggregation
- **Term Results (`term_results`):** Aggregates all current `subject_results` for `(student_id, academic_year_id, academic_term_id)` into `total_score`, `max_score`, `percentage`, `grade_label`, `gpa_value`, `passed`, `academic_decision`, and optional `class_rank` (computed only when `grading_policies.class_rank_enabled = true`).
- **Annual Results (`annual_results`):** Aggregates term results according to `grading_policies.annual_aggregation_rule` (e.g. `weighted_average`, `final_term_only`, `best_of_terms`).

---

## 3. Immutable Versioned Snapshots & Dirty Tracking

`subject_results`, `term_results`, and `annual_results` share a strict immutability contract:

| Column | Purpose |
|---|---|
| `grading_policy_id` + `policy_version` | Pins the exact copy-on-write policy version used for calculation. |
| `version` | Monotonically increasing integer (`1, 2, 3...`) per student/scope. |
| `is_current` | Boolean; exactly one row per logical result key has `is_current = true`. |
| `is_dirty` | Boolean; set to `true` when an upstream score or approved appeal changes after calculation/approval. |
| `inputs_snapshot` | Immutable JSON (`longText`) capturing all component scores, policy settings, and scale bands used. |
| `outputs_snapshot` | Immutable JSON (`longText`) capturing intermediate math, component pass/fail flags, rounding, and decision trace. |

**Recalculation Rule:** Recalculating a dirty result **never** overwrites an existing snapshot row. It marks the previous row `is_current = false` and inserts a new row with `version = previous.version + 1`, `is_current = true`, `is_dirty = false`, `status = calculated`.

---

## 4. Readiness Board, Lifecycle & Moderation

### Result Lifecycle (`ResultStatus`)
```mermaid
stateDiagram-v2
    [*] --> draft
    draft --> calculated: Calculate (results.calculate)
    calculated --> reviewed: Review / Moderate (results.moderate)
    reviewed --> approved: Approve (results.moderate)
    approved --> published: Publish (results.publish)
    published --> approved: Withdraw Publication (withdrawn_reason required)
```

- **Readiness Board:** Displays per-grade / per-class completion metrics before calculation and approval: missing `student_assessment_scores`, unapproved scores, dirty results awaiting recalculation, and unreviewed results.
- **Moderation & Audit (`result_moderation_logs`):** Every review, approval, publication, withdrawal, or override appends an immutable row to `result_moderation_logs` (`UPDATED_AT = null`) with `result_type` (`subject|term|annual`), `result_id`, `actor_id`, `action`, `note`, and `created_at`.

---

## 5. Idempotent Promotion Wizard

The Year-End Promotion Wizard is a structured multi-step workflow backed by `promotion_runs` and `promotion_run_items`:

```mermaid
flowchart LR
    A["1. Checklist\n(status: checklist)"] --> B["2. Simulation\n(status: simulated)"]
    B --> C["3. Approval\n(status: approved)"]
    C --> D["4. Queued Batch Execution\n(status: executing -> completed)"]
    D --> E["5. Handoff\nClass Distribution (Ph 08)\n+ Copy Content (Ph 12A)"]
```

1. **Checklist (`checklist`):** Verifies pre-conditions for `(branch_id, from_academic_year_id -> to_academic_year_id)`: all required `annual_results` approved, attendance sessions locked, and open critical Student Affairs items surfaced. Persists `checklist_snapshot`.
2. **Simulation (`simulated`):** Evaluates every active enrollment in `from_academic_year_id` and populates `promotion_run_items` (`UNIQUE(promotion_run_id, student_id)`) with proposed `decision` (`promoted`, `repeating`, `graduated`, `transferred`, `withdrawn`, `pending`) and `to_grade_level_id`. Authorized users (`promotion.override`) may override individual items with `is_override = true` and a mandatory `override_reason`. Persists `summary_snapshot`.
3. **Approval (`approved`):** Locks the simulation (`approved_by`) before execution.
4. **Queued Batch Execution (`executing` → `completed` | `failed`):** Dispatched to the Redis queue (`executed_by`). Processes students in transactional batches:
   - **Idempotency:** Each `promotion_run_items` row records `target_enrollment_id` once created. Re-running or retrying a batch skips any item that already has a `target_enrollment_id` (or matching target-year enrollment), guaranteeing zero duplicate `student_enrollments`.
   - **Promoted / Repeating:** Inserts a new `student_enrollments` row in `to_academic_year_id` with `school_class_id = null`. Never modifies `from_enrollment_id`.
   - **Graduated / Transferred / Withdrawn:** Updates student status as appropriate and creates **no** new enrollment.
5. **Post-Execution Handoff:** Displays per-decision counts, any item-level `error_message`, and direct action links to **Phase 08 Class Distribution** (to place newly created target-year enrollments into classes) and **Phase 12A Copy Content** (to copy learning content sets into the new academic year).

---

## 6. Grade Appeals Flow (`grade_appeals`)

1. **Submission (`submitted`):** Student or guardian (`appeals.submit`) submits an appeal referencing `subject_result_id` (and optionally `exam_score_id`), `reason`, and optional private `attachment_path`.
2. **Review (`under_review`):** Assigned to a reviewer (`assigned_to_staff_id`) with `appeals.review`.
3. **Decision (`approved` | `rejected`):** Reviewer records `decision_note`, `decided_by`, `decided_at`, and (when approved) `adjusted_score`.
4. **Cross-Module Correction on Approval:**
   - If linked to a Phase 13 `exam_score_id`, writes an append-only correction entry to Phase 13 `exam_grading_logs` and updates the score through the audited grading path.
   - Updates/syncs the corresponding `student_assessment_scores` row.
   - Marks affected `subject_results`, `term_results`, and `annual_results` rows as `is_dirty = true`.
   - Triggers recalculation, inserting a **new snapshot version** (`version + 1`, `is_current = true`) while preserving the original snapshot untouched.
   - Emits an in-app database notification (`appeal decided`) to the student and authorized guardians.
5. **Finance D13 Hook Readiness (Fee-Free in Stage 14):** `grade_appeals` intentionally contains **zero** fee, invoice, or payment columns. When optional Phase 17 `Finance` is enabled in the future, appeal fees will attach externally via `FinanceChargeContract` (Decision D13) without altering the `grade_appeals` schema.
