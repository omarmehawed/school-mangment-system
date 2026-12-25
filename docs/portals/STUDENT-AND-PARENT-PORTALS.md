# Student & Parent Portals Architecture (Stage 15)

**Module Key:** `portals` (`app/Modules/Portals/`)  
**Phase:** Stage 15 — Student & Parent Portals  
**Dependencies:** `students`, `student_affairs`, `attendance`, `learning`, `examinations`, `results`, `school_setup` (optional: `finance` behind module toggle)

---

## 1. Architectural Principle: Pure Presentation & Request Layer

Stage 15 (`portals`) is strictly a **pure presentation and request-routing layer** over existing domain modules. It intentionally introduces **zero duplicate domain engines** and **no Teacher Portal**:

| Portal Capability | Authoritative Upstream Module & Contract |
|---|---|
| Student Profile, Enrollments & Guardians | **Phase 08 (`students`)** — `students`, `guardians`, `student_guardians`, `student_enrollments` |
| General Requests, Replies & Parent Summons | **Phase 09 (`student_affairs`)** — `student_requests`, `student_request_replies`, `parent_summons`, `behavioral_incidents` |
| Daily/Period Attendance, Excuses & Early Departures | **Phase 11 (`attendance`)** — `attendance_daily_summaries`, `attendance_records`, `attendance_excuses`, `early_departure_requests`, `authorized_pickups` |
| Lessons, Resources & Homework | **Phase 12A (`learning`)** — `lesson_publications`, `learning_resources`, `homework`, `homework_submissions` |
| Exam Schedules, Seating & Online Attempts | **Phase 13A/13B (`examinations`)** — `exams`, `exam_seat_allocations`, `exam_participations`, `exam_attempts` |
| Published Results, Report Cards & Grade Appeals | **Phase 14 (`results`)** — `subject_results`, `term_results`, `annual_results`, `issued_academic_documents`, `grade_appeals` |
| Financial Summary & Invoices *(Optional)* | **Phase 17 (`finance`)** — rendered only when `finance` module is enabled (see Section 6) |

**Explicit Non-Goals:**
- **No Teacher Portal:** Teachers continue to operate inside the main staff workspace (`learning`, `attendance`, `examinations`, `results`, `staff`).
- **No Duplicate Engines:** Portals never recalculate grades, duplicate attendance summaries, or maintain separate request tables; all reads and mutations delegate to upstream services and policies.

---

## 2. Student Portal (`/portal/student/*`)

### 2.1 Stage-Level Activation Gate
Access to the Student Portal is controlled per educational stage via `educational_stages.student_portal_enabled`:
- **Default:** Disabled for early stages (e.g., KG / Primary) where guardians interact on the student's behalf; enabled for Preparatory / Secondary stages as configured by school administration.
- **Enforcement:** Middleware verifies that the authenticated student has an active enrollment whose `grade_level -> educational_stage.student_portal_enabled` is `true` (in addition to `portal.student.access`). If disabled, the student receives a clear bilingual notice (`403`) rather than partial data.

### 2.2 Mobile-First Bottom Tab Bar
The Student Portal uses a dedicated mobile-first layout with a persistent bottom navigation bar (`RTL/LTR` aware):

| Tab | Arabic Label | Primary Destination |
|---|---|---|
| **Home** | الرئيسية | Today's summary: upcoming lessons/homework due, next exam, recent published results, and active notices. |
| **Learning** | التعلّم | Published lessons, downloadable private resources, and homework list/submission flow (Phase 12A). |
| **Attendance** | الحضور | Own attendance calendar, daily summaries, and excuse status (Phase 11). |
| **Results** | النتائج | Published subject/term/annual results and issued report card PDF downloads (Phase 14). |
| **More** | المزيد | Unified **My Requests**, Exam Schedule / Seating, Profile, Language switcher, and Logout. |

---

## 3. Parent Portal (`/portal/parent/*`)

### 3.1 Header Child Switcher & "All Children" Overview
Parents/guardians with one or more linked students navigate via a persistent **Header Child Switcher**:
- **"All Children" Overview (`/portal/parent`):** Aggregated dashboard cards across all accessible linked children (attendance alerts, pending homework, upcoming exams, newly published results, open requests, and optional finance badge).
- **Single-Child Context (`/portal/parent/children/{student}/...`):** Scoped view of one child's Learning, Attendance, Examinations, Results, Documents, and Requests. Switching children updates the active child context without losing the current section where applicable.

