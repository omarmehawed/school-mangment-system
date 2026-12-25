# Committees, Seating Allocation & Participation Sync (Stage 13A)

**Module:** `app/Modules/Examinations`  
**Migrations:** `2026_12_25_100003_create_exams_state_histories_and_participations_tables.php`, `2026_12_25_100005_create_exam_committees_seating_and_invigilators_tables.php`

Stage 13A manages physical examination logistics by reusing Phase 06 `classrooms`, Phase 07 `staff_profiles` (including approved leave checks), Phase 08 `student_enrollments`, and Phase 11 `attendance_excuses`.

---

## 1. Reuse of Phase 06 Classrooms & `exam_capacity`

Examinations **never** create a duplicate rooms table. Physical rooms come directly from `classrooms` (`App\Modules\Academic\Models\Classroom`).

### `exam_committees` (`App\Modules\Examinations\Models\ExamCommittee`)

| Column | Type | Notes |
|---|---|---|
| `id` | `bigint unsigned` PK | |
| `branch_id` | `bigint unsigned` FK | References `branches.id` (cascade on delete). |
| `exam_period_id` | `bigint unsigned` nullable FK | References `exam_periods.id` (null on delete). |
| `code` | `varchar(60)` unique | Institutional committee code. |
| `name_en` / `name_ar` | `varchar(180)` | Bilingual institutional committee name. |
| `type` | `varchar(40)` | Default `'standard'`. |
| `status` | `varchar(20)` | Default `'active'`. |

### `exam_committee_rooms` (`App\Modules\Examinations\Models\ExamCommitteeRoom`)

| Column | Type | Notes |
|---|---|---|
| `id` | `bigint unsigned` PK | |
| `exam_committee_id` | `bigint unsigned` FK | References `exam_committees.id` (cascade on delete). |
| `classroom_id` | `bigint unsigned` FK | References `classrooms.id` (cascade on delete). |
| `exam_capacity` | `smallint unsigned` | Exam-spacing seating limit for this classroom inside this committee. |

**Constraints & Invariants:**
- Unique constraint `exam_committee_rooms_uq` on `(exam_committee_id, classroom_id)`.
- **Capacity invariant:** `exam_committee_rooms.exam_capacity <= classrooms.capacity` is strictly enforced on create/update and during seat allocation/reallocation.
- **Branch invariant:** The linked `classroom` must belong to the same `branch_id` as the `exam_committee`.
- **Conflict invariant:** The same `classroom_id` cannot be booked by overlapping exams in the same time window.

---

## 2. Seat Allocation & Distinct Exam Seat Numbers

### `exam_seat_allocations` (`App\Modules\Examinations\Models\ExamSeatAllocation`)

| Column | Type | Notes |
|---|---|---|
| `id` | `bigint unsigned` PK | |
| `exam_id` | `bigint unsigned` FK | References `exams.id` (cascade on delete). |
| `exam_committee_id` | `bigint unsigned` FK | References `exam_committees.id` (cascade on delete). |
| `classroom_id` | `bigint unsigned` FK | References `classrooms.id` (cascade on delete). |
| `student_id` | `bigint unsigned` FK | References `students.id` (cascade on delete). |
| `seat_number` | `varchar(40)` | Exam-specific seat number; **distinct from `students.student_number`**. |
| `allocated_by` | `bigint unsigned` nullable FK | References `users.id` (null on delete). |

**Constraints:**
- `exam_seat_allocations_exam_student_uq` on `(exam_id, student_id)`: at most one seat per student per exam.
- `exam_seat_allocations_exam_seat_uq` on `(exam_id, seat_number)`: seat numbers are unique within an exam.
- `students.student_number` is never modified by exam seating.
- Both manual allocation, automatic class-based allocation (respecting `exam_committee_rooms.exam_capacity`), XLSX export, and validated XLSX/CSV import are supported.

---

## 3. Append-Only Reallocation History (`exam_seat_allocation_events`)

All seat assignments, reallocations, and removals are audited in an append-only table (`App\Modules\Examinations\Models\ExamSeatAllocationEvent`, `UPDATED_AT = null`) rather than a JSON history column:

