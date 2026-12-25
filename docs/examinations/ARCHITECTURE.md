# Examination Architecture (Stages 13A and 13B)

**Module:** `app/Modules/Examinations`  
**Registry key:** `examinations` (core, depends on `learning`, `students`, `staff`, `school_setup`).  
**UI:** one sidebar entry, `/examinations`, tabs inside the hub. Documented full-page exceptions: paper builder, online exam screen, grading screen, invigilator exam-day screen.

Teacher-authored text (exam title, instructions, question text, comments) is **one language**. Exam type and period names are institutional and stay bilingual.

## Three state machines

Each machine is its own class with an explicit transition map and a row in `examination_status_histories` or `exam_attempt_events`. Illegal transitions throw. No controller sets a status string directly.

### 1. Exam lifecycle — `ExamLifecycle`

`draft → scheduled → ready → in_progress → closed → grading → moderated → published → archived`

Also: `draft|scheduled|ready → cancelled`. `published → grading` only through an audited withdrawal, which returns the exam to `moderated` before a new publication. `archived` and `cancelled` are terminal.

### 2. Attempt lifecycle — Stage 13B, `AttemptLifecycle`

`not_started → in_progress → submitted | auto_submitted | expired | abandoned`

`in_progress|submitted|auto_submitted → invalidated` with a reason. Invalidated attempts stay in the database. A technical reopen creates the **next** attempt number; it does not recycle the old row.

### 3. Grading lifecycle — `GradingLifecycle`

`not_started → in_progress → submitted_for_review → approved`

`approved → in_progress` only when a moderator opens a regrade. The previous score row is copied into `exam_score_histories` first.

Publication is not a fourth grading status. It is an exam-lifecycle step that requires grading `approved` and a publication permission.

## Delivery modes

`online`, `paper`, `hybrid`. Hybrid uses the same paper snapshot. Online students get attempts. Paper students get participation plus manual or imported scores. A student is on one delivery path per exam, stored on `exam_participations.delivery_path`.

## Tables (additive migrations only)

### Stage 13A

| Table | Purpose |
|---|---|
| `exam_types` | Configurable types. Flags: `allows_online`, `allows_paper`, `needs_committees`, `needs_invigilators`, `retake_allowed`, `auto_grading_allowed`, `counts_toward_component`, `separate_pass_mark`. Optional `grading_component_id`. |
| `exam_periods` | Year, optional term, optional branch, grade-level id list, dates, status `draft\|open\|closed\|archived`, `affects_timetable` default **false**. |
| `examinations` | Code, type, period, year, term, branch, subject, single-language title, max score, optional pass mark, duration, window, delivery mode, instructions, `lifecycle_status`, `grading_status`, attempt limit, randomization flags, `normalize_to_max` boolean. |
| `examination_classes` | Target classes. Unique `(examination_id, school_class_id)`. |
| `examination_status_histories` | Machine name, from, to, reason, actor, timestamp. |
| `exam_papers` | Version per exam. Status `draft\|approved`. Approval timestamp and approver. |
| `exam_paper_sections` | Order, title, instructions. |
| `exam_paper_items` | Order, points, nullable source `question_id`, `snapshot` JSON. Snapshot is null only while the paper is draft. |
| `exam_room_bookings` | `examination_id`, `classroom_id`, start, end. Capacity checks use `classrooms.capacity`. |
| `exam_committees` | Branch, name, type, status, capacity. |
| `exam_committee_rooms` | Committee to classroom. |
| `exam_participations` | Unique `(examination_id, student_id)`. Status `expected\|present\|absent\|absent_excused\|withdrawn\|cancelled`. Reason, recorder, time. Nullable link to an attendance excuse. |
| `exam_seat_allocations` | Unique `(examination_id, student_id)`. Committee, classroom, **exam seat number**. Distinct from `students.student_number`. |
| `exam_allocation_histories` | From/to seat and room, reason, actor. |
| `exam_invigilator_duties` | Staff profile, role `primary\|assistant`, window, committee or room, duty attendance, replacement pointer and reason. |
| `exam_scores` | Unique `(examination_id, student_id)`. Raw score, max, normalized score, grading status, participation snapshot. Preliminary only. |
| `exam_score_lines` | Per paper item: awarded points, max, grader, note. |
| `exam_score_histories` | Append-only copy before every change. |
| `exam_moderation_records` | Reviewer, action, anomaly note, question-correction payload. |
| `exam_incident_types` | Configurable bilingual names. |
| `exam_incidents` | Exam, optional student, optional committee, type, description, time, staff member, private file paths, review status, resolution. |

### Question bank extension (same migration, additive columns)

On `questions`: nullable `difficulty` (`easy\|medium\|hard`), nullable `learning_unit_id`, nullable `lesson_id`, nullable `tags` JSON. Existing rows stay valid.

### Stage 13B

| Table | Purpose |
|---|---|
| `exam_attempts` | Unique `(examination_id, student_id, attempt_number)`. Status, server `started_at`, server `deadline_at`, `extra_minutes`, randomization `seed`, submission timestamps. |
| `exam_attempt_answers` | Unique `(exam_attempt_id, exam_paper_item_id)`. Answer JSON, `client_sequence`, `accepted_sequence`, server `saved_at`. |
| `exam_attempt_events` | Start, save, disconnect, reconnect, focus loss (only if the school setting is on), submit, invalidate, reopen, time extension. |
| `exam_accommodations` | Student, optional exam, multiplier or extra minutes, reason, grantor. Source hint: `students.requires_special_support`. |

## Conflict rules

