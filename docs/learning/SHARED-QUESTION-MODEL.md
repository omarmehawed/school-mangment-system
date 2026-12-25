# Shared Question Model (Phase 12A -> Phase 13)

## Purpose
Phase 12A introduces ONE shared question data model designed for reuse by **Homework (Phase 12A)** and **Examinations (Phase 13)**. Question Bank management UI (tags, difficulty filters, matching, fill-in-the-blank, reuse explorer) is deferred to Phase 13.

## Tables
- `questions`: `subject_id`, `type` (`mcq | true_false | short_answer | essay`), `extensible_meta` (JSON), `text` (single-language), `default_points`, `exact_match_answer` (optional exact-match for short answer), `explanation`, `created_by`, `status`.
- `question_options`: `question_id`, `text`, `is_correct`, `display_order`.
- `homework_questions`: `homework_id`, `question_id`, `points`, `display_order`, `question_snapshot` (JSON).

## Immutability & Answer Secrecy
- Attaching questions stores a JSON `question_snapshot` on `homework_questions` and blocks modifications once any student submission exists.
- `HomeworkGradingService::shouldRevealAnswers()` ensures `is_correct` and `explanation` are **never** included in student HTTP payloads before grades are released (or due date passes when configured).
