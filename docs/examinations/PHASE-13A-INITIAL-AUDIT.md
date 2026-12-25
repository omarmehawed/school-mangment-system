# Phase 13A Initial Audit (Examinations)

**Date:** 2026-12-25  
**Target Module:** `app/Modules/Examinations` (`examinations`, core)  
**Dependencies:** `school_setup` (Phase 05), `academic` (Phase 06), `staff` (Phase 07), `students` (Phase 08), `student_affairs` (Phase 09), `attendance` (Phase 11), `learning` (Phase 12A), `auth`.

This audit inspects every upstream table, model, scope, and service that Stage 13A reuses or integrates with, ensuring zero duplication and exact column/contract alignment.

---

## 1. Phase 05 (`SchoolSetup`) — Grading Components & Calendar

### Audited Models & Tables
- **`GradingPolicy`** (`app/Modules/SchoolSetup/Models/GradingPolicy.php`, table `grading_policies`):
  - Columns: `school_profile_id`, `academic_year_id`, `name_en`, `name_ar`, `grading_system` (`GradingSystem`), `stage_scope`, `min_score`, `max_score`, `passing_score`, `decimal_precision`, `rounding_rule`, `status`, `effective_from`, `effective_to`.
  - Relations: `scales()` (`GradingScale`), `components()` (`GradingComponent`).
  - **Stage 13A Usage:** Read-only reference (Stage 14 will add copy-on-write `version`/`parent_policy_id`).
- **`GradingComponent`** (`app/Modules/SchoolSetup/Models/GradingComponent.php`, table `grading_components`):
  - Columns: `grading_policy_id`, `name_en`, `name_ar`, `weight` (`decimal:2`), `sort_order`.
  - **Stage 13A Usage:** `exam_types.grading_component_id` holds a nullable FK to `grading_components.id`. Examinations never copy component weights or compute official term grades; `ExaminationScoreSummaryService` exposes approved exam scores keyed by `grading_component_id` for Phase 14.
- **`SchoolCalendarEvent`** (`app/Modules/SchoolSetup/Models/SchoolCalendarEvent.php`, table `school_calendar_events`):
  - Columns: `school_profile_id`, `branch_id`, `academic_year_id`, `name_en`, `name_ar`, `event_type` (`CalendarEventType`), `start_date`, `end_date`, `start_time`, `end_time`, `status`.
  - **Stage 13A Usage:** `ExamConflictValidationService` queries active holiday / non-working day events in `school_calendar_events` (scoped by `branch_id` / school-wide `branch_id IS NULL`) to warn or block exam scheduling on holidays.

---

## 2. Phase 06 (`Academic`) — Classrooms & Academic Structure

### Audited Models & Tables
- **`Classroom`** (`app/Modules/Academic/Models/Classroom.php`, table `classrooms`):
  - Columns: `branch_id`, `name`, `code`, `building`, `floor`, `room_number`, `room_type` (`ClassroomType`), `capacity` (`integer`), `facilities` (JSON), `description`, `status` (`RecordStatus`).
  - **Stage 13A Usage:** Reused directly as the physical room master. **Do NOT create a duplicate rooms table.**
  - `exam_committee_rooms` references `classrooms.id` and adds **`exam_capacity`** (`unsignedInteger`), validated so `exam_capacity <= classrooms.capacity` (accounting for exam spacing).
  - `ExamConflictValidationService` prevents overlapping bookings of the same `classroom_id` across concurrent exams.
- **`Subject`, `GradeLevel`, `SchoolClass`**: Reused as FKs. Target classes for an exam are stored in normalized pivot **`exam_target_classes`** (`exam_id`, `school_class_id`); target grade levels for an exam period are stored in **`exam_period_grade_levels`** (`exam_period_id`, `grade_level_id`).

---

## 3. Phase 07 (`Staff`) — Staff Profiles, Leave & Teaching Assignments

