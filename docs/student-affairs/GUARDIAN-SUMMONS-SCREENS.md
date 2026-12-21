# Minimal Guardian-Facing Parent Summons Screens

**Route Prefix:** `/guardian/summons`  
**Controller:** `App\Modules\StudentAffairs\Http\Controllers\GuardianSummonsController`  
**Layout:** `ParentLayout` (applied centrally in `resources/js/app.tsx` for `guardian/*`)  
**Permission:** `guardian_summons.access` (assigned to the `Parent` role in `RoleCatalog`)

---

## 1. Scope & Boundary with Phase 15

Phase 09 intentionally delivers **only** the minimal guardian-facing Parent Summons experience needed so guardians can view official summons for their own children, confirm receipt, and (when school settings allow) request a reschedule.

The full Parent Portal (grades, attendance feeds, homework, messaging inbox, invoices) belongs to **Phase 15** and is not implemented here.

---

## 2. Security & Privacy Guarantees

1. **Strict Family Isolation:** Every query and action (`index`, `acknowledge`, `requestReschedule`) restricts records to `Student::query()->visibleToGuardianUser($actor)`. Accessing another family's summons returns `403 Forbidden`.
2. **Strict Response Whitelist:** The controller maps each summons to an explicit allowlist of guardian-safe fields (`summons_number`, `student`, `summons_reason`, `instructions_to_guardian`, `scheduled_date`, `scheduled_time`, `location`, `summons_status`, `acknowledged_at`, `is_overdue`). It **never** returns `internal_notes`, `behavioral_incident_id`, or staff notes.
3. **Receipt != Agreement:** Confirming receipt transitions the summons to `acknowledged` and displays an explicit bilingual notice that confirming receipt acknowledges receipt of the notice only, and does not imply agreement with any findings.
4. **Configurable Reschedule:** Reschedule requests are gated by `student_affairs_settings.guardian_reschedule_allowed` on both backend (`403` when disabled) and frontend.
