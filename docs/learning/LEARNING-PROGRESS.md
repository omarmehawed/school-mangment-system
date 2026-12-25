# Learning Progress

## Lightweight Semantics
`lesson_progress` (`UNIQUE(student_id, lesson_id)`) records only:
- `first_viewed_at` (set once on first student lesson open)
- `last_viewed_at` (updated on subsequent opens)
- `completed_at` and `completion_source` (`student | teacher`)

No per-click telemetry or noisy event streams are stored.

## Distinct Metrics (Never Presented as Official Grades)
`LearningProgressService::spaceProgressForStudent()` explicitly distinguishes:
1. `published_lessons` vs. `viewed_lessons` vs. `completed_lessons`
2. `homework_assigned` vs. `homework_submitted` vs. `homework_graded`

These metrics power the Teacher Space Progress table, Student "This Week" & Subject cards, Guardian read-only view, and the Student Profile `Learning` tab (`students/show.tsx`).
