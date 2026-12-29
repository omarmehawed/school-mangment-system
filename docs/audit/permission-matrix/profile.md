# Permission Matrix — `profile`

**Entries:** 4 · **Roles:** 25

| Route Name | Method | URI | School Administrator | Principal | Vice Principal | Branch Manager | Academic Supervisor | Department Head | Teacher | Assistant Teacher | Floor Supervisor | Student Affairs Officer | Admission Officer | Examination Officer | Finance Manager | Accountant | Cashier | HR Manager | HR Officer | Librarian | Transportation Officer | Clinic Staff | Activity Coordinator | Inventory Officer | custom_other | Student | Parent | Notes |
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
| `profile.destroy` | `DELETE` | `/settings/profile` | allow | allow | scoped | scoped | scoped | scoped | scoped | scoped | scoped | scoped | scoped | scoped | allow | scoped | scoped | allow | scoped | scoped | scoped | scoped | scoped | scoped | scoped | scoped | scoped | auth-only (self-scope) |
| `profile.photo.destroy` | `DELETE` | `/profile/photo` | allow | allow | scoped | scoped | scoped | scoped | scoped | scoped | scoped | scoped | scoped | scoped | allow | scoped | scoped | allow | scoped | scoped | scoped | scoped | scoped | scoped | scoped | scoped | scoped | auth-only (self-scope) |
| `profile.photo.update` | `POST` | `/profile/photo` | allow | allow | scoped | scoped | scoped | scoped | scoped | scoped | scoped | scoped | scoped | scoped | allow | scoped | scoped | allow | scoped | scoped | scoped | scoped | scoped | scoped | scoped | scoped | scoped | auth-only (self-scope) |
| `profile.update` | `PATCH` | `/settings/profile` | allow | allow | scoped | scoped | scoped | scoped | scoped | scoped | scoped | scoped | scoped | scoped | allow | scoped | scoped | allow | scoped | scoped | scoped | scoped | scoped | scoped | scoped | scoped | scoped | auth-only (self-scope) |
