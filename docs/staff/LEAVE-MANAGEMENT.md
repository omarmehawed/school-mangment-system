# LEAVE MANAGEMENT SPECIFICATION

- **Tables:** `leave_types`, `leave_balances`, `leave_requests`, `leave_request_events`.
- **Seeded Defaults (`LeaveTypeSeeder`, idempotent):** Annual (`ANNUAL`), Sick (`SICK`), Emergency (`EMERGENCY`), Unpaid (`UNPAID`), Maternity (`MATERNITY`), Other (`OTHER`) — all bilingual EN/AR.
- **Working-Day & Holiday Calculation (`LeaveService::calculateLeaveDays`):**
  - Uses Phase 05 `SchoolSchedule` (branch override → school default `working_days`) and excludes published holiday `SchoolCalendarEvent` records (`isHoliday()`).
  - Supports half-day requests (`0.5` days).
- **Transactional Workflow:**
  - Prevents overlapping approved leaves.
  - Checks remaining balance (`allocated + carried_over - used`) unless `allow_negative_balance = true`.
  - Approval increments `used_days` atomically inside `DB::transaction()`.
  - Cancellation of an approved request restores `used_days` atomically.
  - Every state transition appends an immutable row to `leave_request_events` and `staff_activity_logs`.
- **Computed `on_leave` Status & Phase 10 Extension Point:** `StaffProfile::scopeOnApprovedLeaveOnDate($date)` and `StaffProfile::effectiveStatus()` compute active leave windows dynamically so status never gets stuck.
