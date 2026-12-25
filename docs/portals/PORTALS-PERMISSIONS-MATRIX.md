# Student & Parent Portals Permissions Matrix (Stage 15 — Catalog Version 16)

**Catalog Version:** `PermissionCatalog::CURRENT_VERSION = 16`  
**Module Key:** `portals`  
**Sources of Truth:** `app/Modules/Auth/Support/PermissionCatalog.php` and `app/Modules/Auth/Support/RoleCatalog.php`

---

## 1. Stage 15 Permission Catalog (4 Permissions)

| # | Permission Key | Group | English Display Name | Arabic Display Name | Primary Purpose |
|---:|---|---|---|---|---|
| 1 | `portal.student.access` | `portals` | Access Student Portal | الدخول لبوابة الطالب | Access `/portal/student/*` routes (additionally gated by `educational_stages.student_portal_enabled`). |
| 2 | `portal.parent.access` | `portals` | Access Parent Portal | الدخول لبوابة ولي الأمر | Access `/portal/parent/*` routes and child switcher across unblocked `student_guardians` links. |
| 3 | `portal.requests.create` | `portals` | Submit Portal Requests | تقديم طلبات البوابة | Submit unified "My Requests" items (Phase 09 `student_requests` & replies, Phase 11 excuses/early departures, Phase 14 grade appeals). |
| 4 | `portal.guardian_access.manage` | `portals` | Manage Guardian Portal Access | إدارة صلاحية دخول ولي الأمر للبوابة | Block or unblock a guardian's portal access per student (`student_guardians.portal_access_blocked`, reason, and audit trail). |

---

## 2. Default Role Mapping Matrix (`RoleCatalog`)

| Permission | School Admin | Principal | Vice Principal | Branch Manager | Student Affairs Officer | Student | Parent |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|
| `portal.student.access` | — | — | — | — | — | ✅ | — |
| `portal.parent.access` | — | — | — | — | — | — | ✅ |
| `portal.requests.create` | — | — | — | — | — | ✅ | ✅ |
| `portal.guardian_access.manage` | ✅ | ✅ | ✅ | ✅ | ✅ | — | — |

- **Other Roles** (Academic Supervisor, Examination Officer, Department Head, Teacher, Assistant Teacher, Floor Supervisor, Admission Officer, Finance Manager, Accountant, Cashier, HR Manager, HR Officer, Librarian, Transportation Officer, Clinic Staff, Activity Coordinator, Inventory Officer): no Stage 15 `portal.*` permissions by default.
- **No Teacher Portal:** Teachers do not receive `portal.student.access` or `portal.parent.access`.

---

## 3. Strict IDOR Boundaries & Data-Level Scoping

Every route in `routes/portals.php` runs behind `['web', 'auth', 'verified']` plus `permission:...` middleware, and portal controllers/policies enforce strict ownership and relationship checks on every request:

1. **Student Portal (`/portal/student/*`):**
   - Requires `portal.student.access`.
   - Resolves the authenticated user's own `Student` record (`students.user_id = auth()->id()`). Students can **never** pass another `student_id` via route parameters, query strings, or request payloads.
   - Verifies the student's active enrollment belongs to an `educational_stage` with `student_portal_enabled = true`; otherwise returns HTTP `403`.
   - **Results & Documents:** Strictly limited to `published` results (`subject_results`, `term_results`, `annual_results`) and `issued` `issued_academic_documents`. Draft, calculated, reviewed, approved-unpublished, or revoked records return HTTP `403`/`404`.
   - **Requests:** Can view and reply only to their own `student_requests` and submit `grade_appeals` only on their own published `subject_results`.

2. **Parent Portal (`/portal/parent/*`):**
   - Requires `portal.parent.access`.
   - Resolves the authenticated user's `Guardian` record (`guardians.user_id = auth()->id()`) and restricts all queries to `student_guardians` links where `portal_access_blocked = false`.
   - **Per-Flag Enforcement on `student_guardians`:**
     - `portal_access_blocked = true` → **complete block** for that child across all portal tabs, switcher, requests, and downloads (HTTP `403`).
     - `can_view_academic = false` → hides Learning, Examinations, Results, and academic report card downloads for that child.
     - `can_view_financial = false` (or `finance` module disabled) → hides Phase 17 financial widgets/endpoints for that child.
   - **Child-Scoped Route Binding:** Every `/portal/parent/children/{student}/...` route validates that `{student}` is an active, unblocked child of the authenticated guardian before loading any child data. Accessing an unlinked or blocked student ID returns HTTP `403`.
   - **Legacy `/guardian/*` Redirects:** Redirect to `/portal/parent/*` and remain subject to the exact same authentication, permission, and IDOR checks.

3. **Guardian Access Management (`portal.guardian_access.manage`):**
   - School-wide roles (`School Administrator`, `Principal`) can block/unblock across all branches.
   - Branch-scoped roles (`Vice Principal`, `Branch Manager`, `Student Affairs Officer`) are restricted to students in their authorized `BranchContext`; cross-branch attempts return HTTP `403`.
   - Every block/unblock records `portal_blocked_by`, `portal_blocked_at`, and `portal_block_reason`.

---

## 4. Rate Limiting

Portal endpoints apply dedicated Laravel rate limiters to protect against abuse, scraping, and spam:

| Endpoint Group | Limiter Purpose | Scope |
|---|---|---|
| **Request Submissions & Replies** (`student_requests`, `student_request_replies`, excuses, early departures, grade appeals) | Prevents form spam and duplicate flood submissions. | Per authenticated `user_id` + IP. |
| **Private Document Downloads** (report cards, learning resources, request attachments) | Prevents automated bulk scraping of PDFs and attachments. | Per authenticated `user_id` + IP. |
| **Portal Read / Child-Switch Endpoints** | Protects shared endpoints from abusive polling while allowing normal mobile navigation. | Per authenticated `user_id`. |

---

## 5. Audited Document Downloads (`portal_document_download_logs`)

All private file downloads served through the Student or Parent Portal are:
1. **Authorized** against the student's ownership or the guardian's unblocked `student_guardians` link (plus `can_view_academic` for academic documents).
2. **Served from private storage** (`storage/private/...`) with `Cache-Control: no-store, private` so neither browsers nor the Light PWA `sw.js` cache sensitive student files.
3. **Logged** to the append-only `portal_document_download_logs` table with:
   - `user_id` (authenticated actor)
   - `portal_type` (`student | parent`)
   - `student_id` (target student)
   - `document_type` (e.g., `issued_academic_document`, `learning_resource`, `student_request_attachment`)
   - `document_id` (polymorphic/entity reference)
   - `ip_address` & `user_agent`
   - `downloaded_at`
