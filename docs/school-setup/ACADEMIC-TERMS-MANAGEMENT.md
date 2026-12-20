# Academic Terms Management

- **Table:** `academic_terms` (configurable number of terms per `academic_year_id`, `sequence`, unique `(academic_year_id, code)`, `start_date`, `end_date`, `status`).
- **Validation (`AcademicYearController::storeTerm/updateTerm`):** Term dates must fall strictly inside parent `AcademicYear` bounds (`start_date`..`end_date`), `end_date > start_date`, and overlapping date ranges within the same academic year are rejected (`ACADEMIC_TERM_OVERLAP`).
