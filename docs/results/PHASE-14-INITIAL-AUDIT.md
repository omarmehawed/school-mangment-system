# Phase 14 Initial Audit — Grades, Results & Student Promotion

**Date:** 2026-12-25  
**Stage:** 14 (`results` core module under `app/Modules/Results/`)  
**Dependencies:** `examinations`, `learning`, `attendance`, `students`, `school_setup`  
**Prerequisite Gate:** Stage 13B Online Examination Engine gates green.

---

## 1. Reuse Audit — Zero Parallel Tables

Stage 14 strictly reuses existing platform tables, services, and contracts rather than creating duplicate configuration or placement structures.

| Existing Component | Origin | How Stage 14 Reuses & Extends It | Prohibited Duplication |
|---|---|---|---|
| `grading_policies` | Phase 05 (`school_setup`) | Source of truth for grading system, min/max score, passing threshold, decimal precision, rounding rule, educational stage, and academic year. **Additively extended** with `version` (unsigned int, default `1`), `parent_policy_id` (nullable FK to `grading_policies`), `annual_aggregation_rule` (string, default `'weighted_average'`), `class_rank_enabled` (bool, default `false`), and `is_locked` (bool, default `false`). Copy-on-write cloning is triggered whenever an edit is attempted on a policy locked by approved results. | **NO** duplicate `grading_schemes` table. |
| `grading_scales` | Phase 05 (`school_setup`) | Letter grades, descriptive bands, percentage ranges, and GPA mappings used directly by `ResultCalculationEngine`. | **NO** duplicate `grading_scheme_bands` table. |
| `grading_components` | Phase 05 (`school_setup`) | Component definitions (homework, exams, practical, oral, projects, participation). **Additively extended** with `min_score_threshold` (`decimal(6,2)` nullable) and `is_required` (`bool`, default `true`). | **NO** duplicate `assessment_components` table. |
| `student_enrollments` | Phase 08 (`students`) | Authoritative history of academic-year placement. Year-end promotion and retention **always insert new `student_enrollments` rows** for the target academic year (`target_enrollment_id` recorded on `promotion_run_items`). Closed historical enrollments are never overwritten or mutated in place. | **NO** overwriting `school_class_id` or `grade_level_id` on closed enrollments; **NO** parallel placement history table. |
| `HomeworkScoreSummaryService` | Phase 12A (`learning`) | Read-only contract supplying approved homework score totals per student/subject/term. Imported into `student_assessment_scores` with `source_type = homework_summary` and unique `source_ref`. | **NO** direct queries into `homework_submissions` or `homework_answers` from Results calculators. |
| `ExaminationScoreSummaryService` | Phase 13A (`examinations`) | Read-only contract supplying approved/published examination scores and participation statuses per student/subject/term. Imported into `student_assessment_scores` with `source_type = exam_summary` and unique `source_ref`. | **NO** direct reads of `exam_attempt_answers` or unapproved `exam_scores` from Results calculators. |
| `ChromiumPdfService` + `batch_pdf_jobs` | Hardening Pass 2 (`App\Support\Pdf`) | Single-engine PDF generation for individual report cards, transcripts, certificates, and queued class/grade batch PDF generation. | **NO** second PDF engine (DomPDF, TCPDF, wkhtmltopdf, etc.). |
| `XlsxExporter` | Hardening Pass 2 (`App\Support\Exports`) | Streamed `.xlsx` exports for result sheets, readiness reports, promotion summaries, and appeals logs. | **NO** ad-hoc CSV-only hacks or unvalidated Excel writes. |
| Class Distribution (Phase 08) & Copy Content (Phase 12A) | Phase 08 / Phase 12A | Linked directly from the Promotion Wizard completion screen. Stage 14 creates unassigned target-year enrollments and hands off class placement to Phase 08 Class Distribution and curriculum/lesson cloning to Phase 12A Copy Content. | **NO** reimplementation of class distribution or LMS content copying inside `Results`. |

---

## 2. Copy-on-Write Policy Versioning Invariant

1. A `grading_policies` row starts at `version = 1`, `parent_policy_id = null`, `is_locked = false`.
2. Once any `subject_results`, `term_results`, or `annual_results` row referencing that policy reaches `approved` (or `published`), `grading_policies.is_locked` is set to `true`.
3. Any subsequent edit to a locked policy **must not** mutate the locked row or its `grading_scales` / `grading_components`. Instead, the service performs a **copy-on-write**:
   - Inserts a new `grading_policies` row with `version = old.version + 1`, `parent_policy_id = old.id`, `is_locked = false`.
   - Clones its associated `grading_scales` and `grading_components` rows to the new policy ID.
4. Every result snapshot (`subject_results`, `term_results`, `annual_results`) records both `grading_policy_id` and `policy_version`, guaranteeing that historical calculations remain 100% reproducible even after policy changes.

---

## 3. Historical Enrollment Preservation Invariant

- `students.enrollment_type` (`new`, `transfer`) remains an Admissions concept from Phase 08.
- Annual promotion (`promoted`) and grade retention (`repeating`) both insert a **brand-new** `student_enrollments` row in `to_academic_year_id`:
  - **Promoted:** target `grade_level_id` advances to the next grade level; `school_class_id` is `null` until Phase 08 Class Distribution assigns classes.
  - **Repeating:** target `grade_level_id` remains the same grade level; `school_class_id` is `null` until Class Distribution.
  - **Graduated / Transferred / Withdrawn:** **no** new `student_enrollments` row is created.
- Prior-year `student_enrollments`, `subject_results`, `term_results`, `annual_results`, and attendance records remain untouched for full multi-year academic history and transcripts.

---

## 4. Stage 14 Database Footprint Summary

Additive migrations (`2026_12_25_120001_*` ..) add:
- **2 extended Phase 05 tables:** `grading_policies` (+5 columns), `grading_components` (+2 columns).
- **10 new `results` tables:**
  1. `student_assessment_scores` (unique `sas_unique_source`)
  2. `subject_results` (versioned immutable snapshots)
  3. `term_results` (versioned immutable snapshots)
  4. `annual_results` (versioned immutable snapshots)
  5. `result_moderation_logs` (append-only, `UPDATED_AT = null`)
  6. `promotion_runs`
  7. `promotion_run_items` (unique `(promotion_run_id, student_id)`)
  8. `report_card_templates`
  9. `issued_academic_documents` (unique `document_number` & `verification_token`)
  10. `grade_appeals` (fee-free per Finance Decision D13)

---

## 5. Out of Scope for Stage 14

- Online/offline examination delivery, question bank, and grading internals (owned by Stage 13A/13B `Examinations`).
- Homework authoring and submission workflows (owned by Stage 12A `Learning`).
- Dedicated Student & Parent Portal UIs (owned by Stage 15 `Portals`).
- External SMS/Email/WhatsApp dispatch (owned by Phase 16 `Communication`).
- Appeal fees, certificate fees, or billing/payment ledger (owned by optional Phase 17 `Finance` via Decision D13 `FinanceChargeContract`).
