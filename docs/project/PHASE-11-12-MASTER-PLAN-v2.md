# Phase 11 + Phase 12 Master Implementation Plan (v2)

**Stack**: Laravel 13, PHP 8.5, React 19 + TypeScript, Inertia 3, Tailwind 4, shadcn/ui, MySQL, Redis (Native Ubuntu, NO DOCKER)  
**Architecture**: Modular Monolith (`app/Modules/Attendance`, `app/Modules/Learning`)  
**Prerequisite Status**: Phase 10 (`app/Modules/Timetable`) is implemented and green — both **Daily** and **Period** attendance modes are active in Phase 11.

---

## What Changed vs Plan v1 (Addendum v2 Summary)

| Area | Plan v1 | Plan v2 (Updated) | Priority |
| --- | --- | --- | --- |
| **Role Landing UX (P11 & P12)** | Tabbed hubs opening on Overview/Queues | Each role opens on a **"Today" / "Now" / "Needs action"** action-first home (Teacher today's periods + action menu; Supervisor live "Now" board; Student Affairs single unified "Needs action" inbox with filter chips; Student/Guardian "This week" home) | **P1** |
| **Fast Register (P11)** | Blank register, manual submit only | `register_default_mode`: `prefill_present` (default) \| `blank`; student cards with photo & large tap targets; bulk actions; sticky Submit bar; **autosave draft every few seconds** + retry & "not saved yet" indicator (session-only, no persistent browser storage) | **P1** |
| **Day Closing (P11)** | Not explicitly separated | Dedicated **"Close the day"** view per branch showing every class's register state (submitted / missing / handed over); flags missing registers without auto-marking absent (`auto_mark_missing_as_absent` default OFF + warning) | **P1** |
| **Absence Follow-up Automation (P11)** | Threshold flags only | Automatically creates idempotent Phase 09 `follow_up_actions` (e.g. "Call guardian") when a student hits N consecutive or X total unexcused absences in a window | **P1** |
| **Attendance Views (P11)** | Tabular history | **Monthly color-coded calendar grid** (present/absent/late/excused/left early/no school) with tooltips on Student Profile & Guardian screen (list as secondary toggle); Gate view **"Leaving today"** | **P1** (Calendar) / **P2** (Gate View) |
| **Performance & Simplification (P11)** | `attendance_audit_logs` + 12 reports + approval always visible | Add materialized `attendance_daily_summaries`; **remove `attendance_audit_logs`** (reuse general audit + append-only history tables); `approved` session status OFF by default (`open -> submitted -> locked`); ship **6 core reports** (P1), defer remaining 6 (P2) | **P1** |
| **Authoring vs Delivery (P12A)** | Units & lessons owned by per-class `learning_spaces` | Units & lessons belong to a shared **content set** (`subject_id`, `grade_level_id`, `educational_system_id`, `academic_year_id`, reusing Phase 06 curriculum structures where suitable); per-class `lesson_publications` controls visibility & dates; "Publish to all my classes" dialog; "Copy content to new academic year" | **P1** |
| **Homework Types & Speed (P12A)** | `text \| file \| objective \| mixed` | Add **`no_submission`** (book homework) with `homework_completion_marks` tap-cycle grid (`done / partial / not_done`); **15-second Quick Homework modal**; multi-class creation linked by `homework_group_id`; **client-compressed multi-photo submission** with reorder/remove; **Grading Navigator** (Prev/Next + keyboard shortcuts + Save & Next); **Due-date crowding warning** | **P1** |
| **Notifications (P11 & P12A)** | Individual per-event notices | **Daily digest option** (default ON) grouping routine notices per student/guardian/day; urgent events (grade released, resubmission requested) stay immediate | **P1** |
| **System-Wide UX** | Per-page search only | **Global Search** in header (`Ctrl/Cmd+K`) with strict role/branch/class authorization; **Sidebar Badges** (60s cached scoped pending counters); consistent Student 360 tab order | **P1** (Search & Badges) / **P2** (360 Polish) |

---

## Execution & Staging Sequence

1. **Phase 11 (`app/Modules/Attendance`)** — Implement all P1 items + system-wide Global Search & Sidebar Badges → pass all 6 gates → deliver Phase 11 Final Report (with Addendum v2 item table).
2. **Phase 12A (`app/Modules/Learning`)** — Implement all 12A P1 items (including authoring/delivery split, `no_submission` completion grid, multi-class `homework_group_id`, photo compression, grading navigator, crowding warning, daily digest, Student/Guardian "This week" home) → pass all 6 gates → deliver 12A Final Report → **STOP and wait for `"continue 12B"`**.
3. **Phase 12B** — Rubrics, Learning Activities, Lesson Prerequisites (only after `"continue 12B"`).

---

## Adjusted Database Schema Summary

### Phase 11 (`app/Modules/Attendance`) — Additive Only
- **Extend `attendance_policies`**: `register_default_mode` (`prefill_present` default), `auto_lock_after_minutes`, `missing_attendance_alert_minutes`, `auto_mark_missing_as_absent` (`false`), `repeated_absence_window_days` (`30`), `consecutive_absence_followup_threshold` (`3`), `parent_early_departure_allowed` (`true`), `guardian_daily_digest_enabled` (`true`), `day_close_cutoff_time`.
- **New Tables**:
  - `attendance_sessions` (`branch_id`, `academic_year_id`, `school_class_id`, `session_date`, `session_type` [`daily|period`], `timetable_entry_id`, `subject_id`, `recorded_by`, `status` [`open|submitted|approved|locked`], `submitted_at/by`, `approved_at/by`, `locked_at/by`, `calendar_override_reason`, `reopen_count`)
  - `attendance_session_reopens` (append-only)
  - `attendance_records` (`attendance_session_id`, `student_id`, `student_enrollment_id`, `recorded_status` [`present|absent|late`], `arrival_time`, `delay_minutes`, `note`, `recorded_by`, `recorded_at`, `UNIQUE(attendance_session_id, student_id)`)
  - `attendance_daily_summaries` (`branch_id`, `school_class_id`, `summary_date`, `expected`, `present`, `absent`, `late`, `excused`, `not_recorded`, `left_early`, `is_day_closed`, `closed_by`, `closed_at`, `updated_at`, `UNIQUE(school_class_id, summary_date)`)
  - `attendance_excuses`
  - `authorized_pickups` (encrypted `national_id`, private photo)
  - `early_departure_requests` & `early_departure_exits` (`UNIQUE(early_departure_request_id)`)
  - `class_supervision_sessions` & `attendance_handovers`
  - `attendance_corrections` (append-only audit history)
- **Removed vs v1**: `attendance_audit_logs` (not created; use general audit + append-only history tables).

### Phase 12A (`app/Modules/Learning`) — Additive Only
- `learning_content_sets` (`subject_id`, `grade_level_id`, `educational_system_id` nullable, `academic_year_id`, `curriculum_id` nullable FK to Phase 06, `title`, `status`, `created_by`, `updated_by`)
- `learning_spaces` (`branch_id`, `academic_year_id`, `academic_term_id`, `school_class_id`, `subject_id`, `learning_content_set_id`, `status`, `description`, `settings`, `UNIQUE(school_class_id, subject_id, academic_year_id)`)
- `learning_units` (belongs to `learning_content_set_id`)
- `lessons` (belongs to `learning_content_set_id`, optional `learning_unit_id`, `updated_by` author trail)
- `lesson_publications` (`learning_space_id`, `lesson_id`, `status` [`draft|scheduled|published|hidden`], `publish_at`, `published_by`, `published_at`, `UNIQUE(learning_space_id, lesson_id)`)
- `learning_resources` & `lesson_resources`
- `questions` & `question_options` (shared model for Phase 13; no bank UI in 12A)
- `homework` (includes `homework_group_id` nullable UUID, `submission_type` including `no_submission`, nullable `max_score`)
- `homework_questions`, `homework_submissions`, `homework_submission_files` (with `display_order`), `homework_answers`, `homework_grading_logs`, `homework_completion_marks` (`homework_id`, `student_id`, `state` [`done|partial|not_done`], `note`, `points` nullable, `marked_by`, `marked_at`)
- `lesson_progress` (`UNIQUE(student_id, lesson_id)`)

---

## Permissions Additions (v2 Delta)
- Phase 11: `attendance.day_close`, `attendance.followups.manage`, `global_search.use` (in addition to the 22 core attendance/supervision/guardian permissions).
- Phase 12A: `learning_content.author`, `learning_content.author_all`, `learning_content.copy_year`, `homework.assign_multiple_classes`, `homework.mark_completion` (in addition to core learning/homework/question/progress/report permissions).

---

## Quality Gates (Required for Phase 11, Stage 12A, and Stage 12B)
1. `npm run types:check`
2. `npm run build`
3. `composer lint:check`
4. `composer types:check`
5. `php artisan test`
6. `php artisan app:health-check`
