# School Calendar Management

- **Table:** `school_calendar_events` (`event_type`: `official_holiday`, `school_holiday`, `public_holiday`, `school_event`, `academic_event`, `important_date`, `school_closure`, `other`; optional `branch_id` for branch-specific holidays; `status`: `draft`, `published`, `cancelled`).
- **Rules:** Only `draft` events can be deleted (`PUBLISHED_EVENT_PROTECTED`); published events are cancelled to preserve history.
- **Routes & UI:** `/school-setup/calendar` (`school_calendar.view`, `school_calendar.manage`) → `resources/js/pages/school-setup/calendar.tsx`.
