# Academic Year Management

- **Table:** `academic_years` (`name_en`, `name_ar`, unique `code`, `start_date`, `end_date`, `status` [`draft`, `planned`, `active`, `closed`, `archived`], `is_current`, `description`).
- **Rules (`AcademicYearController`):** Strictly one `is_current = true` academic year per school (transactional switch via `setCurrent`); `end_date > start_date`; closed/archived years cannot be set current; historical academic years are preserved.
- **Routes & UI:** `/school-setup/academic-years` (`academic_years.*`) → `resources/js/pages/school-setup/academic-years.tsx`.
