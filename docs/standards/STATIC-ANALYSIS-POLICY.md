# Static Analysis Policy (Larastan / PHPStan Level 7)

## Standard
- All PHP code under `app/`, `bootstrap/app.php`, `config/`, `database/`, and `routes/` is analyzed at **PHPStan Level 7** (`phpstan.neon`) with **zero excluded modules**.
- `composer types:check` MUST pass on every PR and phase completion gate.

## Baseline Policy (`phpstan-baseline.neon`)
- `phpstan-baseline.neon` exists strictly to freeze legacy stylistic/type debt from earlier phases (Phases 07–11) so that **every new error immediately fails CI**.
- **Rules:**
  1. Never weaken the level below `7` or exclude any module from `phpstan.neon`.
  2. Never add new entries to `phpstan-baseline.neon` — all new code (Stage 12B, Phase 13+) MUST pass with **0 errors**.
  3. Whenever a baselined file is edited, fix its baselined entries opportunistically and regenerate the baseline so the count only moves downward.
  4. **Mandatory module-level ratchet rule:** Any phase or hardening pass that modifies a module with baseline entries MUST reduce that module's baseline count (even by 1+) and MUST NEVER increase it. Before finishing a phase, compare the per-module baseline count against the table below.

## Current Baseline Counts by Module (Recorded 2026-12-23)
| Module | Baseline Count | Notes |
| --- | :---: | --- |
| `Learning` | **0** | 100% clean at Level 7 |
| `StudentAffairs` | **0** | 100% clean at Level 7 |
| `Academic` | **0** | 100% clean at Level 7 |
| `SchoolSetup` | **0** | 100% clean at Level 7 |
| `Auth` / `Core` / `Support` | **0** | 100% clean at Level 7 |
| `Staff` | 7 | `StaffProfileController.php` |
| `Attendance` | 60 | Mostly `nullsafe.neverNull` on `??` |
| `Students` | 102 | Mostly `nullCoalesce.offset` in `AdmissionWorkflowService.php` |
| `Timetable` | 109 | Mostly `nullsafe.neverNull` & `$full_name_en` accessor PHPDoc |
| **Total** | **278** | Down from 294 after fixing real `argument.type` / `findOrFail` issues |
