# Homework Lifecycle

## Creation Modes
1. **15-Second Quick Homework Modal** (`learning/index.tsx` `<FormDialog>`): title, target class(es), due date, submission type, optional short instructions.
2. **Full Homework Editor** (`learning/homework-editor.tsx`): TipTap instructions, attachments, shared questions, late policy, max attempts.

## Multi-Class Grouping & Crowding Warning
- Selecting multiple classes creates one `homework` row per class linked by a shared UUID `homework_group_id`.
- `HomeworkService::bulkUpdateGroup()` allows bulk-editing title/instructions across the group **only before any submission exists**.
- `HomeworkService::checkDueDateCrowding()` checks `learning_settings.due_date_crowding_threshold` (default 3) and surfaces a non-blocking warning when a class already has N homework due on the same date.

## Submission Types & Book Homework (`no_submission`)
- Supported types: `text`, `file`, `objective`, `mixed`, `no_submission`.
- `no_submission` (book homework) requires no student upload; teachers use the tap-cycle completion grid (`not_done -> done -> partial`) stored in `homework_completion_marks`.

## Statuses & Automation
- Lifecycle: `draft -> scheduled -> published -> closed -> archived`.
- `max_score` is locked once any submission exists.
- `PublishScheduledLearningContentJob`, `CloseExpiredHomeworkJob`, and `NotifyHomeworkDueSoonJob` run idempotently via `routes/console.php`.
