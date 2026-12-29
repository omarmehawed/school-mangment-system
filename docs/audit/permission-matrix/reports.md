# Permission Matrix — `reports`

**Entries:** 2 · **Roles:** 25

| Route Name | Method | URI | School Administrator | Principal | Vice Principal | Branch Manager | Academic Supervisor | Department Head | Teacher | Assistant Teacher | Floor Supervisor | Student Affairs Officer | Admission Officer | Examination Officer | Finance Manager | Accountant | Cashier | HR Manager | HR Officer | Librarian | Transportation Officer | Clinic Staff | Activity Coordinator | Inventory Officer | custom_other | Student | Parent | Notes |
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
| `reports.ministry.export` | `GET` | `/reports/ministry/export/{reportKey}/{format}` | allow | allow | 403 | scoped | 403 | 403 | 403 | 403 | 403 | scoped | 403 | 403 | allow | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 |  |
| `reports.ministry.index` | `GET` | `/reports/ministry` | allow | allow | scoped | scoped | scoped | scoped | 403 | 403 | 403 | scoped | 403 | 403 | allow | scoped | 403 | allow | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 |  |
