# Phase 09.01 — Student Affairs Management Architecture Audit

**Date:** 2026-12-21  
**Environment:** Native Ubuntu (PHP 8.5.4, Laravel 13, MySQL 8.4.13 LTS, Redis 8.0.5 — **NO Docker**)  
**Architecture:** Modular Monolith (`app/Modules/StudentAffairs/`)

---

## 1. Existing Entities & Services Reused (Zero Duplication)

| Entity / Service | Source Phase | Reuse in Phase 09 |
|---|---|---|
| `students`, `guardians`, `student_guardians`, `student_enrollments`, `student_enrollment_movements` | Phase 08 | Authoritative source for student identity, guardian communication permissions (`can_receive_school_communications`), enrollments, and transfer movements. |
| `EnrollmentService` (`requestTransfer`, `approveTransfer`) & `StudentNumberService` (`changeStatus`) | Phase 08 | Called directly by Phase 09 Transfer Cases and Withdrawal Cases — **no second transfer or enrollment engine**. |
| `StudentClassCardController` (`/students/cards/enrollment/{enrollment}`, `/students/cards/class/{schoolClass}`, `/students/cards/verify/{enrollment}`) | Phase 08 | Reused directly as the printable bilingual Student Class Card generator with Phase 05 branding and opaque signed QR tokens; linked from Student Affairs navigation. |
| `staff_profiles` | Phase 07 | Referenced for case assignment (`assigned_to_staff_id`), parent meeting organizer (`organizer_staff_id`), and withdrawal clearance responsibility. |
| `school_profiles`, `school_branding`, `branches`, `academic_years`, `school_departments` | Phase 05 | Used for certificate/summons school branding, branch filtering, and clearance departments. |
| `users`, Spatie RBAC (`PermissionCatalog`) | Phase 03 | Backend permission enforcement and actor audit attribution. |
| `PageHeader`, `FormDialog`, `ConfirmDialog`, `useBreadcrumbs`, `useResourceDialog` | Phase 04 | All Student Affairs list pages follow the Header Button + `<FormDialog>` standard. |

---

## 2. Scope Boundaries Enforced

- **Implemented in Phase 09:** Student Affairs Records/Notes (visibility-restricted), Case Management + Timeline, Behavioral Incidents (multi-student, neutral reporting — no auto-discipline), Disciplinary Actions + Approval + Reviews/Appeals, Parent Summons (multi-guardian respecting `can_receive_school_communications` + printable official summons + manual delivery tracking), Parent Meetings, Student Requests + Processing Workflow, Student Certificates & Bilingual Templates (immutable issued snapshots), Transfer Administration Cases (delegating execution to Phase 08 `EnrollmentService`), Withdrawal Cases + Clearance Checklist (calling Phase 08 status transitions), and Database-Driven Student Affairs Dashboard.
- **Explicitly Excluded:** Attendance (Phase 11), Timetables (Phase 10), LMS/Homework/Exams/Grades/Promotion (Phases 12–14), Portals (Phase 15), SMS/WhatsApp/Email delivery gateways (Phase 16), Finance/Library/Transport/Clinic operations (Phases 17–18).