A booking conflicts when the same person or room overlaps in time, including approved staff leave on that date. Checks:

- Student already has an exam in the window (via participation `expected` or `present` on another exam).
- Invigilator duty overlaps, or `StaffProfile::onApprovedLeaveOnDate` matches the exam date.
- Classroom booking overlaps.
- School calendar holiday or non-working day blocks scheduling unless an authorized override with a reason is stored on the history row.
- Room headcount cannot exceed `classrooms.capacity`. Reallocation re-checks capacity inside a transaction.

## Paper snapshot

On approval, inside one transaction:

1. Resolve manual items and random draws (filters: subject, unit, lesson, difficulty, tags, type, counts).
2. Copy question text, options, correct flags, explanation, points, and scoring rule into `exam_paper_items.snapshot`.
3. Set paper status to `approved` and reject further item edits.
4. Later edits to `questions` do not update snapshots. A new paper version is a new draft. Only one approved version is active.

Total item points must equal `examinations.max_score`, or `normalize_to_max` must be true. The snapshot records which rule was used.

Students never receive `is_correct`, explanation, or scoring keys. Staff review payloads may include them only with grading permission, and only after the attempt is no longer `in_progress`.

## Offline path

Paper exams do not create attempts. Staff record participation, then enter scores on a grid or import a validated workbook. Import stages rows, returns per-row errors, and writes scores only after an explicit accept. Acceptance is transactional and writes score history.

## Online path (13B)

- Entry requires allocation, participation not in `withdrawn|cancelled|absent`, attempt count below the limit, lifecycle `ready` or `in_progress`, and `now()` inside the window plus accommodation.
- `deadline_at = started_at + duration + extra_minutes`, using the application clock. The client displays the remaining seconds returned by the server.
- Autosave accepts a monotonic `client_sequence`. A sequence lower than or equal to `accepted_sequence` is an idempotent no-op. Equal payload retries return the saved answer.
- Auto-submit job and the request-time guard both call one idempotent `submitAttempt()` method.
- Question and option order is a shuffle of snapshot ids using the stored seed.
- Activity log wording in the UI says the log records activity. It does not claim to prevent cheating. No camera or microphone.

## Phase 14 contract

`ExaminationScoreSummaryService::forStudentExam(int $studentId, int $examinationId): array`

Returns only when grading status is `approved`:

- `student_id`, `examination_id`, `subject_id`, `school_class_id`, `academic_year_id`, `academic_term_id`
- `grading_component_id` (nullable, from the exam type)
- `raw_score`, `max_score`, `normalized_score`
- `participation_status`
- `approval_state` (`approved` or `published`)
- `source_ref` = `exam:{examination_id}`

Unapproved, cancelled, and invalidated-only records are omitted. Withdrawn publications stay approved but `approval_state` returns to `approved` and `published_at` is cleared. Phase 14 must not query `exam_scores` itself.

## Permissions to add (catalog version 13)

Keep the existing four `examinations.*` keys. Add:

- `examinations.types.manage`, `examinations.periods.manage`, `examinations.schedule`
- `examinations.papers.manage`, `examinations.papers.approve`
- `questions.bank.manage` (bank UI; `questions.view` and `questions.manage` remain for shared questions)
- `examinations.allocate`, `examinations.invigilate`, `examinations.invigilate.own`
- `examinations.grade`, `examinations.moderate`
- `examinations.incidents.manage`, `examinations.incidents.escalate`
- `examinations.publish` already exists; use it for preliminary publication. Add `examinations.publish.withdraw`
- `examinations.reports.view`, `examinations.reports.export`
- `examinations.attempts.monitor`, `examinations.attempts.override` (13B)
- `examinations.take` (student entry)

Scope:

- Teachers: exams for subjects and classes they are assigned to.
- Invigilators: committees on their duties only.
- Branch roles: `branch_id` match.
- Students: own participations only.

Default mapping: School Administrator gets every new name via the full catalog. Principal, Academic Supervisor, and Teacher receive view, schedule, grade, and report keys appropriate to the role list in `RoleCatalog`. Invigilator duties use a new optional role only if an existing teacher or staff role should not imply `examinations.invigilate.own`; otherwise grant `examinations.invigilate.own` to Teacher.

## Reports (13A, six)

Schedule, seat and committee lists, participation and completion, pending grading, preliminary scores, incidents. Each has a screen plus XLSX. Printable lists and seat slips use Chromium PDF.

## Tests that must exist before 13A is called done

Conflict prevention, capacity, allocation and reallocation history, snapshot immutability after a bank edit, participation statuses, import rejection and accept, grading history, moderation, publication and withdrawal, summary contract shape, branch and IDOR denial.

## Tests that must exist before 13B is called done

Server deadline, stale and duplicate autosave, recovery of the same attempt, auto-submit job called twice, accommodation minutes, seed stability, answer-key absence on student JSON, attempt limit, window closed, IDOR on another student’s attempt.

Concurrent load: a Pest script creates 200 attempts in-process against sqlite and asserts every autosave lands on the correct sequence. Document the run in `docs/examinations/ONLINE-ENGINE.md`. This is not a production load test.

## Stage order inside 13A

1. Registry, permissions, types, periods, lifecycle.  
2. Exam definition, targets, schedule conflicts.  
3. Bank UI and paper builder with snapshots.  
4. Room bookings, committees, seats, invigilators.  
5. Participation, offline entry, import.  
6. Grading, moderation, incidents, publication, summary service.  
7. Six reports, smoke matrix, docs, gates.

Do not start 13B until those gates are green.
