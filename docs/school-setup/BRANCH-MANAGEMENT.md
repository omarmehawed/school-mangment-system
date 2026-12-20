# Branch Management Specification

- **Default Branch Guarantee:** `SchoolSetupService::getOrInitializeSchool()` automatically provisions `Main Branch` (`code: MAIN`, `is_default: true`).
- **Protection Rules (`BranchController`):** Only one default branch per installation; cannot deactivate/archive the default branch or the last active branch (`DEFAULT_BRANCH_PROTECTED`, `LAST_ACTIVE_BRANCH_PROTECTED`).
- **Inheritance & Overrides:** `branches.settings_overrides` supports explicit branch overrides over school defaults without duplicating school-wide configuration.
- **User Branch Assignments & `SessionBranchContext`:** `user_branch_assignments` links users to authorized branches; `SessionBranchContext` allows `School Administrator` to switch any active branch and restricts non-admins strictly to assigned branches. Single-branch schools automatically operate on the default branch without UI clutter.
