# Student Import & Export

- **Import Wizard (Header Button Exception):** `GET /students/import` (`students.import`)
- **Template Download (UTF-8 BOM CSV for Excel Arabic compatibility):** `GET /students/import/template`
- **Mandatory Preview Before Commit:** `POST /students/import/preview` validates every row, checks required EN/AR names and DOB format, detects potential duplicates, and returns row-level counts (`valid_count`, `duplicate_count`, `error_count`).
- **Transactional Confirmation & Audit:** `POST /students/import/confirm` imports inside `DB::transaction`, respects `skip_duplicates`, links guardians by phone, and persists a `student_import_batches` audit record.
- **Export:** `GET /students/export` (`students.export`) streams a UTF-8 BOM CSV scoped by `Student::visibleTo($actor)` and active filters.