| Column | Type | Notes |
|---|---|---|
| `id` | `bigint unsigned` PK | |
| `exam_seat_allocation_id` | `bigint unsigned` nullable FK | References `exam_seat_allocations.id` (null on delete so history survives removal). |
| `exam_id` | `bigint unsigned` FK | References `exams.id` (cascade on delete). |
| `student_id` | `bigint unsigned` FK | References `students.id` (cascade on delete). |
| `event_type` | `varchar(30)` | `allocated`, `reallocated`, or `removed`. |
| `from_committee_id` / `to_committee_id` | `bigint unsigned` nullable FK | References `exam_committees.id` (null on delete). |
| `from_classroom_id` / `to_classroom_id` | `bigint unsigned` nullable FK | References `classrooms.id` (null on delete). |
| `from_seat_number` / `to_seat_number` | `varchar(40)` nullable | Prior and new seat numbers. |
| `reason` | `text` nullable | Reason for reallocation or removal. |
| `actor_id` | `bigint unsigned` nullable FK | References `users.id` (null on delete). |
| `created_at` | `timestamp` | Append-only event timestamp. |

**Index:** `exam_seat_alloc_events_exam_student_idx` on `(exam_id, student_id, created_at)`.

---

## 4. Invigilator Assignments & Conflict Checks

### `exam_invigilator_assignments` (`App\Modules\Examinations\Models\ExamInvigilatorAssignment`)

| Column | Type | Notes |
|---|---|---|
| `id` | `bigint unsigned` PK | |
| `exam_id` | `bigint unsigned` FK | References `exams.id` (cascade on delete). |
| `exam_committee_id` | `bigint unsigned` FK | References `exam_committees.id` (cascade on delete). |
| `staff_profile_id` | `bigint unsigned` FK | References `staff_profiles.id` (cascade on delete). |
| `role` | `varchar(20)` | `primary` (default) or `assistant`. |
| `replaced_by_staff_id` | `bigint unsigned` nullable FK | References `staff_profiles.id` (null on delete) when replaced. |
| `replacement_reason` | `text` nullable | Reason for invigilator replacement. |
| `end_report_note` | `text` nullable | Invigilator end-of-exam committee report note. |

### Conflict Validation Rules
Before scheduling an exam or assigning invigilators/rooms, `ExamConflictValidationService` checks:
1. **Student schedule overlap:** No target student has another overlapping exam in the same window.
2. **Invigilator overlap:** The assigned `staff_profile_id` has no overlapping invigilator assignment in the same window.
3. **Approved staff leave (Phase 07):** Uses `StaffProfile::isOnApprovedLeaveOn()` / `StaffProfile::scopeOnApprovedLeaveOnDate()` to block assigning staff who are on approved leave on the exam date.
4. **Classroom double-booking (Phase 06):** No overlapping booking of the same `classroom_id`.
5. **School calendar holidays (Phase 05):** Queries active `school_calendar_events` (branch-scoped or school-wide) to flag/block scheduling on holidays or non-working days.

---

## 5. Automatic `exam_participations` Sync

### `exam_participations` (`App\Modules\Examinations\Models\ExamParticipation`)

| Column | Type | Notes |
|---|---|---|
| `id` | `bigint unsigned` PK | |
| `exam_id` | `bigint unsigned` FK | References `exams.id` (cascade on delete). |
| `student_id` | `bigint unsigned` FK | References `students.id` (cascade on delete). |
| `student_enrollment_id` | `bigint unsigned` nullable FK | References `student_enrollments.id` (null on delete). |
| `status` | `varchar(30)` | Cast to `ExamParticipationStatus` (default `'expected'`). |
| `reason` | `text` nullable | Reason for absence, withdrawal, or cancellation. |
| `attendance_excuse_id` | `bigint unsigned` nullable FK | References Phase 11 `attendance_excuses.id` (null on delete). |
| `recorded_by` | `bigint unsigned` nullable FK | References `users.id` (null on delete). |
| `recorded_at` | `timestamp` nullable | Timestamp when participation status was recorded. |

**Unique Constraint:** `exam_participations_exam_student_uq` on `(exam_id, student_id)`.

### Participation Statuses (`ExamParticipationStatus`)
- `expected`: Auto-generated for every active student enrollment in the exam's `exam_target_classes` (`school_classes`).
- `present`: Confirmed present by invigilator roll call (or online attempt entry in 13B).
- `absent`: Did not attend without an approved excuse.
- `absent_excused`: Excused absence, optionally linked to a Phase 11 `attendance_excuses` record via `attendance_excuse_id`.
- `withdrawn`: Student formally withdrawn from the exam.
- `cancelled`: Participation cancelled (e.g., exam cancelled or student transferred out before sitting).

### Sync Behavior
`ExamParticipationSyncService` automatically populates `expected` rows for all active `student_enrollments` belonging to the exam's `exam_target_classes` (matching `academic_year_id` and `branch_id`), and synchronizes rows whenever target classes, seat allocations, or enrollments change—without overwriting already recorded `present`, `absent`, or `absent_excused` statuses.
