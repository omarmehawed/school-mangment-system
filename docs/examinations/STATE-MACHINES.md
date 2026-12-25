# Examinations State Machines & Retake Rules (Stage 13A)

**Module:** `app/Modules/Examinations`  
**Audit Trail Table:** `exam_state_histories` (append-only, `UPDATED_AT = null`)

All examination lifecycle transitions are enforced through dedicated state machine classes under `app/Modules/Examinations/StateMachines/`. Controllers and services must never mutate `exams.status` or `exams.grading_status` directly without invoking the corresponding machine. Illegal transitions throw `InvalidArgumentException`.

---

## 1. Exam Lifecycle Machine (`ExamLifecycleMachine`)

- **Class:** `App\Modules\Examinations\StateMachines\ExamLifecycleMachine`
- **Enum:** `App\Modules\Examinations\Enums\ExamLifecycleStatus`
- **Model Column:** `exams.status` (default: `draft`)
- **History Machine Key:** `exam_state_histories.machine = 'exam'`

### States (`ExamLifecycleStatus`)

| Enum Case | Value | Description |
|---|---|---|
| `Draft` | `draft` | Exam created and being configured (paper, targets, timing). |
| `Scheduled` | `scheduled` | Timing, targets, and conflict checks finalized; visible on schedule. |
| `Ready` | `ready` | Paper approved, committees/seats/invigilators prepared; ready to start. |
| `InProgress` | `in_progress` | Exam is actively running inside its window. |
| `Completed` | `completed` | Exam sitting has concluded; ready for or undergoing grading. |
| `Cancelled` | `cancelled` | Exam cancelled before completion; excluded from Phase 14 summaries. |
| `Archived` | `archived` | Terminal historical state (read-only). |

### Allowed Transitions

| From State | Allowed Target States |
|---|---|
| `draft` | `scheduled`, `cancelled` |
| `scheduled` | `ready`, `draft`, `cancelled` |
| `ready` | `in_progress`, `scheduled`, `cancelled` |
| `in_progress` | `completed`, `cancelled` |
| `completed` | `archived` |
| `cancelled` | `archived` |
| `archived` | *(none — terminal)* |

```mermaid
stateDiagram-v2
    [*] --> draft
    draft --> scheduled
    draft --> cancelled
    scheduled --> ready
    scheduled --> draft
    scheduled --> cancelled
    ready --> in_progress
    ready --> scheduled
    ready --> cancelled
    in_progress --> completed
    in_progress --> cancelled
    completed --> archived
    cancelled --> archived
    archived --> [*]
```

---

## 2. Grading Lifecycle Machine (`GradingLifecycleMachine`)

- **Class:** `App\Modules\Examinations\StateMachines\GradingLifecycleMachine`
- **Enum:** `App\Modules\Examinations\Enums\GradingLifecycleStatus`
- **Model Column:** `exams.grading_status` (default: `not_started`)
- **History Machine Key:** `exam_state_histories.machine = 'grading'`

### States (`GradingLifecycleStatus`)

| Enum Case | Value | Description |
|---|---|---|
| `NotStarted` | `not_started` | No grading has begun for this exam. |
| `InProgress` | `in_progress` | Auto-grading, manual grading, or offline score entry is underway. |
| `Moderation` | `moderation` | Scores are under academic review, anomaly checks, or question correction. |
| `Approved` | `approved` | Scores approved by a moderator; eligible for Phase 14 read-only summary. |
| `Published` | `published` | Preliminary exam scores published to authorized audiences. |
| `Locked` | `locked` | Terminal locked state; no further grading or withdrawal permitted. |

### Allowed Transitions

| From State | Allowed Target States | Side Effects / Notes |
|---|---|---|
| `not_started` | `in_progress` | Begins grading workflow. |
| `in_progress` | `moderation`, `approved` | Can move to moderation review or directly to approved when moderation is not required. |
| `moderation` | `in_progress`, `approved` | Moderator may return to `in_progress` for regrading or approve scores. |
| `approved` | `published`, `moderation` | Transitioning to `published` stamps `exams.published_at` and `exams.published_by` (if not already set). |
| `published` | `locked`, `moderation` | **Audited withdrawal:** `published → moderation` requires a mandatory `reason` recorded in `exam_state_histories`. |
| `locked` | *(none — terminal)* | Permanently freezes grading state. |

```mermaid
stateDiagram-v2
    [*] --> not_started
    not_started --> in_progress
    in_progress --> moderation
    in_progress --> approved
    moderation --> in_progress
    moderation --> approved
    approved --> published
    approved --> moderation
    published --> locked
    published --> moderation: audited withdrawal (reason required)
    locked --> [*]
```

---

## 3. Attempt Lifecycle Machine (`AttemptLifecycleMachine`)

