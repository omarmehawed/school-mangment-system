# Grading, Moderation, Incidents & Phase 14 Contract (Stage 13A)

**Module:** `app/Modules/Examinations`  
**Migration:** `2026_12_25_100006_create_exam_scores_grading_and_incidents_tables.php`

Stage 13A handles preliminary exam scoring, normalized per-question grading, moderation, question cancellation/correction, exam-day incident management, and a strict **read-only contract** for Phase 14 (Grades & Results). Stage 13A **never** writes official term grades, GPAs, or promotion decisions.

---

## 1. Score Tables & Normalization

### `exam_scores` (`App\Modules\Examinations\Models\ExamScore`)
Stores one aggregated preliminary score row per `(exam_id, student_id)`:

| Column | Type | Notes |
|---|---|---|
| `id` | `bigint unsigned` PK | |
| `exam_id` | `bigint unsigned` FK | References `exams.id` (cascade on delete). |
| `student_id` | `bigint unsigned` FK | References `students.id` (cascade on delete). |
| `raw_score` | `decimal(8,2)` nullable | Sum of non-cancelled `exam_question_scores.points_awarded` (or imported offline raw score). |
| `normalized_score` | `decimal(8,2)` nullable | Scaled to `exams.max_score` when `normalize_to_max_score` is enabled; otherwise equals `raw_score`. |
| `grader_id` | `bigint unsigned` nullable FK | References `users.id` (null on delete). |
| `anonymous_code` | `varchar(64)` nullable | Blind grading identifier when anonymous grading is enabled. Indexed (`exam_scores_exam_anon_idx`). |
| `status` | `varchar(20)` | Cast to `ExamScoreStatus`: `draft`, `graded`, `moderated`, `approved` (default `'draft'`). |
| `graded_at` | `timestamp` nullable | Timestamp when grading completed. |

**Constraints:** Unique `exam_scores_exam_student_uq` on `(exam_id, student_id)`.

### Normalized Per-Question Scores (`exam_question_scores`)
Replaces any JSON question-score map with a normalized relational table (`App\Modules\Examinations\Models\ExamQuestionScore`):

| Column | Type | Notes |
|---|---|---|
| `id` | `bigint unsigned` PK | |
| `exam_score_id` | `bigint unsigned` FK | References `exam_scores.id` (cascade on delete). |
| `question_id` | `bigint unsigned` FK | References `questions.id` (cascade on delete). |
| `points_awarded` | `decimal(6,2)` nullable | Awarded points for this question. |
| `max_points` | `decimal(6,2)` | Default `1.00`. Maximum possible points from the approved paper snapshot. |
| `status` | `varchar(20)` | Cast to `ExamQuestionScoreStatus`: `pending`, `graded`, `cancelled`, `adjusted`. |
| `grader_id` | `bigint unsigned` nullable FK | References `users.id` (null on delete). |
| `note` | `text` nullable | Grader or moderator comment. |

**Constraints:** Unique `exam_question_scores_score_q_uq` on `(exam_score_id, question_id)`.

---

## 2. Append-Only Grading Audit Log (`exam_grading_logs`)

Every score entry, auto-grade run, manual adjustment, moderation edit, question cancellation, or offline import writes an immutable entry to `exam_grading_logs` (`App\Modules\Examinations\Models\ExamGradingLog`, `UPDATED_AT = null`):

| Column | Type | Notes |
|---|---|---|
| `id` | `bigint unsigned` PK | |
| `exam_score_id` | `bigint unsigned` FK | References `exam_scores.id` (cascade on delete). |
| `question_id` | `bigint unsigned` nullable FK | References `questions.id` (null on delete) for question-level changes. |
| `actor_id` | `bigint unsigned` nullable FK | References `users.id` (null on delete). |
| `action` | `varchar(50)` | Action key (e.g., `auto_graded`, `manual_graded`, `imported`, `moderated`, `question_cancelled`, `question_adjusted`, `recalculated`). |
| `old_score` | `decimal(8,2)` nullable | Previous score prior to the change. |
| `new_score` | `decimal(8,2)` nullable | New score after the change. |
| `reason` | `text` nullable | Mandatory for moderation adjustments, question cancellations, and score overrides. |
| `created_at` | `timestamp` | Append-only event timestamp. |

**Index:** `exam_grading_logs_score_created_idx` on `(exam_score_id, created_at)`.

---

## 3. Anonymous Grading, Moderation & Question Cancellation

1. **Anonymous Grading:**
   - Controlled per branch (or school default) by `examination_settings.anonymous_grading_enabled`.
   - When enabled, `exam_scores.anonymous_code` is generated for each student's paper and displayed in the grading workspace instead of the student's name and `student_number` until moderation/publication.
2. **Objective Auto-Grading & Manual Grading:**
   - Auto-grading evaluates `mcq`, `true_false`, `matching`, `fill_in_blank`, and `numerical` questions against the approved `exam_paper_versions.frozen_snapshot`.
   - Manual grading supports both **by-question** (ideal for anonymous grading) and **by-student** views, as well as offline score entry and validated XLSX/CSV import with per-row error reporting before transactional commit.
