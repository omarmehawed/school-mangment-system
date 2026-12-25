# Submissions & Grading

## Student Submission Integrity
- `homework_submissions` enforces `UNIQUE(homework_id, student_id, attempt_number)` and links `student_enrollment_id` so history survives class transfers or promotion.
- Active class enrollment is validated server-side; cross-class or draft-homework ID tampering is rejected (`403` / validation error).
- `is_late` is computed strictly on the backend using the school's configured timezone (`SchoolLocalizationSetting`).
- Multi-photo submissions are compressed client-side (`compressImageIfNeeded`), stored privately on `local`, and ordered via `homework_submission_files.display_order`.

## Auto-Grading & Manual Grading Navigator
- Objective questions (`mcq`, `true_false`, and `short_answer` with `exact_match_answer`) are auto-graded on submission.
- Manual grading validates `0 <= earned_score <= max_score`, appends an immutable record to `homework_grading_logs`, and supports `graded`, `returned`, and `resubmission_required`.
- The Grading Navigator modal (`learning/index.tsx`) provides Prev/Next navigation, `ArrowLeft`/`ArrowRight` keyboard shortcuts, and `Save & Next`.

## Grade Release & Urgent Notifications
- Grades and feedback remain hidden from students and guardians until released (`released_at` / `grades_released_at`).
- Releasing grades or requesting resubmission dispatches an **urgent** `LearningEventNotification` that bypasses the daily digest.
