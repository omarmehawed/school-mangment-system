# Homework Score Summary Contract (Phase 12A -> Phase 14)

## Purpose
Phase 12A (Learning Management) **never writes official academic grades or results**. Instead, it exposes a read-only service contract that Phase 14 (Grades & Results) consumes when computing homework component scores.

## Service Entry Point
`App\Modules\Learning\Services\HomeworkScoreSummaryService::forStudentSubject(int $studentId, int $subjectId, int $schoolClassId, int $academicYearId, ?int $academicTermId = null): array`

## Return Shape
```php
[
    'student_id' => int,
    'subject_id' => int,
    'school_class_id' => int,
    'academic_year_id' => int,
    'academic_term_id' => ?int,
    'missing_policy' => 'zero' | 'excluded',
    'earned_points' => float,
    'max_points' => float,
    'normalized_percentage' => ?float, // null when max_points == 0
    'assigned_count' => int,
    'submitted_count' => int,
    'missing_count' => int,
    'completion_rate' => float, // 0..100
]
```

## Business Rules
1. **Included Homework**: Only `published` and `closed` homework for the `(school_class_id, subject_id, academic_year_id, optional academic_term_id)` context.
2. **Missing Homework Policy (`learning_settings.missing_homework_policy`)**:
   - `zero` (default): unsubmitted graded homework adds `max_score` to `max_points` and `0` to `earned_points`.
   - `excluded`: unsubmitted homework is excluded from `max_points` and `earned_points`, while still counted in `missing_count` and `completion_rate`.
3. **Book Homework (`submission_type = 'no_submission'`)**:
   - If `max_score === null`: **excluded from score summaries** (`earned_points` and `max_points`), while still counted in `assigned_count`, `submitted_count` (when `state` is `done` or `partial`), and `completion_rate`.
   - If `max_score !== null`: uses `homework_completion_marks.points` when recorded, or applies the missing homework policy.
