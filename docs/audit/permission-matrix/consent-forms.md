# Permission Matrix — `consent-forms`

**Entries:** 10 · **Roles:** 25

| Route Name | Method | URI | School Administrator | Principal | Vice Principal | Branch Manager | Academic Supervisor | Department Head | Teacher | Assistant Teacher | Floor Supervisor | Student Affairs Officer | Admission Officer | Examination Officer | Finance Manager | Accountant | Cashier | HR Manager | HR Officer | Librarian | Transportation Officer | Clinic Staff | Activity Coordinator | Inventory Officer | custom_other | Student | Parent | Notes |
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
| `consent-forms.close` | `POST` | `/consent-forms/{consentForm}/close` | allow | allow | scoped | scoped | 403 | 403 | 403 | 403 | 403 | scoped | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 |  |
| `consent-forms.destroy` | `DELETE` | `/consent-forms/{consentForm}` | allow | allow | scoped | scoped | 403 | 403 | 403 | 403 | 403 | scoped | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 |  |
| `consent-forms.export` | `GET` | `/consent-forms/{consentForm}/export.xlsx` | allow | allow | scoped | scoped | 403 | 403 | 403 | 403 | 403 | scoped | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 |  |
| `consent-forms.index` | `GET` | `/consent-forms` | allow | allow | scoped | scoped | 403 | 403 | 403 | 403 | 403 | scoped | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 |  |
| `consent-forms.publish` | `POST` | `/consent-forms/{consentForm}/publish` | allow | allow | scoped | scoped | 403 | 403 | 403 | 403 | 403 | scoped | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 |  |
| `consent-forms.remind` | `POST` | `/consent-forms/{consentForm}/remind` | allow | allow | scoped | scoped | 403 | 403 | 403 | 403 | 403 | scoped | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 |  |
| `consent-forms.responses.pdf` | `GET` | `/consent-forms/responses/{response}/pdf` | allow | allow | scoped | scoped | 403 | 403 | 403 | 403 | 403 | scoped | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 |  |
| `consent-forms.show` | `GET` | `/consent-forms/{consentForm}` | allow | allow | scoped | scoped | 403 | 403 | 403 | 403 | 403 | scoped | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 |  |
| `consent-forms.store` | `POST` | `/consent-forms` | allow | allow | scoped | scoped | 403 | 403 | 403 | 403 | 403 | scoped | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 |  |
| `consent-forms.update` | `PATCH` | `/consent-forms/{consentForm}` | allow | allow | scoped | scoped | 403 | 403 | 403 | 403 | 403 | scoped | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 |  |
