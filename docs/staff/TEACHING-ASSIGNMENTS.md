# TEACHING ASSIGNMENTS & CLASS TEACHERS

- **Tables:** `teaching_assignments`, `class_teacher_assignments`.
- **Domain Service:** `App\Modules\Staff\Services\TeachingAssignmentService`.
- **Enforced Rules:**
  1. Subject must be actively offered (`subject_offerings`) for the class's `(academic_year_id, branch_id, grade_level_id)`.
  2. Subject must be in the teacher's `teacher_subjects` list unless `override_subject_rule` is checked by an actor holding `teaching_assignments.override_subject_rule`.
  3. Prevents duplicate active assignments for the same `(teacher_profile_id, subject_id, school_class_id, academic_year_id)`.
  4. Prevents a second primary teacher for the same `(subject_id, school_class_id, academic_year_id)` unless `is_co_teacher = true`.
  5. Enforces teacher branch == class branch (unless school-wide administrator).
  6. Preserves history: closing an assignment sets `is_active = false` and `effective_to`; assigning a new Class Teacher closes the previous active Class Teacher for that class/year inside a DB transaction.
- **Scope Boundary:** No timetable slots, periods calendar, or substitute teachers (deferred to Phase 10).
