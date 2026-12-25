# Question Bank & Immutable Exam Papers (Stage 13A)

**Module:** `app/Modules/Examinations` (extending `app/Modules/Learning`)  
**Migrations:** `2026_12_25_100001_extend_questions_and_create_question_tags_tables.php`, `2026_12_25_100004_create_exam_papers_and_versions_tables.php`

Stage 13A reuses the Phase 12A shared question model (`questions` and `question_options`) directly without creating a parallel question bank table. All schema extensions are strictly additive.

---

## 1. Reuse & Extension of Phase 12A Shared Question Model

### Reused Tables (`app/Modules/Learning`)
- **`questions`** (`App\Modules\Learning\Models\Question`):
  - Existing Phase 12A columns: `id`, `subject_id`, `type`, `extensible_meta` (JSON), `text`, `default_points` (`decimal(6,2)`), `exact_match_answer`, `explanation`, `created_by`, `status`, timestamps.
  - **Stage 13A Additive Columns:**
    | Column | Type | Notes |
    |---|---|---|
    | `learning_unit_id` | `bigint unsigned` nullable FK | References `learning_units.id` (null on delete). Links question to a curriculum/learning unit. |
    | `lesson_id` | `bigint unsigned` nullable FK | References `lessons.id` (null on delete). Links question to a specific lesson. |
    | `difficulty` | `varchar(20)` default `'medium'` | Cast to `App\Modules\Examinations\Enums\QuestionDifficulty` (`easy`, `medium`, `hard`). Indexed via `questions_subject_difficulty_status_idx` on `(subject_id, difficulty, status)`. |
- **`question_options`** (`App\Modules\Learning\Models\QuestionOption`):
  - Reused directly for MCQ and True/False choices (`question_id`, `text`, `is_correct`, `display_order`).

---

## 2. Normalized Question Tags (`question_tags` & `question_tag_pivot`)

Tags are stored in normalized relational tables rather than a JSON array column:

- **`question_tags`** (`App\Modules\Examinations\Models\QuestionTag`):
  - `id` (PK)
  - `name` (`varchar(100)`, unique)
  - `slug` (`varchar(120)`, unique)
  - `created_at`, `updated_at`
- **`question_tag_pivot`**:
  - `id` (PK)
  - `question_id` (FK -> `questions.id`, cascade on delete)
  - `question_tag_id` (FK -> `question_tags.id`, cascade on delete)
  - `created_at`, `updated_at`
  - Unique constraint: `question_tag_pivot_q_tag_uq` on `(question_id, question_tag_id)`.

`Question::tags()` exposes the `BelongsToMany` relationship to `QuestionTag`.

---

## 3. Question Types (`QuestionType`)

`App\Modules\Learning\Enums\QuestionType` was extended additively in Stage 13A with three new types while keeping all four Phase 12A types intact:

| Enum Case | Value | Phase | Auto-Gradable | Answer Key Storage |
|---|---|---|---|---|
| `Mcq` | `mcq` | 12A | Yes | `question_options` (`is_correct = true`) |
| `TrueFalse` | `true_false` | 12A | Yes | `question_options` (`is_correct = true`) |
| `ShortAnswer` | `short_answer` | 12A | Optional (exact match) | `questions.exact_match_answer` |
| `Essay` | `essay` | 12A | No (manual rubric) | Manual grading via `exam_question_scores` |
| `Matching` | `matching` | **13A** | Yes | `questions.extensible_meta` (pair mapping: left/right prompt-match pairs) |
| `FillInBlank` | `fill_in_blank` | **13A** | Yes | `questions.extensible_meta` (ordered accepted answers per blank, optional case-insensitivity) |
| `Numerical` | `numerical` | **13A** | Yes | `questions.extensible_meta` (expected numeric value + optional tolerance/range) |

---

## 4. Versioned Exam Papers (`exam_papers` & `exam_paper_versions`)

### `exam_papers` (`App\Modules\Examinations\Models\ExamPaper`)

| Column | Type | Notes |
|---|---|---|
| `id` | `bigint unsigned` PK | |
| `exam_id` | `bigint unsigned` FK | References `exams.id` (cascade on delete). Indexed (`exam_papers_exam_idx`). |
| `title` | `varchar(255)` nullable | Single-language teacher-authored paper title. |
| `instructions` | `text` nullable | Single-language exam paper instructions. |
| `current_version_number` | `smallint unsigned` | Defaults to `1`. Tracks the latest version number. |
| `created_by` | `bigint unsigned` nullable FK | References `users.id` (null on delete). |

### `exam_paper_versions` (`App\Modules\Examinations\Models\ExamPaperVersion`)

| Column | Type | Notes |
|---|---|---|
| `id` | `bigint unsigned` PK | |
| `exam_paper_id` | `bigint unsigned` nullable FK | References `exam_papers.id` (cascade on delete). |
| `exam_id` | `bigint unsigned` FK | References `exams.id` (cascade on delete). |
| `version_number` | `smallint unsigned` | Defaults to `1`. Unique per exam (`exam_paper_versions_exam_ver_uq`). |
| `status` | `varchar(20)` | `draft`, `approved`, or `archived`. Indexed with `exam_id` (`exam_paper_versions_exam_status_idx`). |
| `sections_layout` | `json` nullable | Ordered section definitions and selected question IDs/point overrides while drafting. |
| `normalize_to_max_score` | `boolean` | Default `true` (seeded from `examination_settings.auto_normalize_paper_points`). |
| `total_points` | `decimal(8,2)` | Sum of raw question points on the paper version. |
| `frozen_snapshot` | `longtext` nullable (cast `array`) | Immutable JSON snapshot generated at approval time. |
| `approved_by` | `bigint unsigned` nullable FK | References `users.id` (null on delete). |
| `approved_at` | `timestamp` nullable | Server timestamp when paper version was approved. |

---

## 5. Paper Building, Point Normalization & Immutable `frozen_snapshot`

1. **Question Selection:**
   - Authors can pick questions manually from the shared bank or run a filtered random draw by `subject_id`, `learning_unit_id`, `lesson_id`, `difficulty`, `type`, and `question_tags`.
2. **Points Validation & Normalization:**
   - If `normalize_to_max_score` is `false`, `total_points` must exactly equal `exams.max_score` before approval.
   - If `normalize_to_max_score` is `true`, `total_points` may differ from `exams.max_score`, and grading computes `normalized_score = (raw_score / total_points) * exams.max_score`.
3. **Approval & Immutability (`frozen_snapshot`):**
   - Approving a paper version (requires `examinations.papers.approve`) executes transactionally:
     - Materializes every section, question (`id`, `type`, `text`, `difficulty`, `points`, `exact_match_answer`, `extensible_meta`, `explanation`), and all `question_options` (`id`, `text`, `is_correct`, `display_order`) into `exam_paper_versions.frozen_snapshot`.
     - Records `status = 'approved'`, `approved_by`, and `approved_at`.
     - Archives any previously approved version for the same exam.
   - **Immutability guarantee:** Once `status = 'approved'`, `sections_layout` and `frozen_snapshot` cannot be mutated. Subsequent edits to live `questions` or `question_options` in the question bank **never** alter an approved exam paper. To change an approved paper, an author creates a new `draft` version (`version_number + 1`).
4. **Answer Secrecy:**
   - Printable exam papers and student-facing payloads (Stage 13B) strip `is_correct`, `exact_match_answer`, `explanation`, and answer keys from `frozen_snapshot`. Only authorized graders/moderators receive answer keys.
