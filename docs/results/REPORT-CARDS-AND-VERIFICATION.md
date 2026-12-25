# Stage 14 — Report Cards, Batch PDF & QR Verification

**Module:** `app/Modules/Results/`  
**PDF Engine:** Unified `App\Support\Pdf\ChromiumPdfService` + `batch_pdf_jobs` (Hardening Pass 2)

---

## 1. Configurable Per-Stage Templates (`report_card_templates`)

Schools configure distinct report card and certificate layouts per educational stage and document type without code changes:

| Column | Purpose |
|---|---|
| `name_en` / `name_ar` | Bilingual template title. |
| `educational_stage_id` | Nullable FK to `educational_stages` (null = school-wide fallback). |
| `document_type` | `AcademicDocumentType`: `term_report_card`, `annual_report_card`, `transcript`, `statement_of_results`, `promotion_certificate`, `graduation_certificate`. |
| `version` | Unsigned integer (starts at `1`), incremented on template layout revisions. |
| `layout_config` | JSON configuration controlling visible columns, column order, language/bilingual mode, school branding/logo/header flags, signature blocks, teacher/principal comment slots, optional attendance summary block, and optional class rank display. |
| `is_active` | Controls availability for new issuance. |

---

## 2. Single & Queued Batch PDF Generation

All academic PDFs render exclusively through `ChromiumPdfService` (ensuring pixel-accurate Arabic RTL shaping, Tailwind CSS styling, and school branding tokens):

- **Single Document Issuance:** Renders the Blade view from the frozen `data_snapshot` and `layout_config`, writes the PDF to private storage (`storage/private/...`), and persists `issued_academic_documents.pdf_path`.
- **Queued Batch Issuance (Class / Grade / Year):** Creates a `batch_pdf_jobs` record and dispatches a queued job to Redis/Horizon. The job issues individual `issued_academic_documents` records in chunks, tracks progress (`processed / total`), bundles or links the generated PDFs, and notifies the requesting operator upon completion.
- **Zero Second PDF Engine:** No DomPDF, TCPDF, or browser-side `window.print()` hacks are used for official issued documents.

---

## 3. Immutable Issued Documents (`issued_academic_documents`)

Every issued report card, transcript, or certificate is an immutable historical record:

| Column | Invariant |
|---|---|
| `document_number` | Unique institutional serial number (e.g. `DOC-2026-000142`). |
| `student_id`, `academic_year_id`, `academic_term_id` | Academic scope of the issued document. |
| `template_id` + `template_version` | Pins the exact template version used at issuance time. |
| `document_type` | Mirrors `AcademicDocumentType`. |
| `verification_token` | Unique 64-character cryptographically random / signed verification token (`string(64)`). |
| `data_snapshot` | Immutable `longText` JSON containing the frozen student, school branding, result scores, grade labels, attendance summary, and comments at the moment of issuance. Subsequent result recalculations or template edits **never** alter an already-issued document. |
| `pdf_path` | Private storage path to the rendered PDF. |
| `status` | `IssuedDocumentStatus`: `issued` or `revoked`. |
| `revoked_reason`, `revoked_by`, `revoked_at` | Populated only when revoked; `data_snapshot` remains untouched. |
| `reissued_from_id` | Nullable self-referencing FK pointing to the prior revoked document when reissued. |
| `issued_by`, `issued_at` | Audit trail of issuer and timestamp. |

---

## 4. QR Code Verification (Zero PII in URL)

Every official PDF embeds a QR code pointing to the public verification endpoint:

```text
https://<school-domain>/verify/document/<verification_token>
```

### Security & Privacy Invariants
1. **Zero PII in URL:** The URL contains **only** the opaque `verification_token`. It never includes student name, student number, national ID, grade, or scores in the path or query string.
2. **Signed / High-Entropy Token:** `verification_token` is a unique 64-character non-guessable token indexed on `issued_academic_documents`.
3. **Minimal Public Verification Response:**
   - **Valid (`status = issued`):** Displays authenticity badge, `document_number`, `document_type`, school name, academic year/term, issuance date, and minimal confirmation fields without exposing sensitive student profile data or private files.
   - **Revoked (`status = revoked`):** Clearly displays **REVOKED** status, revocation date, and (if reissued) indicates that a newer official document supersedes it.
   - **Unknown Token:** Returns a generic invalid/not-found response without leaking existence of other records.

---

## 5. Revoke & Reissue Workflow

- **Revoke (`report_cards.issue` / `report_cards.manage`):** Marks an existing `issued_academic_documents` row as `status = revoked` with mandatory `revoked_reason`, `revoked_by`, and `revoked_at`. The original `data_snapshot` and `pdf_path` are preserved for audit compliance.
- **Reissue:** Inserts a **brand-new** `issued_academic_documents` row with:
  - A new `document_number`
  - A new `verification_token`
  - Fresh `data_snapshot` from the current approved/published result version
  - `reissued_from_id` pointing to the revoked document's ID
  - A newly rendered PDF via `ChromiumPdfService`
- The old QR code immediately resolves as **REVOKED**, while the new document's QR code resolves as **VALID**.