3. **Question Cancellation & Recalculation:**
   - If a moderator identifies a flawed question during review (`examinations.grading.moderate`), they can cancel the question across the exam:
     - Affected `exam_question_scores` rows transition to `ExamQuestionScoreStatus::Cancelled` (or `Adjusted` when awarding full credit/re-keying).
     - Original scores are preserved in `exam_grading_logs` with the moderator's `reason`.
     - `exam_scores.raw_score` and `exam_scores.normalized_score` are recalculated transactionally for all affected students using the remaining active max points and `normalize_to_max_score` setting.
4. **Publication & Audited Withdrawal:**
   - Preliminary publication transitions `exams.grading_status` from `approved → published` (requires `examinations.publish`) and notifies eligible students and guardians (`can_receive_school_communications = true`).
   - Withdrawing published scores transitions `published → moderation` with a mandatory `reason` logged in `exam_state_histories`.

---

## 4. Exam Incidents & Manual Escalation to Student Affairs

### `exam_incidents` (`App\Modules\Examinations\Models\ExamIncident`)

| Column | Type | Notes |
|---|---|---|
| `id` | `bigint unsigned` PK | |
| `exam_id` | `bigint unsigned` FK | References `exams.id` (cascade on delete). |
| `exam_committee_id` | `bigint unsigned` nullable FK | References `exam_committees.id` (null on delete). |
| `student_id` | `bigint unsigned` nullable FK | References `students.id` (null on delete). |
| `incident_type` | `varchar(60)` | Exam-day anomaly classification (e.g., cheating attempt, late arrival, disruption, technical issue). |
| `description` | `text` | Detailed report of the incident. |
| `evidence_path` | `varchar(500)` nullable | Private storage path for supporting evidence (served only via authorized download). |
| `status` | `varchar(20)` | Cast to `ExamIncidentStatus`: `open`, `under_review`, `resolved` (default `'open'`). |
| `resolution_note` | `text` nullable | Resolution summary recorded by the reviewer. |
| `escalated_behavior_incident_id` | `bigint unsigned` nullable FK | References Phase 09 `behavioral_incidents.id` (null on delete). |
| `reported_by` | `bigint unsigned` nullable FK | References `users.id` (null on delete). |

### Strict Boundary with Phase 09 (`StudentAffairs`)
- Recording an `exam_incidents` row **never** automatically creates a `behavioral_incidents` or disciplinary record.
- Escalation to Student Affairs is strictly an **explicit manual action** (`examinations.incidents.manage`) that creates a Phase 09 `BehavioralIncident` (linking the student via `behavioral_incident_students`) and stores the resulting ID in `exam_incidents.escalated_behavior_incident_id`.

---

## 5. Read-Only Phase 14 Contract (`ExaminationScoreSummaryService`)

### Purpose
Mirroring Phase 12A's `HomeworkScoreSummaryService`, Stage 13A exposes a **read-only** service contract so Phase 14 (Grades & Results) can aggregate approved examination scores into official subject/term grades without ever querying `exam_scores` directly.

### Service Entry Point
`App\Modules\Examinations\Services\ExaminationScoreSummaryService`

Primary query parameters:
- `int $studentId`
- `int $subjectId`
- `int $academicYearId`
- `?int $academicTermId = null`
- `?int $gradingComponentId = null` (matches `exam_types.grading_component_id`)

### Return Shape (per approved exam item & summary)
```php
[
    'student_id' => int,
    'subject_id' => int,
    'academic_year_id' => int,
    'academic_term_id' => ?int,
    'grading_component_id' => ?int,
    'items' => [
        [
            'exam_id' => int,
            'exam_code' => string,
            'exam_title' => string,
            'exam_type_id' => int,
            'grading_component_id' => ?int,
            'raw_score' => ?float,
            'max_score' => float,
            'normalized_score' => ?float,
            'pass_mark' => float,
            'participation_status' => string, // ExamParticipationStatus value
            'approval_state' => 'approved' | 'published' | 'locked',
            'source_ref' => string, // e.g. "exam:{exam_id}"
        ],
    ],
    'earned_points' => float,
    'max_points' => float,
    'normalized_percentage' => ?float, // null when max_points == 0
]
```

### Contract Rules
1. **Approved-Only Inclusion:** Only exams whose `grading_status` is in `[approved, published, locked]` and whose `status` is not `cancelled` are included. Draft, in-progress, moderation, and cancelled exams are omitted.
2. **Component Linkage:** `exam_types.grading_component_id` maps each exam to its Phase 05 `grading_components` weight without copying or duplicating weights inside Examinations.
3. **No Direct Table Coupling:** Phase 14 must consume `ExaminationScoreSummaryService` rather than querying `exam_scores` or `exam_question_scores` directly.
4. **No Official Grade Writes:** Stage 13A never writes to Phase 14 result, report card, or promotion tables.
