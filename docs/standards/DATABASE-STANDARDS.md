# Database Standards

**Project:** School Management System & LMS  
**Database Engine:** MySQL 8.4 LTS (Ubuntu 26.04 official LTS) / MySQL 9.7 LTS compatible · `InnoDB` · `utf8mb4`

---

## 1. Naming Conventions

- **Tables:** `plural_snake_case` (e.g., `users`, future `subjects`, `student_class_cards`, `parent_summons`). Pivot tables use alphabetical singular names (`class_subject`) unless the pivot represents a first-class domain entity (e.g., `enrollments`).
- **Columns:** `singular_snake_case`; boolean columns prefixed with `is_`, `has_`, or `can_`; timestamp columns suffixed with `_at` (`published_at`, `approved_at`).
- **Foreign Keys:** `<singular_referenced_table>_id` with explicit foreign key constraints (`foreignId('user_id')->constrained()`).
- **Indexes & Unique Constraints:** Explicit descriptive names when composite (`idx_<table>_<cols>`, `uq_<table>_<cols>`).
- **Migrations:** Standard Laravel timestamped snake_case (`YYYY_MM_DD_HHMMSS_create_<table_name>_table.php`).

---

## 2. Primary Keys & Identifiers

- **Internal Primary Keys:** `BIGINT UNSIGNED AUTO_INCREMENT` (`$table->id()`).
- **Public / External References:** Add a dedicated indexed `uuid` or formatted code column (e.g., student code, invoice number) when an identifier is exposed externally or printed on documents. Never rely on sequential IDs alone for access control.

---

## 3. Data Types & Encoding

- **Character Set & Collation:** `utf8mb4` / `utf8mb4_0900_ai_ci` across all tables and text columns to guarantee complete Arabic, English, and Unicode fidelity.
- **Financial Amounts:** Always use `DECIMAL(12, 2)` (or integer minor units where explicitly justified). **Never** use `FLOAT` or `DOUBLE` for monetary values.
- **Strings vs. Text:** Use `string($col, $maxLen)` with explicit lengths for bounded fields; `text` for long prose; `date` for calendar dates (birth dates, attendance dates); `timestamp`/`dateTime` in UTC for instants; `boolean` for flags; `json` only for genuinely semi-structured metadata.
- **Enums:** Prefer `string` columns validated by PHP backed Enums (`App\Shared\Enums\*` or module `Enums\*`) rather than MySQL `ENUM(...)` columns so adding values does not require schema locks.

---

## 4. Integrity, History & Soft Deletion

- **Referential Integrity:** Enforce foreign keys, `NOT NULL` defaults, and unique constraints at the database level — never rely solely on application validation.
- **Historical Preservation:** Academic enrollments, attendance logs, approved grades, student class assignments, and financial payments must preserve historical snapshots rather than mutating past academic years in place.
- **Selective Soft Deletes:** Do **not** apply `SoftDeletes` blindly to every model.
  - Use explicit status/archival fields (`status`, `is_active`, `archived_at`) for operational entities.
  - Preserve full immutable audit trails for financial records and approved academic results (never hard-delete).

---

## 5. Migration Safety Rules

1. Never execute `migrate:fresh`, `db:wipe`, or `DROP DATABASE` against development or production databases.
2. Every migration must define a clean `down()` method where safely reversible.
3. Keep schema migrations separate from data backfills; never seed real student or guardian data in migrations.
4. Preserve all existing Starter Kit migrations (`users`, `cache`, `jobs`, `passkeys`, `two_factor`) untouched in Phase 02.