### 3.2 Per-Link Guardian Access Blocking (`student_guardians`)
School administration can block a specific guardian–student link from portal access without deleting the guardian relationship or disabling the guardian's access to other children:

- **Additive Columns on `student_guardians`:**
  - `portal_access_blocked` (`boolean`, default `false`)
  - `portal_blocked_by` (`foreignId -> users.id`, nullable)
  - `portal_blocked_at` (`timestamp`, nullable)
  - `portal_block_reason` (`text`, nullable)
- **Auditability:** Blocking and unblocking actions require `portal.guardian_access.manage`, record the actor/timestamp/reason, and emit an audit trail entry.
- **Runtime Enforcement:** Any query or route resolving linked children filters out links where `portal_access_blocked = true`. Direct URL access to a blocked child's route returns HTTP `403`.

### 3.3 Legacy `/guardian/*` Route Redirects
All legacy Phase 09/11/12A `/guardian/*` routes are preserved as **HTTP 301/302 redirects** to their canonical `/portal/parent/*` equivalents so existing bookmarks, email/notification deep links, and mobile shortcuts continue to work seamlessly without broken URLs.

---

## 4. Unified "My Requests" Hub

Both portals expose a single unified **"My Requests"** experience that aggregates and routes requests to their authoritative upstream modules without creating a parallel request engine:

| Request Category | Upstream Module & Tables | Who Can Submit |
|---|---|---|
| **General Student Requests & Replies** (certificates, letters, inquiries, transfers) | **Phase 09 (`student_affairs`)** — `student_requests` + `student_request_replies` | Student (if stage enabled) & Guardian (unblocked link) |
| **Absence Excuses & Early Departures** | **Phase 11 (`attendance`)** — `attendance_excuses`, `early_departure_requests` | Guardian (unblocked link); Student (read-only status or stage-permitted excuse upload) |
| **Grade Appeals** | **Phase 14 (`results`)** — `grade_appeals` | Student (own published `subject_results`) & Guardian (`can_view_academic = true`, unblocked link) |

Each request thread displays unified status badges, timestamps, and conversation replies (`student_request_replies` for Phase 09 requests), while mutations validate against the upstream module's FormRequests, policies, and rate limits.

---

## 5. Light PWA (`manifest.webmanifest` + Static-Assets-Only `sw.js`)

Stage 15 ships a **Light Progressive Web App (PWA)** shell for fast mobile home-screen installation on Android/iOS:

- **`public/manifest.webmanifest`:** Defines app name, short name, start URL, `display: "standalone"`, theme/background colors, and icons.
- **`public/sw.js` (Strict Security Boundary):**
  - **Caches ONLY versioned static assets** (Vite-built JS/CSS bundles, fonts, icons, and static images).
  - **NEVER caches** authenticated HTML responses, Inertia JSON payloads, API responses, PDFs, or any student/guardian personal data (`Cache-Control: no-store` / network-only for all dynamic/authenticated requests).
  - On logout or service worker version bump, stale caches are purged automatically to prevent cross-user leakage on shared family devices.

---

## 6. Finance Phase 17 Readiness Hook

In accordance with **Financial Architecture Decision D14** (`docs/finance/FINANCIAL-ARCHITECTURE-DECISIONS.md`), the Parent Portal includes a **zero-coupling readiness hook** for Phase 17 (`finance`):

- **Triple Gate:** Financial summary cards, invoice lists, and payment actions render **only** when all three conditions hold:
  1. The optional `finance` module is enabled in `ModuleRegistry` (`module_configurations`).
  2. The guardian–student link has `student_guardians.can_view_financial = true`.
  3. The guardian–student link has `student_guardians.portal_access_blocked = false`.
- **Safe Default:** When `finance` is disabled (as in Stage 15), no financial routes, tabs, or widgets are rendered, and no `Finance` models are imported by `Portals`.

---

## 7. Audited Document Downloads (`portal_document_download_logs`)

Every private document download initiated from the Student or Parent Portal (e.g., issued report cards from `issued_academic_documents`, learning resources from `learning_resources`, or request attachments) is logged to the append-only `portal_document_download_logs` table:
- Captures `user_id`, `portal_type` (`student | parent`), `student_id`, `document_type`, `document_id`, `ip_address`, `user_agent`, and `downloaded_at`.
- Enables compliance auditing and abuse detection without exposing private storage paths.
