# Attendance Policies Specification

- **Table:** `attendance_policies` (`mode`: `daily`, `period`, `both`; `grace_period_minutes <= late_threshold_minutes`; `repeated_late_alert_count`; `excuse_required`; `parent_excuse_allowed`; `approval_required`; `repeated_absence_threshold`; `guardian_notification_enabled`; `floor_supervisor_handover_required`; optional `branch_id` override; `effective_from` / `effective_to` history preservation).
- **Routes & UI:** `/school-setup/attendance` (`attendance_policies.view`, `attendance_policies.manage`) → `resources/js/pages/school-setup/attendance.tsx`.
