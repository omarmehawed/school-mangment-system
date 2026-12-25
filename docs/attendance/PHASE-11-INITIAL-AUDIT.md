# Phase 11 — Initial Codebase Audit (`Attendance & Floor Supervision`)

**Date**: 2026-12-23  
**Module**: `app/Modules/Attendance`  
**Prerequisite Check**: **Phase 10 (`app/Modules/Timetable`) EXISTS and is green** (`timetable_versions`, `timetable_entries`, `timetable_template_periods`, `timetable_exceptions`). Therefore, **both Daily and Period attendance modes** are implemented in Phase 11.

---

## Reuse vs. New Decisions

| # | Existing Phase / Domain | Existing Assets Audited | Decision |
| --- | --- | --- | --- |
| 1 | **Phase 05 — School Setup** | `AttendancePolicy` (`mode`, `grace_period_minutes`, `late_threshold_minutes`, `repeated_late_alert_count`, `excuse_required`, `parent_excuse_allowed`, `approval_required`, `repeated_absence_threshold`, `guardian_notification_enabled`, `floor_supervisor_handover_required`, `branch_id`, `effective_from/to`), `SchoolSchedule` (`working_days`, `opening_time`, `closing_time`), `SchoolCalendarEvent` (holidays/closures), `SchoolLocalizationSetting` (`timezone`) | **REUSE** directly. Add only missing policy columns to `attendance_policies` via additive migration (`register_default_mode`, `auto_lock_after_minutes`, `missing_attendance_alert_minutes`, `auto_mark_missing_as_absent`, `repeated_absence_window_days`, `consecutive_absence_followup_threshold`, `parent_early_departure_allowed`, `guardian_daily_digest_enabled`, `day_close_cutoff_time`). |
| 2 | **Phase 06 / 08 — Academic & Students** | `SchoolClass`, `Classroom` (`building`, `floor`, `room_number`, `capacity`), `StudentEnrollment` (active enrollment on date), `Student` (single-language `first_name` + `father_full_name`, `profile_photo_path`) | **REUSE** directly. **DO NOT** create buildings/floors tables. Add an `Attendance` tab (monthly calendar + Authorized Pickups) to `resources/js/pages/students/show.tsx`. |
| 3 | **Phase 07 — Staff & Supervision** | `TeachingAssignment` (teacher class scope), `FloorSupervisorAssignment::supervisedClassIdsForUserOnDate($userId, $date)`, `LeaveRequest` (approved leave query) | **REUSE** directly. **DO NOT** build teacher attendance (explicitly deferred). Provide `TeacherAbsenceQueryContract` extension point only. |
| 4 | **Phase 08 — Guardians** | `Guardian` (`user_id`, single-language names), `StudentGuardian` (`can_pick_up`, `can_receive_school_communications`, `is_primary_contact`) | **REUSE** directly. Guardians with `can_pick_up = true` are implicitly authorized pickups; notifications strictly check `can_receive_school_communications = true`. |
| 5 | **Phase 09 — Student Affairs** | `FollowUpAction` (`follow_up_actions`), `BehavioralIncident` (`behavioral_incidents`), `GuardianSummonsController` + `ParentLayout` minimal guardian screen pattern | **REUSE** directly. Absence threshold automation creates idempotent `FollowUpAction` rows; floor supervisors escalate via `BehavioralIncident`; guardian attendance screens use `ParentLayout`. |
| 6 | **Phase 10 — Timetable** | Published `TimetableVersion`, `TimetableEntry`, `TimetableTemplatePeriod` | **REUSE** directly for Period attendance sessions, Teacher "Today" period cards, and Supervisor live "Now" board. |
| 7 | **Core Infrastructure** | `notifications` table (Laravel database notifications), private filesystem disk (`local`), `routes/console.php` scheduler, `HandleInertiaRequests` shared props, `Cache` for 60s sidebar badge counts | **REUSE** directly. **NO** `attendance_audit_logs` table (per v2 simplification — use append-only history tables for reopens, corrections, and excuse reviews). |

## Explicitly Out of Scope (Deferred)
- Teacher/staff attendance (only `TeacherAbsenceQueryContract` extension point)
- Student movement tracking tables
- Biometric devices & QR gate scanning
- External SMS/Email/WhatsApp delivery (Phase 16 — notification classes are channel-extensible)
- Full Parent Portal (Phase 15 — minimal `ParentLayout` screens only)