### Audited Models & Tables
- **`StaffProfile`** (`app/Modules/Staff/Models/StaffProfile.php`, table `staff_profiles`):
  - Verified leave helpers on `StaffProfile`:
    - `isOnApprovedLeaveOn(\DateTimeInterface|string $date): bool`
    - `scopeOnApprovedLeaveOnDate(Builder $query, Carbon|string $date): Builder`
  - **Stage 13A Usage:** Invigilators reference `staff_profiles.id`. `ExamConflictValidationService` uses `StaffProfile::isOnApprovedLeaveOn()` / `scopeOnApprovedLeaveOnDate()` as a hard conflict check so staff on approved leave cannot be assigned as invigilators.
- **`LeaveRequest`** (`app/Modules/Staff/Models/LeaveRequest.php`, table `leave_requests`):
  - Columns: `staff_profile_id`, `leave_type_id`, `start_date`, `end_date`, `is_half_day`, `days_count`, `status` (`LeaveRequestStatus`).
  - **Note:** The approved-leave query scope lives on `StaffProfile`, not `LeaveRequest` (and `ApprovedLeaveTeacherAbsenceQuery` binds `TeacherAbsenceQueryContract` in Attendance).
- **`TeachingAssignment`** (`app/Modules/Staff/Models/TeachingAssignment.php`, table `teaching_assignments`):
  - Columns: `teacher_profile_id`, `subject_id`, `school_class_id`, `academic_year_id`, `academic_term_id`, `assignment_role`, `is_active`, `status`, `effective_from`, `effective_to`.
  - **Stage 13A Usage:** Used to scope teacher access to exams/grading for their assigned subjects/classes and to flag potential conflict-of-interest when assigning subject teachers as invigilators for their own subject's exam.

---

## 4. Phase 08 (`Students`) — Enrollments & Guardians

### Audited Models & Tables
- **`StudentEnrollment`** (`app/Modules/Students/Models/StudentEnrollment.php`, table `student_enrollments`):
  - Columns: `student_id`, `academic_year_id`, `branch_id`, `grade_level_id`, `school_class_id`, `enrollment_number`, `enrollment_source`, `enrollment_date`, `start_date`, `end_date`, `enrollment_status` (`EnrollmentStatus`).
  - **Stage 13A Usage:** Single source of truth for eligible students per `school_class_id` and `academic_year_id`.
  - `ExamParticipationSyncService` automatically generates `expected` rows in `exam_participations` (linked to `student_enrollment_id`) from `exam_target_classes` / `exam_seat_allocations` and keeps them synchronized when enrollments are added, transferred, or withdrawn.
  - Exam seat numbers live in `exam_seat_allocations` (with append-only `exam_seat_allocation_events`), never mutating `students.student_number`.