- **Class:** `App\Modules\Examinations\StateMachines\AttemptLifecycleMachine`
- **Enum:** `App\Modules\Examinations\Enums\AttemptLifecycleStatus`
- **Scope:** Implemented in Stage 13A as a pure state validator (`transition(AttemptLifecycleStatus $from, AttemptLifecycleStatus $to): AttemptLifecycleStatus`) and consumed by the Stage 13B Online Exam Engine (`exam_attempts`).

### States (`AttemptLifecycleStatus`)

| Enum Case | Value | Description |
|---|---|---|
| `NotStarted` | `not_started` | Attempt allocated but not yet entered by the student. |
| `InProgress` | `in_progress` | Student is actively taking the online exam. |
| `Submitted` | `submitted` | Student explicitly submitted the attempt before deadline. |
| `AutoSubmitted` | `auto_submitted` | Server submitted the attempt automatically when deadline elapsed. |
| `Graded` | `graded` | Attempt answers have been graded into `exam_question_scores` / `exam_scores`. |
| `Invalidated` | `invalidated` | Terminal state; attempt invalidated with reason. Row is retained (never recycled). |

### Allowed Transitions

| From State | Allowed Target States |
|---|---|
| `not_started` | `in_progress`, `invalidated` |
| `in_progress` | `submitted`, `auto_submitted`, `invalidated` |
| `submitted` | `graded`, `invalidated` |
| `auto_submitted` | `graded`, `invalidated` |
| `graded` | `invalidated` |
| `invalidated` | *(none — terminal)* |

```mermaid
stateDiagram-v2
    [*] --> not_started
    not_started --> in_progress
    not_started --> invalidated
    in_progress --> submitted
    in_progress --> auto_submitted
    in_progress --> invalidated
    submitted --> graded
    submitted --> invalidated
    auto_submitted --> graded
    auto_submitted --> invalidated
    graded --> invalidated
    invalidated --> [*]
```

---

## 4. State Transition Audit Log (`exam_state_histories`)

Every transition executed by `ExamLifecycleMachine::transition()` or `GradingLifecycleMachine::transition()` appends an immutable row to `exam_state_histories` (`App\Modules\Examinations\Models\ExamStateHistory`, `UPDATED_AT = null`):

| Column | Type | Notes |
|---|---|---|
| `id` | `bigint unsigned` PK | Auto-increment ID. |
| `exam_id` | `bigint unsigned` FK | References `exams.id` (cascade on delete). |
| `machine` | `varchar(20)` | `'exam'` or `'grading'`. |
| `from_status` | `varchar(30)` nullable | Prior enum value before transition. |
| `to_status` | `varchar(30)` | New enum value after transition. |
| `reason` | `text` nullable | Optional note; mandatory for audited withdrawals (`published → moderation`) and cancellations. |
| `actor_id` | `bigint unsigned` nullable FK | References `users.id` (null on delete). |
| `created_at` | `timestamp` | Automatically set to current timestamp; no `updated_at`. |

**Index:** `exam_state_histories_exam_machine_idx` on `(exam_id, machine, created_at)`.

---

## 5. Retake Exam Types, `attempts_allowed`, and `scoring_rule`

Retake eligibility and multi-attempt score aggregation are governed by two levels:

1. **Exam Type Level (`exam_types`):**
   - `exam_types.retake_allowed` (`boolean`, default `false`) controls whether exams of this type permit retakes or multiple attempts.
   - Additional behavioral flags on `exam_types`: `allows_online`, `allows_paper`, `needs_committees`, `needs_invigilators`, `auto_grading_allowed`, `separate_pass_mark`, `is_active`, and nullable `grading_component_id` (FK -> `grading_components.id`).

2. **Exam Level (`exams`):**
   - `exams.attempts_allowed` (`unsignedTinyInteger`, default `1`): Maximum number of valid attempts a student may take. When `exam_types.retake_allowed` is `false`, `attempts_allowed` remains `1`.
   - `exams.scoring_rule` (`App\Modules\Examinations\Enums\ExamScoringRule`, default `'best'`): Determines how multiple valid attempt scores are resolved into the student's single authoritative row in `exam_scores`:

| `ExamScoringRule` Case | Value | Aggregation Behavior |
|---|---|---|
| `Best` | `best` | Highest valid score across completed attempts (default). |
| `Latest` | `latest` | Most recently completed valid attempt score. |
| `First` | `first` | First completed valid attempt score. |
| `Average` | `average` | Arithmetic mean of all completed valid attempt scores (rounded to 2 decimal places). |

- Invalidated attempts (`AttemptLifecycleStatus::Invalidated`) are excluded from `scoring_rule` aggregation.
- Reopening an invalidated attempt creates a new attempt sequence rather than overwriting the invalidated record.

---

## 6. Supporting Period & Delivery Enums

- **`ExamPeriodStatus`** (`exam_periods.status`): `draft`, `active`, `closed`, `archived`.
- **`TimetableBehavior`** (`examination_settings.default_timetable_behavior`, `exam_periods.timetable_behavior`): `normal`, `flag_only` (default), `suspend_regular`.
- **`ExamDeliveryMode`** (`exams.delivery_mode`): `paper` (default), `online`.
