# Permission Matrix — `notifications`

**Entries:** 2 · **Roles:** 25

| Route Name | Method | URI | School Administrator | Principal | Vice Principal | Branch Manager | Academic Supervisor | Department Head | Teacher | Assistant Teacher | Floor Supervisor | Student Affairs Officer | Admission Officer | Examination Officer | Finance Manager | Accountant | Cashier | HR Manager | HR Officer | Librarian | Transportation Officer | Clinic Staff | Activity Coordinator | Inventory Officer | custom_other | Student | Parent | Notes |
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
| `notifications.read` | `POST` | `/notifications/{id}/read` | allow | allow | scoped | scoped | scoped | scoped | scoped | scoped | scoped | scoped | scoped | scoped | allow | scoped | scoped | allow | scoped | scoped | scoped | scoped | scoped | scoped | scoped | scoped | scoped | auth-only (self-scope) |
| `notifications.read-all` | `POST` | `/notifications/read-all` | allow | allow | scoped | scoped | scoped | scoped | scoped | scoped | scoped | scoped | scoped | scoped | allow | scoped | scoped | allow | scoped | scoped | scoped | scoped | scoped | scoped | scoped | scoped | scoped | auth-only (self-scope) |