- **`StudentGuardian`** (`app/Modules/Students/Models/StudentGuardian.php`, table `student_guardians`):
  - Columns: `student_id`, `guardian_id`, `relationship_type`, `is_primary_contact`, `is_emergency_contact`, `can_pick_up`, `can_view_academic`, `can_view_financial`, `has_legal_custody`, `can_receive_school_communications`, `lives_with_student`, `effective_from`, `effective_to`.
  - **Stage 13A Usage:** `ExaminationNotificationService` respects `can_receive_school_communications` and `can_view_academic` (and Stage 15's `portal_access_blocked` once added) when dispatching guardian notifications.

---

## 5. Phase 09 (`StudentAffairs`) & Notifications — Behavioral Incidents & Database Notifications

### Audited Models & Tables
- **`BehavioralIncident`** (`app/Modules/StudentAffairs/Models/BehavioralIncident.php`, table **`behavioral_incidents`**):
  - Columns: `incident_number`, `incident_category_id`, `incident_type_text`, `incident_date`, `incident_time`, `location`, `description`, `reported_by`, `reported_at`, `severity`, `initial_action_taken`, `status` (`IncidentStatus`), `is_restricted`, `related_case_id`.
  - Pivot: `behavioral_incident_students` (`student_id`, `student_enrollment_id`, `involvement_type`, `student_specific_notes`, `review_status`).
  - **Stage 13A Usage:** `exam_incidents` stores exam-day anomalies independently and includes a nullable `escalated_behavioral_incident_id` FK to `behavioral_incidents.id`. Escalation is strictly an explicit manual action; exam incidents never auto-create behavioral or disciplinary records.
- **Notifications (`notifications` table, `2026_12_22_235812_create_notifications_table.php`)**:
  - Existing pattern verified across `ParentSummonsNotification` (Phase 09), `AttendanceEventNotification` / `AttendanceNotificationService` (Phase 11), and `LearningEventNotification` / `LearningNotificationService` (Phase 12A).
  - **Stage 13A Usage:** Follow the identical `Notification` (`via(): ['database']`) + `ExaminationNotificationService` pattern for domain events (`exam scheduled`, `seat assigned`, `scores published`). No separate notification engine; external channels wait for Phase 16.

---

## 6. Phase 12A (`Learning`) — Shared Question Bank & Homework Contract

### Audited Models & Enums
- **`Question`** (`app/Modules/Learning/Models/Question.php`, table `questions`):
  - Current columns: `subject_id`, `type` (`QuestionType`), `extensible_meta` (JSON), `text`, `default_points` (`decimal:2`), `exact_match_answer`, `explanation`, `created_by`, `status`.
  - **Stage 13A Additive Extension:** Add `learning_unit_id` (nullable FK to `learning_units`), `lesson_id` (nullable FK to `lessons`), and `difficulty` (`easy|medium|hard`, nullable/default `medium`). Add normalized **`question_tags`** (`id`, `name`, `slug`) + **`question_question_tag`** (`question_id`, `question_tag_id`) pivot table (no `tags` JSON array).
- **`QuestionOption`** (`app/Modules/Learning/Models/QuestionOption.php`, table `question_options`):
  - Columns: `question_id`, `text`, `is_correct` (`boolean`), `display_order` (`integer`).
  - **Stage 13A Usage:** Reused directly for MCQ and True/False options; matching pairs, fill-in-the-blank answers, and numerical tolerances use `questions.extensible_meta`.
- **`QuestionType`** (`app/Modules/Learning/Enums/QuestionType.php`):
  - Current cases: `mcq`, `true_false`, `short_answer`, `essay`.
  - **Stage 13A Additive Extension:** Add `matching`, `fill_in_blank`, `numerical`.
- **`HomeworkScoreSummaryService`**: Left untouched as Phase 12A's contract; Stage 13A builds sibling `ExaminationScoreSummaryService` with an aligned read-only contract for Phase 14.

---

## 7. Normalization & Boundary Checklist for Stage 13A

| Area | Stage 13A Design Rule |
|---|---|
| Target classes / period grade levels / question tags | Normalized pivot tables (`exam_target_classes`, `exam_period_grade_levels`, `question_tags` + `question_question_tag`). No JSON relationship arrays. |
| Paper snapshots & section layout | JSON allowed **only** for `exam_paper_versions.frozen_snapshot` (immutable once approved) and `exam_paper_versions.sections`. |
| Seat reallocations | Append-only `exam_seat_allocation_events` table (no `reallocation_history` JSON). |
| Per-question grading | Normalized `exam_question_scores` (`exam_score_id`, `question_id`, `points`, `status`, `grader_id`) instead of `question_scores` JSON; powers question cancellation, recalculation, and item analysis. |
| Retakes & scoring rules | `exams.attempts_allowed` + `exams.scoring_rule` (`best|latest|first|average`) applied when producing `exam_scores`. |
| Room capacity | `exam_committee_rooms.exam_capacity <= classrooms.capacity`. |
| Participation tracking | Auto-generated from targets/allocations and synced on enrollment changes. |
| Out of scope for 13A | Online attempts/autosave (13B), official subject/term/annual results & promotion (14), student/parent portals (15), external notification channels (16). |
