# Branch-Level Authorization Architecture

**Project:** School Management System & LMS  
**Status:** Architectural foundation implemented in Phase 03; concrete `Branch` entity binding deferred to Phase 05.

---

## 1. Scope Types (`App\Modules\Auth\Enums\AuthorizationScope`)

1. **`school_wide`:** Roles operating across the entire school installation (`School Administrator`, `Principal`, `Finance Manager`, `HR Manager`).
2. **`branch_scoped`:** Roles assigned to a specific branch (`Branch Manager`, `Vice Principal`, `Floor Supervisor`, `Student Affairs Officer`, `Accountant`, `Cashier`, etc.).
3. **`class_scoped`:** Roles whose resource visibility is further constrained to assigned classes or linked children (`Teacher`, `Assistant Teacher`, `Student`, `Parent`).

## 2. Spatie Teams Evaluation Decision

- Audited `App\Models\User`: **no `HasTeams` trait exists**, so there is zero method conflict with `Spatie\Permission\Traits\HasRoles`.
- **Decision for Phase 03:** Keep `config/permission.php` `teams => false` until Phase 05 introduces the `branches` table, avoiding dummy branch IDs on every permission check in Phase 03.
- **Prepared Integration Point:**
  - Every role already carries a `scope` column (`school_wide`, `branch_scoped`, `class_scoped`).
  - `App\Modules\Auth\Contracts\BranchContext` (bound to `SessionBranchContext`) provides `activeBranchId()`, `setActiveBranchId(?int $branchId, User $user)`, and `isMultiBranchEnabled()`.
  - Unauthorized users are blocked from switching branch context (`AuthorizationException`).
  - **Phase 05 Integration:** When `branches` and user-branch assignments are created, either enable Spatie Teams with `team_foreign_key => 'branch_id'` (strictly per-branch within one school — never multi-tenant across schools) or bind `BranchContext` to validated `Branch` memberships and enforce branch predicates inside module Policies.
