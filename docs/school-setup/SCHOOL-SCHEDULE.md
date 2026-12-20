# School Working Days & Operating Schedule

- **Table:** `school_schedules` (`branch_id` NULL = school default, non-NULL = branch override; unique `(school_profile_id, branch_id)`).
- **Fields:** `working_days` (0–6 JSON array), `opening_time`, `closing_time` (`closing_time > opening_time`), `arrival_time`, `dismissal_time`, and `breaks` JSON list.
- **Routes & UI:** `GET/PUT /school-setup/schedule` → `resources/js/pages/school-setup/schedule.tsx` (ready for Phase 10 Timetable integration).
