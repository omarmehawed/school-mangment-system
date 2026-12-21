# Parent Summons Workflow (`استدعاء ولي الأمر`)

**Module:** `app/Modules/StudentAffairs`  
**Service:** `App\Modules\StudentAffairs\Services\ParentSummonsWorkflowService`  
**Model:** `App\Modules\StudentAffairs\Models\ParentSummons`

---

## 1. State Machine

```mermaid
stateDiagram-v2
    [*] --> draft
    draft --> pending_approval
    draft --> scheduled
    draft --> cancelled

    pending_approval --> approved
    pending_approval --> cancelled

    approved --> scheduled
    approved --> cancelled

    scheduled --> sent
    scheduled --> acknowledged
    scheduled --> rescheduled
    scheduled --> attended
    scheduled --> no_show
    scheduled --> cancelled

    sent --> acknowledged
    sent --> rescheduled
    sent --> attended
    sent --> no_show
    sent --> cancelled

    acknowledged --> rescheduled
    acknowledged --> attended
    acknowledged --> no_show
    acknowledged --> cancelled

    rescheduled --> scheduled
    rescheduled --> sent
    rescheduled --> cancelled

    attended --> closed
    no_show --> rescheduled
    no_show --> closed
    no_show --> cancelled

    closed --> [*]
    cancelled --> [*]
```

---

## 2. Business Rules Enforced in Backend

1. **Working-Day & Holiday Validation:** Before scheduling a summons, `validateAppointmentDate()` checks Phase 05 `SchoolSchedule` (working days / weekend days) and published `SchoolCalendarEvent` holidays (`is_holiday = true`, `status = published`). Scheduling on a weekend or published holiday is rejected with a validation error on `scheduled_date`.
2. **Guardian Communication Permission:** Only guardians linked to the student in Phase 08 `student_guardians` with `can_receive_school_communications = true` and `effective_to IS NULL` can be attached to a summons.
3. **Immutable Status Audit Trail:** Every transition appends a row to `summons_status_histories` recording `from_status`, `to_status`, `actor_user_id`, and `reason`.
4. **No-Show Counter:** Transitioning to `no_show` atomically increments `no_show_count`. The threshold `repeated_no_show_threshold` is configurable in `student_affairs_settings`.
5. **Mandatory Closure Note:** Transitioning to `closed` requires a non-empty `closure_note` (validation error otherwise).
6. **Computed Overdue Flag:** `ParentSummons::isOverdue()` dynamically evaluates whether an open summons (`scheduled`, `sent`, `acknowledged`) has passed `scheduled_date + scheduled_time + overdue_grace_hours` without ever mutating the stored status.
7. **Privacy Separation:** `instructions_to_guardian` is visible to the linked guardian; `internal_notes` and `behavioral_incident_id` are strictly staff-only and never exposed on guardian endpoints.
