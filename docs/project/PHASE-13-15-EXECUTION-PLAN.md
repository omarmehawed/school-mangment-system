# Execution Plan — Phases 13, 14, and 15

**Date:** 2026-12-24  
**Status:** Plans locked from the repository audit. Implementation has not started.  
**Order:** 13A → gates → 13B → gates → 14 → gates → 15 → gates → combined report.  
**Stop rule:** a red gate or a new product decision stops the run. The defaults in the prerequisite report are already decided and are not stop conditions.

Detailed designs:

- [PHASE-13-15-PREREQUISITES.md](PHASE-13-15-PREREQUISITES.md)
- [../examinations/PHASE-13-INITIAL-AUDIT.md](../examinations/PHASE-13-INITIAL-AUDIT.md)
- [../examinations/ARCHITECTURE.md](../examinations/ARCHITECTURE.md)
- [../results/PHASE-14-INITIAL-AUDIT.md](../results/PHASE-14-INITIAL-AUDIT.md)
- [../portals/PHASE-15-INITIAL-AUDIT.md](../portals/PHASE-15-INITIAL-AUDIT.md)

## Stage 13A — Administration, papers, allocation, offline, grading

Build `app/Modules/Examinations` and register it in `ModuleRegistry` and `bootstrap/providers.php`.

Ship in this order:

1. Types, periods, exam lifecycle, grading lifecycle, history rows.  
2. Exam definition, class targets, schedule conflict service (students, invigilators, approved leave, rooms, calendar).  
3. Question bank UI on the existing `questions` table, plus difficulty, tags, unit, lesson, and types `matching`, `fill_in_blank`, `numerical`.  
4. Paper builder (full page), approval transaction, immutable snapshot.  
5. Classroom bookings, committees, seat allocation with history, invigilator duties, mobile exam-day screen.  
6. Participation statuses, offline score grid, validated workbook import.  
7. Auto-grade of objective snapshot items, manual lines, moderation, incidents with explicit Student Affairs escalate action.  
8. Preliminary publication and `ExaminationScoreSummaryService`.  
9. Six reports (screen, `XlsxExporter`, `ChromiumPdfService`).  
10. Permissions catalog version 13, role mapping, route smoke matrix, IDOR tests, EN/AR keys.

Hub route: `/examinations`. Sidebar: one entry. Create and edit use header button plus `FormDialog`, except the paper builder and the grading screen.

## Stage 13B — Online engine

Add attempts, idempotent autosave, server deadlines, seeded randomization, activity log, student exam screen, invigilator monitor (extend time, invalidate, reopen), queued auto-grade into 13A scores.

Do not expose answer keys to the client before publication rules allow it. Do not describe the activity log as anti-cheating.

## Stage 14 — Results and promotion

Build `app/Modules/Results`.

- Extend `grading_policies`, `grading_scales` usage, and `grading_components`. Do not add parallel scheme tables.
- Collect scores into `student_assessment_scores` from the two summary services and from manual entry.
- Pure calculators with immutable `result_snapshots`.
- Readiness board, then the year-close wizard.
- New enrollments only (`enrollment_kind` `returning` or `repeating`). Idempotent `promotion_runs`.
- Academic history tab, report cards, certificates, publication, appeals.
- `students.promote` remains required for execution.

Promotion code is not written before calculation and approval tests pass.

## Stage 15 — Student and parent portals

Build `app/Modules/Portals` as a layer over existing services.

- Consolidate current student and guardian pages under two layouts.
- Child switcher and portal-block columns on `student_guardians`.
- Requests route into Phase 11, Phase 09, or Phase 14. Threads use `student_request_messages` because `student_requests` cannot store replies.
- Notification list and preferences. In-app only.
- Manifest and a service worker that caches static build assets only.
- IDOR and Playwright mobile flows.

## Gates after every stage

```text
npm run types:check
npm run build
composer lint:check
composer types:check
php artisan test
php artisan app:health-check
npm run test:e2e
```

PHPStan must not gain baseline entries. Tests stay on sqlite memory. E2E stays on the e2e database.

## Acceptance checklist (not yet run)

| # | Item | Stage |
|---|---|---|
| 1 | Types, periods, three documented defaults | 13A |
| 2 | Scheduling and conflict prevention | 13A |
| 3 | Paper approval snapshot ignores later bank edits | 13A |
| 4 | Rooms are classroom bookings; capacity enforced | 13A |
| 5 | Seats differ from student numbers; allocation history kept | 13A |
| 6 | Invigilator conflicts include approved leave | 13A |
| 7 | Offline import rejects bad rows before write | 13A |
| 8 | Grading history and moderation keep original scores | 13A |
| 9 | Incidents do not create disciplinary records | 13A |
| 10 | Phase 14 can read scores only through the summary service | 13A |
| 11 | Server clock, idempotent autosave, auto-submit | 13B |
| 12 | Answer keys withheld from the student payload | 13B |
| 13 | Subject, term, and annual calculations use policy version snapshots | 14 |
| 14 | Promotion inserts enrollments and can be re-run safely | 14 |
| 15 | Report cards and certificates verify by signed token | 14 |
| 16 | Student and parent portals show published data only | 15 |
| 17 | Portal requests do not bypass existing approval services | 15 |
| 18 | No Docker artifacts | all |

## After Phase 15

Finance architecture notes only, then Phase 16. Do not start finance implementation, the teacher portal, or Phase 16 in this program.
