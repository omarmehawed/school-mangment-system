# Phase 15 Initial Audit and Plan

**Date:** 2026-12-24  
**Module to add:** `app/Modules/Portals` (`portals`, core).  
**Role:** presentation and request routing. No second timetable, attendance, learning, examination, or grading engine.  
**Starts only after** Stage 14 gates are green. Teacher, staff, and admin portals are out of scope.

## What already exists and must be consolidated

| Surface today | Portal decision |
|---|---|
| `/student/learning` and lesson pages | Keep the routes. Student portal navigation links to them. Do not copy homework submission code. |
| `/guardian/learning` | Same for the parent portal. Read-only. Parents do not submit homework. |
| `/guardian/attendance` | Parent attendance tab. Excuse and early-departure posts call Phase 11 services. |
| `/guardian/summons` | Parent “More” entry. Summons workflow stays in Student Affairs. |
| Student and guardian “This Week” pages | Become the Home tab content, still fed by the learning and attendance queries that exist now. |
| Fortify login, password, sessions | Reuse. No new authentication stack. No public self-registration. |
| `students.user_id`, `guardians.user_id` | Account link. A stage setting `student_portal_min_stage_id` can disable login for younger stages. |
| `student_guardians` flags | `can_receive_school_communications` gates notification fan-out. Pickup and emergency flags do **not** grant portal access. |
| `student_requests` + `student_request_types` | Document, meeting, information-update, and general requests. Add types by code if missing. |
| Attendance excuses and early departures | Remain Phase 11 records. The portal form posts to those endpoints. |
| Result appeals | Portal form posts into Stage 14 `result_appeals`. |

## Decision: inquiry replies

`StudentRequest` stores one `description` and one `resolution`. It has status history and no message list. That cannot hold a thread.

Stage 15 adds `student_request_messages` (`student_request_id`, author user, body, private attachments, created_at). It does **not** add a parallel ticket table and it does not add a realtime chat product. Absence, early departure, and appeals are not forced into this thread.

## Access restriction

Add columns on `student_guardians`: `portal_access_blocked` (bool, default false), `portal_block_reason`, `portal_blocked_by`, `portal_blocked_at`. Policies deny every child resource when the flag is set. The change is audited.

## Layouts

Two layouts registered only in `app.tsx`, same rule as the rest of the app: pages do not wrap themselves in a shell.

- Student: mobile-first, bottom tabs Home, Learning, Attendance, Results, More.
- Parent: child switcher in the header, plus an all-children overview.

Shared visual language is the Phase 04 set (PageHeader, cards, forms, Tailwind 4, shadcn). No third design system.

Official student fields are read-only. Editable: preferred language, password, and profile photo when school policy allows the photo.

## Pages

### Student

| Route | Data source |
|---|---|
| `/portal/student` | Real counts from attendance, learning, examinations, published results, notifications. Empty states when the service returns nothing. |
| `/portal/student/profile` | `Student` plus current enrollment. |
| `/portal/student/academics` | Year, stage, grade, class, subjects, teachers, history. |
| `/portal/student/timetable` | Phase 10 published timetable, including cancellations and substitutes. |
| `/portal/student/attendance` | Phase 11 summaries. Excuse form only when `attendance_policies.parent_excuse_allowed` is true (student submission uses the same flag until a distinct student flag exists). Students cannot patch attendance rows. |
| `/portal/student/learning` | Redirect or embed existing learning pages. |
| `/portal/student/exams` | Allocated exams, room, seat, history. Enter and resume call Stage 13B controllers. |
| `/portal/student/results` | Published Stage 14 records, documents, history. |
| `/portal/student/notifications` | Database notifications for the user. |
| `/portal/student/settings` | Locale, password, notification preferences. |

### Parent

| Route | Data source |
|---|---|
| `/portal/parent` | Linked children and alerts. |
| `/portal/parent/children/{student}` | Scoped by guardian link. |
| Child timetable, attendance, learning, exams, results | Same services as the student, read-only, publication filters applied. |
| `/portal/parent/requests` | Creates Phase 11, Phase 09, or Phase 14 records. Shows status from those records. |
| `/portal/parent/requests/{request}` | Thread via `student_request_messages` when the underlying record is a student request. |

## PWA

`manifest.webmanifest` and icons from school branding. Service worker caches static assets only (`/build/*`, icons). Authenticated HTML and JSON are never cached. No native app.

## Security

- Policies on every portal query, scoped by `user_id → student` or `user_id → guardian → student_guardians`.
- IDOR tests change the student id, the family, and the branch.
- Certificate and report-card downloads check publication and write an audit row.
- Private files use the existing private disk and authorized download responses.
- Rate limit exam entry, document download, and request creation.
- No student names in verification URLs or log context.

## Permissions to add

- `portal.student.access`
- `portal.guardian.access`
- `portal.requests.create`
- `portal.settings.manage`
- `portal.documents.download`

Student role receives `portal.student.access` plus existing `learning_student.access` and `examinations.take`. Parent role receives `portal.guardian.access` plus existing guardian learning, attendance, and summons permissions.

`examinations.take` is granted in Stage 13B. Stage 15 does not reimplement the exam screen.

## Tests

Route smoke allow/deny for student and parent portal routes. Multiple children. Multiple guardians. Blocked link. Exam entry reaches the 13B attempt. Unpublished results return 403. Document download audit. Each request type creates the expected module’s row. Notification visibility. Playwright mobile: student login, home, language direction, homework; parent login, switch child, results.

## Out of scope

Teacher portal, staff portal, admin portal, new auth, new LMS, new exams, new grading, notification delivery channels (Phase 16), native apps, finance.
