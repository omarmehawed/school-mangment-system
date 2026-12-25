# Phase 13 Initial Audit

**Date:** 2026-12-24  
**Module to add:** `app/Modules/Examinations` (`examinations`, core).  
**Depends on:** `learning`, `students`, `staff`, `school_setup`, `academic`, `attendance` (excuses and calendar), `auth`.

## Reuse map

| Existing piece | Decision |
|---|---|
| `questions`, `question_options` | **Reuse.** Homework and exams share them. Phase 13 adds the bank UI and three types. Do not create `exam_questions` as a second bank. |
| `HomeworkScoreSummaryService` | **Leave read-only.** Exams get a sibling `ExaminationScoreSummaryService`. Phase 14 reads both. |
| `subjects`, `school_classes`, `grade_levels`, `academic_years`, `academic_terms`, `branches` | **Reuse as foreign keys.** |
| `student_enrollments` | **Reuse** to decide who sits an exam. Seat numbers are a new table, not a change to `student_number`. |
| `classrooms` (`building`, `floor`, `room_number`, `capacity`) | **Reuse.** No exam-room master table. An exam room is a booking of a classroom. |
| `staff_profiles` and `scopeOnApprovedLeaveOnDate()` | **Reuse** for invigilators. Approved leave is a hard conflict. |
| `grading_components` | **Link** from exam type via nullable `grading_component_id` when the type counts toward a Phase 05 component. Do not copy component weights into the exam module. |
| `ChromiumPdfService`, `XlsxExporter` | **Reuse** for printouts and spreadsheets. |
| `notifications` table and database notifications from Phases 9, 11, and 12 | **Reuse** the same pattern. No notification center. |
| Student Affairs incidents | **Do not write** from an exam incident. Provide an explicit escalate action only. |
| `PermissionCatalog` examinations keys | **Keep** `examinations.view`, `examinations.create`, `examinations.publish`, `examinations.manage`. Add finer keys in a new catalog version. Do not rename the existing four. |

## Gaps Phase 13 must fill

- No examination tables, state machines, or screens exist.
- Question rows have no difficulty, tags, unit, or lesson columns. `extensible_meta` can hold extra structure, but filters need real columns: `difficulty`, `learning_unit_id` (nullable), `lesson_id` (nullable), `tags` (JSON).
- `QuestionType` is only `mcq`, `true_false`, `short_answer`, `essay`. Add `matching`, `fill_in_blank`, `numerical` on the same enum. Matching pairs and numerical tolerance live in `extensible_meta` so the table shape stays stable.
- Bank UI was never built (list, filters, preview, archive).
- No participation status exists for Phase 14 missing-score rules.
- No immutable paper snapshot exists. Homework snapshots (`homework_questions.question_snapshot`) are the pattern to copy, not the table to reuse.

## Question type registry

Objective types that auto-grade: `mcq`, `true_false`, `short_answer` (exact match), `numerical` (tolerance), `fill_in_blank` (ordered exact blanks), `matching` (pair map).

Human-graded: `essay`, and any objective item a moderator sends back to manual review.

New types register in `QuestionType` plus a grader class. The paper snapshot stores the type string and the scoring rule that was approved, so a later enum change cannot rewrite an old paper.

## What this phase must not create

- Official subject, term, or annual results.
- Report cards or promotion rows.
- A second classroom, student, or staff table.
- A second notification product.
- Docker files.
