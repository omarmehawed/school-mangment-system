# Phase 09 — Student Affairs Management Implementation Documentation

**Project:** School Management System & LMS (Independent Single-School Installation)  
**Environment:** Native Ubuntu (PHP 8.5.4, Laravel 13, MySQL 8.4.13 LTS, Redis 8.0.5 — **NO Docker**)  
**Architecture:** Modular Monolith (`app/Modules/StudentAffairs/`)

---

## 1. Objectives & Domain Boundaries

Phase 09 provides administrative workflows around existing Phase 08 student records without duplicating Phase 08 entities or engines:
- **Student Class Cards (`بطاقة الفصل`):** Reuses Phase 08 `StudentClassCardController` (`/students/cards/enrollment/{enrollment}` & `/students/cards/class/{schoolClass}` & signed QR verification).
- **Student Affairs Notes & Cases:** Visibility-restricted internal notes (`general_internal`, `restricted`, `highly_restricted`) and tracked cases with chronological updates and Phase 07 staff assignments.
- **Behavioral Incidents vs. Disciplinary Actions:** Neutral multi-student incident reporting never auto-creates disciplinary actions; disciplinary actions require explicit proposal, approval, and support formal reviews/appeals (`confirmed`, `modified`, `overturned`) without altering attendance or grades.
- **Parent Summons (`استدعاء ولي الأمر`) & Parent Meetings:** Multi-guardian summons strictly respecting Phase 08 `can_receive_school_communications` permission, with manual delivery/attendance tracking (ready for Phase 16 notifications) and independent or linked Parent Meetings.
- **Student Requests & Official Certificates:** Internal staff-recorded requests with status history and mandatory rejection reasons; bilingual EN/AR certificate templates rendering frozen immutable snapshots from authoritative Phase 08 data.
- **Transfer Administration & Withdrawal Cases:** `StudentTransferCase` delegates actual placement movement strictly to Phase 08 `EnrollmentService::requestTransfer()` + `approveTransfer()` (zero duplicate transfer engine); `StudentWithdrawalCase` tracks clearance items and updates Phase 08 enrollment & student status to `withdrawn` while preserving all historical records.

---

## 2. Database Schema (22 Normalized Tables)

Applied via additive migration `database/migrations/2026_12_21_050000_create_student_affairs_tables.php`:
- `student_affairs_case_types`, `student_affairs_cases`, `student_affairs_case_updates`, `student_affairs_notes`
- `behavioral_incident_categories`, `behavioral_incidents`, `behavioral_incident_students`
- `disciplinary_action_types`, `disciplinary_actions`, `disciplinary_action_reviews`
- `parent_summons`, `parent_summons_guardians`, `parent_meetings`
- `student_request_types`, `student_requests`, `student_request_status_histories`
- `student_certificate_types`, `student_certificate_templates`, `student_certificates`
- `student_transfer_cases`, `student_withdrawal_cases`, `student_withdrawal_clearance_items`

---

## 3. Permissions, Seeder & Verification

- **26 bilingual permissions** registered in `PermissionCatalog.php` and seeded via `RolesAndPermissionsSeeder`.
- Baseline lookup catalogs seeded idempotently via `StudentAffairsCatalogSeeder` (zero fake students or cases).
- Verified by `tests/Feature/StudentAffairs/StudentAffairsTest.php`, `LayoutArchitectureGuardTest`, `I18nConsistencyGuardTest`, and `CrudInteractionGuardTest`.
