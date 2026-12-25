# Learning Spaces & Authoring vs. Delivery Model

## Core Separation (Addendum v2 §2.1)
Phase 12A separates **shared content authoring** from **per-class delivery**:
- **Authoring (`learning_content_sets`)**: Keyed by `(subject_id, grade_level_id, optional educational_system_id, academic_year_id)` with an optional link (`curriculum_id`) to Phase 06 `curricula`. Units and lessons live here. One edit updates the lesson text across all classes sharing the content set.
- **Delivery (`learning_spaces` + `lesson_publications`)**: Unique per `(school_class_id, subject_id, academic_year_id)`. Each space links to its `learning_content_set_id` and controls per-class lesson visibility (`draft`, `scheduled`, `published`, `hidden`, `publish_at`).

## No Parallel Teacher-Assignment Table
Teachers and assistants are **never** stored on `learning_spaces`. `LearningScopeService` resolves space access and content authoring authority directly from Phase 07 `teaching_assignments`.

## Synchronization, Archiving & Next-Year Copy
- `LearningSpaceSyncService::syncFromTeachingAssignments()` idempotently derives missing `learning_content_sets` and `learning_spaces` from active `teaching_assignments`.
- `archiveForClosedYear()` marks closed academic years read-only (`status = archived`).
- `copyContentSetToYear()` copies units, lessons (as drafts), resource links (without duplicating stored files), and optional draft homework without due dates into a new academic year.
