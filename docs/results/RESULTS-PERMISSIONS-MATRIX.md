# Results & Promotion Permissions Matrix (Stage 14 — Catalog Version 15)

**Catalog Version:** `PermissionCatalog::CURRENT_VERSION = 15`  
**Module Key:** `results`  
**Sources of Truth:** `app/Modules/Auth/Support/PermissionCatalog.php` and `app/Modules/Auth/Support/RoleCatalog.php`

---

## 1. Stage 14 Permission Catalog (13 Permissions)

| # | Permission Key | Group | English Display Name | Arabic Display Name | Primary Purpose |
|---:|---|---|---|---|---|
| 1 | `results.view` | `results` | View Results | عرض النتائج | Access the Results hub, readiness board, and scoped subject/term/annual results. |
| 2 | `results.scores.enter` | `results` | Enter Assessment Scores | إدخال درجات التقييم | Enter/import manual component scores and pull homework/exam summaries into `student_assessment_scores`. |
| 3 | `results.scores.approve` | `results` | Approve Assessment Scores | اعتماد درجات التقييم | Approve submitted `student_assessment_scores` so they become eligible for calculation. |
| 4 | `results.calculate` | `results` | Calculate Results | احتساب النتائج | Run `ResultCalculationEngine` to generate/recalculate versioned `subject_results`, `term_results`, and `annual_results`. |
| 5 | `results.moderate` | `results` | Moderate & Approve Results | مراجعة واعتماد النتائج | Review calculated results, record moderation logs (`result_moderation_logs`), and approve results. |
| 6 | `results.publish` | `results` | Publish Results | نشر النتائج | Publish approved results to students/guardians and perform audited publication withdrawal. |
| 7 | `promotion.manage` | `promotion` | Manage Student Promotion | إدارة ترفيع الطلاب | Run the Promotion Wizard checklist, generate simulations, and review promotion runs. |
| 8 | `promotion.override` | `promotion` | Override Promotion Decisions | تعديل قرارات الترفيع | Override individual student promotion decisions with a mandatory `override_reason`. |
| 9 | `promotion.execute` | `promotion` | Execute Student Promotion | تنفيذ ترفيع الطلاب | Approve and dispatch queued batch promotion execution creating target-year `student_enrollments`. |
| 10 | `report_cards.manage` | `report_cards` | Manage Report Card Templates | إدارة قوالب الشهادات | Create, version, and configure per-stage `report_card_templates`. |
| 11 | `report_cards.issue` | `report_cards` | Issue & Revoke Report Cards | إصدار وإلغاء الشهادات | Issue single/batch PDFs (`issued_academic_documents`), revoke documents, and reissue replacements. |
| 12 | `appeals.submit` | `appeals` | Submit Grade Appeals | تقديم تظلمات الدرجات | Submit a `grade_appeals` request on a published result with reason and optional attachment. |
| 13 | `appeals.review` | `appeals` | Review Grade Appeals | مراجعة تظلمات الدرجات | Review, approve, or reject `grade_appeals` (triggering Phase 13 log correction + result recalculation on approval). |

---

## 2. Default Role Mapping Matrix (`RoleCatalog`)

| Permission | School Admin | Principal | Vice Principal | Branch Manager | Academic Supervisor | Examination Officer | Department Head | Teacher | Student | Parent |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|
| `results.view` | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ |
| `results.scores.enter` | ✅ | — | — | — | ✅ | ✅ | ✅ | ✅ | — | — |
| `results.scores.approve` | ✅ | ✅ | — | — | ✅ | ✅ | ✅ | — | — | — |
| `results.calculate` | ✅ | ✅ | — | — | ✅ | ✅ | — | — | — | — |
| `results.moderate` | ✅ | ✅ | ✅ | — | ✅ | ✅ | ✅ | — | — | — |
| `results.publish` | ✅ | ✅ | — | — | — | ✅ | — | — | — | — |
| `promotion.manage` | ✅ | ✅ | ✅ | ✅ | ✅ | — | — | — | — | — |
| `promotion.override` | ✅ | ✅ | — | — | — | — | — | — | — | — |
| `promotion.execute` | ✅ | ✅ | — | — | — | — | — | — | — | — |
| `report_cards.manage` | ✅ | ✅ | — | — | ✅ | ✅ | — | — | — | — |
| `report_cards.issue` | ✅ | ✅ | ✅ | ✅ | — | ✅ | — | — | — | — |
| `appeals.submit` | ✅ | — | — | — | — | — | — | — | ✅ | ✅ |
| `appeals.review` | ✅ | ✅ | ✅ | — | ✅ | ✅ | ✅ | — | — | — |

- **Other Administrative/Operations Roles** (Admission Officer, Finance Manager, Accountant, Cashier, HR Manager, HR Officer, Floor Supervisor, Assistant Teacher, Student Affairs Officer, Librarian, Transportation Officer, Clinic Staff, Activity Coordinator, Inventory Officer): no Stage 14 `results.*`, `promotion.*`, `report_cards.*`, or `appeals.*` permissions by default.

---

## 3. Authorization Scopes & IDOR Protection

Every route in `routes/results.php` runs behind `['web', 'auth', 'verified']` plus `permission:...` middleware (except the public zero-PII QR verification route `/verify/document/{token}`), and controllers/policies enforce strict data-level scoping:

1. **School-Wide Roles (`School Administrator`, `Principal`):**
   - Access results, promotion runs, templates, issued documents, and appeals across all branches (filtered by active `BranchContext`).
2. **Branch-Scoped Roles (`Vice Principal`, `Branch Manager`, `Academic Supervisor`, `Examination Officer`, `Department Head`):**
   - Strictly restricted to students, classes, `promotion_runs`, and `issued_academic_documents` belonging to the user's authorized branches (`BranchContext`). Cross-branch access returns HTTP `403`.
3. **Teacher Scope (`Teacher`):**
   - Restricted to `student_assessment_scores` and `subject_results` for subjects and classes matching the teacher's active Phase 07 `teaching_assignments`. Cannot view or edit scores for unassigned classes/subjects.
4. **Student Scope (`Student`):**
   - Can view **only** their own `published` results (`subject_results`, `term_results`, `annual_results`) and their own `issued` `issued_academic_documents`.
   - Can submit `grade_appeals` (`appeals.submit`) **only** for their own published `subject_results`. Draft, calculated, reviewed, approved-unpublished, or withdrawn results are strictly hidden (HTTP `403`).
5. **Guardian Scope (`Parent`):**
   - Restricted to linked students via `student_guardians` where `can_view_academic = true` and portal access is not blocked.
   - Sees **only** `published` results and `issued` documents for linked children, and can submit `grade_appeals` only for those linked children's published `subject_results`.
6. **Private Files & QR Verification:**
   - `issued_academic_documents.pdf_path` and `grade_appeals.attachment_path` are stored on the private disk and served only through authorized endpoints verifying both permission and student/branch scope.
   - Public `/verify/document/{token}` resolves by opaque 64-character `verification_token` only, never exposing PII in the URL.
