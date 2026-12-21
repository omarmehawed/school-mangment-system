# FLOOR SUPERVISOR DESIGNATION

- **Tables:** `floor_supervisor_assignments`, `floor_supervisor_classes`.
- **Scopes:** `floor` (requires `floor_label`) or `classes` (requires one or more `school_classes` in `floor_supervisor_classes`).
- **Rules:**
  - A staff member must be linked to a User account before being designated as a Floor Supervisor.
  - A staff member may hold both Teacher and Floor Supervisor assignments simultaneously.
  - Ending an assignment sets `is_active = false` and `effective_to` to preserve history.
- **Phase 10/11 Extension Point:** `FloorSupervisorAssignment::supervisedClassIdsForUserOnDate(int $userId, Carbon|string $date): list<int>` returns the exact Academic Class IDs supervised by a user on a given date.
- **Scope Boundary:** No attendance recording, supervision sessions, or handover workflows (Phase 10/11).
