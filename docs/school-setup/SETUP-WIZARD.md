# Initial School Setup Wizard (13 Steps)

- **Controller & UI:** `SetupWizardController` (`/school-setup/wizard`, `/school-setup/wizard/step`, `/school-setup/wizard/complete`) → `resources/js/pages/school-setup/wizard.tsx` (`school_setup.wizard` permission).
- **13 Steps:** 1. Welcome · 2. School Information · 3. Branding · 4. Branches · 5. Localization · 6. Academic Year · 7. Academic Terms · 8. Working Days · 9. Grading · 10. Attendance · 11. Optional Modules · 12. Review · 13. Complete.
- **Persistence & Idempotency:** Saves draft progress (`wizard_current_step`, `wizard_draft`) inside `DB::transaction` and uses `updateOrCreate` so resuming or repeating steps never duplicates the default branch or academic year. Completing Step 13 sets `setup_completed_at` and transitions school status to `active`.
