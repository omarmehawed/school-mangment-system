# Grading Configuration Specification

- **Tables:** `grading_policies`, `grading_scales`, `grading_components` (all score & weight columns use `DECIMAL`).
- **Grading Systems:** `percentage`, `numerical`, `letter`, `descriptive`, `pass_fail`.
- **Validation (`GradingPolicyController`):** `min_score < max_score`, `passing_score` within `[min_score, max_score]`, scale ranges validated for bounds and non-overlap (`INVALID_GRADE_SCALE_BOUNDS`, `GRADE_SCALE_OVERLAP`), and weighted assessment components must total `100.00%` (`INVALID_COMPONENT_WEIGHTS`).
- **Routes & UI:** `/school-setup/grading` (`grading_policies.view`, `grading_policies.manage`) → `resources/js/pages/school-setup/grading.tsx`.
