# Finance Module — Cross-Module Integration Contract (D13 & D14)

> **STATUS: PLANNED (Phase 17 — Contract Specification)**
>
> This document defines the **D13 Chargeable Item Contract** and **D14 Optional-Module Behavior** governing how every non-Finance module in the School Management System (Admissions, Student Affairs, Results/Appeals, Transportation, Activities/Trips, Inventory/Uniforms, Library) integrates with the Finance core.

---

## 1. Core Architectural Rules

1. **Zero Local Pricing or Payment Tables (D1, D13):** Consuming modules MUST NEVER store prices, compute discounts, track paid balances, or integrate directly with payment gateways.
2. **Catalog-Driven Pricing (D1, D3):** Consuming modules reference a `billable_item_code` (configured by school admins in Finance). The Finance core resolves the active price from the published `price_list_items` matching the student's academic year, branch, stage, grade, and category.
3. **Immutable Price Snapshot (D4):** When a charge is created, Finance freezes the resolved price, currency, and descriptions into `charges`. Subsequent price-list changes do not alter already-created charges.
4. **Idempotent Charge Creation (D13):** Every charge request carries `(source_type, source_id)`. Finance enforces `UNIQUE(source_type, source_id)` on `charges` so retries return the existing charge rather than duplicating receivables.
5. **Optional Module Pass-Through (D14):** When the `finance` module is **disabled** in `ModuleRegistry` (`school_modules`), the contract switches cleanly to a charge-free pass-through implementation—consuming modules require **zero** `if (financeEnabled)` branching for core business logic.
6. **Zero-Amount Free Items (D13):** When `finance` is enabled, but the resolved catalog price is `0.00`, Finance creates a `waived` / `0.00` charge (or marks it immediately settled without requiring a payment transaction) and dispatches `PaymentSucceeded` immediately so the consuming module's normal event-driven workflow completes seamlessly.

---

## 2. PHP Service Interface (`FinanceChargeContract`)

All consuming modules depend **only** on `App\Modules\Finance\Contracts\FinanceChargeContract`, bound in Laravel's service container to either:
- `App\Modules\Finance\Services\FinanceChargeService` (when `finance` module is enabled), or
- `App\Modules\Finance\Services\DisabledFinanceChargePassThrough` (when `finance` module is disabled).

```php
<?php

declare(strict_types=1);

namespace App\Modules\Finance\Contracts;

use App\Modules\Finance\DTOs\CancelChargeRequest;
use App\Modules\Finance\DTOs\ChargeResult;
use App\Modules\Finance\DTOs\ChargeStatusView;
use App\Modules\Finance\DTOs\CreateChargeRequest;

interface FinanceChargeContract
{
    /**
     * Resolve catalog price and create (or idempotently return) a charge.
     *
     * Idempotency key: ($request->sourceType, $request->sourceId).
     *
     * Behavior matrix:
     * 1. finance module OFF -> returns ChargeResult(mode: 'bypassed_finance_disabled', paymentRequired: false).
     * 2. finance module ON & resolved net_amount == '0.00' -> creates 0.00 settled/waived charge,
     *    emits ChargeCreated + PaymentSucceeded immediately, returns ChargeResult(paymentRequired: false).
     * 3. finance module ON & resolved net_amount > '0.00' -> creates open charge with frozen price snapshot,
     *    emits ChargeCreated, returns ChargeResult(paymentRequired: true).
     */
    public function createCharge(CreateChargeRequest $request): ChargeResult;

    /**
     * Cancel an unpaid charge (e.g., trip booking cancelled before payment).
     * If already paid, throws ChargeAlreadyPaidException (caller must initiate a Refund instead).
     * Emits ChargeCancelled on success.
     */
    public function cancelCharge(CancelChargeRequest $request): ChargeResult;

    /**
     * Read-only lookup of a charge by its consuming module source reference.
     * Works even if the finance module was turned OFF after historical use (D14 read-only preservation).
     */
    public function getChargeStatus(string $sourceType, string $sourceId): ?ChargeStatusView;

    /**
     * Check whether the Finance module is currently active for this school installation.
     */
    public function isFinanceEnabled(): bool;
}
```

### 2.1 Request & Result DTOs

```php
<?php

declare(strict_types=1);

namespace App\Modules\Finance\DTOs;

use Carbon\CarbonImmutable;

final readonly class CreateChargeRequest
{
    /**
     * @param  string  $sourceType        Canonical module entity key, e.g. 'trip_booking', 'uniform_order'
     * @param  string  $sourceId          Unique ID in consuming module (stringified int or UUID)
     * @param  string  $billableItemCode  Admin-configured code in billable_items.code
     * @param  int|null  $studentId       Nullable only for pre-enrollment entities (e.g., admission applications)
     * @param  int|null  $guardianId      Responsible payer guardian (optional; auto-resolved from student_guardians.can_view_financial)
     * @param  int  $academicYearId
     * @param  int  $branchId
     * @param  int  $quantity             Must be >= 1
     * @param  CarbonImmutable|null  $dueDate  Optional override; defaults to item/school policy
     * @param  int|null  $actorUserId     Authenticated user triggering the action
     * @param  array<string, mixed>  $metadata  Non-pricing contextual info (e.g., trip name, uniform size, appeal subject)
     */
    public function __construct(
        public string $sourceType,
        public string $sourceId,
        public string $billableItemCode,
        public ?int $studentId,
        public ?int $guardianId,
        public int $academicYearId,
        public int $branchId,
        public int $quantity = 1,
        public ?CarbonImmutable $dueDate = null,
        public ?int $actorUserId = null,
        public array $metadata = [],
    ) {}
}

final readonly class ChargeResult
{
    /**
     * @param  'charged'|'free_item'|'bypassed_finance_disabled'|'cancelled'  $mode
     * @param  'open'|'partially_paid'|'paid'|'waived'|'cancelled'|'not_required'  $status
     */
    public function __construct(
        public string $mode,
        public string $status,
        public bool $paymentRequired,
        public bool $wasIdempotentReplay,
        public ?int $chargeId,
        public ?string $chargeNumber,
        public string $currencyCode,
        public string $grossAmount,   // DECIMAL(12,2) string, e.g. "350.00"
        public string $discountAmount,// DECIMAL(12,2) string, e.g. "0.00"
        public string $netAmount,     // DECIMAL(12,2) string, e.g. "350.00"
        public ?string $paymentUrl = null,
    ) {}
}
```

---

## 3. Optional-Module (D14) & Free-Item (D13) Behavior Matrix

| Scenario | `finance` Module | Catalog Price | `createCharge()` Result | Payment Required? | Events Emitted | Consuming Module Action |
| --- | --- | --- | --- | --- | --- | --- |
| **Standard Paid Item** | Enabled | `> 0.00` | `mode = 'charged'`, `status = 'open'` | `true` | `ChargeCreated` | Stay in `pending_payment`; unlock on `PaymentSucceeded` |
| **Free Item (Zero Price)** | Enabled | `0.00` | `mode = 'free_item'`, `status = 'waived'` | `false` | `ChargeCreated`, `PaymentSucceeded` (`amount = "0.00"`) | Proceed immediately to confirmed/active state |
| **Finance Disabled** | Disabled | N/A | `mode = 'bypassed_finance_disabled'`, `status = 'not_required'` | `false` | None (or immediate local confirm) | Proceed immediately to confirmed/active state without payment |
| **Finance Turned OFF After Use** | Disabled (was Enabled) | N/A | New calls pass through; `getChargeStatus()` still reads historical `charges` read-only | `false` (for new items) | None | Historical payment badges remain visible read-only; no data loss |
| **Idempotent Retry** | Enabled | Ignored (uses existing snapshot) | Returns existing charge with `wasIdempotentReplay = true` | Same as existing | None (no duplicate event) | Treat as success |

---

## 4. Domain Events & Payloads

All four events are dispatched **after database transaction commit** (`afterCommit`) and carry `source_type` + `source_id` so consuming modules listen selectively without coupling to Finance internals.

| Event Class | Emitted When | Key Payload Fields |
| --- | --- | --- |
| `App\Modules\Finance\Events\ChargeCreated` | A new `charges` record is confirmed | `charge_id`, `charge_number`, `source_type`, `source_id`, `student_id`, `guardian_id`, `billable_item_code`, `currency_code`, `net_amount`, `due_date`, `status`, `occurred_at` |
| `App\Modules\Finance\Events\PaymentSucceeded` | A charge reaches `paid` (or `waived` for `0.00` free items) | `charge_id`, `charge_number`, `source_type`, `source_id`, `student_id`, `payment_transaction_id` (nullable if `0.00`), `amount_paid`, `currency_code`, `receipt_number` (nullable if `0.00`), `occurred_at` |
| `App\Modules\Finance\Events\ChargeCancelled` | An unpaid charge is cancelled | `charge_id`, `charge_number`, `source_type`, `source_id`, `reason`, `actor_user_id`, `occurred_at` |
| `App\Modules\Finance\Events\ChargeRefunded` | A partial or full refund completes against a paid charge | `charge_id`, `charge_number`, `refund_id`, `refund_number`, `source_type`, `source_id`, `refund_amount`, `currency_code`, `is_full_refund`, `reason`, `occurred_at` |

### Example Event JSON (`PaymentSucceeded`)

```json
{
  "event": "finance.payment_succeeded",
  "charge_id": 4821,
  "charge_number": "CHG-2026-004821",
  "source_type": "trip_booking",
  "source_id": "912",
  "student_id": 1045,
  "payment_transaction_id": 2309,
  "amount_paid": "450.00",
  "currency_code": "EGP",
  "receipt_number": "RCP-2026-002309",
  "occurred_at": "2026-12-25T14:22:10Z"
}
```

---

## 5. Six Complete Worked Examples

Each example illustrates: **(a)** `CreateChargeRequest` payload, **(b)** immutable price snapshot created on `charges`, **(c)** domain events emitted, and **(d)** consuming module state transitions.

---

### Example 1 — School Trip Booking (`activities` — Phase 18)

**Scenario:** Guardian books Grade 5 student `#1045` onto the Science Museum Trip (`trip_bookings.id = 912`).

- **(a) Request Payload (`CreateChargeRequest`):**
```json
{
  "source_type": "trip_booking",
  "source_id": "912",
  "billable_item_code": "ACT-TRIP-MUSEUM-2026",
  "student_id": 1045,
  "guardian_id": 310,
  "academic_year_id": 3,
  "branch_id": 1,
  "quantity": 1,
  "due_date": "2027-01-10",
  "actor_user_id": 88,
  "metadata": { "trip_id": 14, "trip_title_en": "Science Museum Field Trip" }
}
```
- **(b) Snapshot Created (`charges`):**
  - `charge_number`: `CHG-2026-004821`, `status`: `open`
  - `description_en_snapshot`: `"Science Museum Field Trip Fee"`, `description_ar_snapshot`: `"رسوم رحلة متحف العلوم"`
  - `unit_amount`: `"450.00"`, `gross_amount`: `"450.00"`, `discount_amount`: `"0.00"`, `net_amount`: `"450.00"`, `currency_code`: `"EGP"`
  - `price_snapshot_json`: `{ "price_list_id": 7, "price_list_version": 2, "price_list_item_id": 114, "grade_level_id": 5 }`
- **(c) Events Emitted:**
  1. On booking: `ChargeCreated(source_type="trip_booking", source_id="912", net_amount="450.00")`
  2. On verified payment: `PaymentSucceeded(source_type="trip_booking", source_id="912", amount_paid="450.00")`
  3. If trip is cancelled after payment: `ChargeRefunded(source_type="trip_booking", source_id="912", is_full_refund=true)`
- **(d) Module State Transitions (`trip_bookings.status`):**
  - `finance` ON (`450.00`): `draft` -> `pending_payment` (on `ChargeCreated`) -> `confirmed` (on `PaymentSucceeded`) -> `cancelled_refunded` (on `ChargeRefunded` with `is_full_refund=true`).
  - `finance` OFF or price `0.00`: `draft` -> `confirmed` immediately.

---

### Example 2 — Uniform Order (`inventory` — Phase 18)

**Scenario:** Guardian orders 2 Winter PE Kits for student `#1045` (`uniform_orders.id = 504`).

- **(a) Request Payload (`CreateChargeRequest`):**
```json
{
  "source_type": "uniform_order",
  "source_id": "504",
  "billable_item_code": "INV-UNIFORM-PE-WINTER",
  "student_id": 1045,
  "guardian_id": 310,
  "academic_year_id": 3,
  "branch_id": 1,
  "quantity": 2,
  "due_date": "2027-01-05",
  "actor_user_id": 88,
  "metadata": { "size": "M", "sku": "PE-W-M" }
}
```
- **(b) Snapshot Created (`charges`):**
  - `charge_number`: `CHG-2026-004822`, `status`: `open`
  - `quantity`: `2`, `unit_amount`: `"300.00"`, `gross_amount`: `"600.00"`, `discount_amount`: `"0.00"`, `net_amount`: `"600.00"`, `currency_code`: `"EGP"`
  - `price_snapshot_json`: `{ "price_list_id": 7, "price_list_version": 2, "price_list_item_id": 132 }`
- **(c) Events Emitted:**
  1. `ChargeCreated(source_type="uniform_order", source_id="504", net_amount="600.00")`
  2. `PaymentSucceeded(source_type="uniform_order", source_id="504", amount_paid="600.00")`
  3. If 1 kit is returned: `ChargeRefunded(source_type="uniform_order", source_id="504", refund_amount="300.00", is_full_refund=false)`
- **(d) Module State Transitions (`uniform_orders.status`):**
  - `submitted` -> `awaiting_payment` (on `ChargeCreated`; stock soft-reserved) -> `ready_for_pickup` (on `PaymentSucceeded`) -> `partially_returned` (on partial `ChargeRefunded`) or `cancelled` (on `ChargeCancelled`, releasing stock).

---

### Example 3 — Transportation Fee (`transportation` — Phase 18)

**Scenario:** Student `#1045` is subscribed to Zone B Two-Way Bus Route for Academic Year 2026–2027 (`transport_subscriptions.id = 219`). Sibling discount (`10%`, pre-approved) applies in Finance.

- **(a) Request Payload (`CreateChargeRequest`):**
```json
{
  "source_type": "transport_subscription",
  "source_id": "219",
  "billable_item_code": "TRN-BUS-ZONE-B-2WAY",
  "student_id": 1045,
  "guardian_id": 310,
  "academic_year_id": 3,
  "branch_id": 1,
  "quantity": 1,
  "due_date": "2026-09-15",
  "actor_user_id": 12,
  "metadata": { "route_code": "R-04", "zone": "B", "direction": "two_way" }
}
```
- **(b) Snapshot Created (`charges` + `charge_discounts`):**
  - `charge_number`: `CHG-2026-004823`, `status`: `open`
  - `unit_amount`: `"8000.00"`, `gross_amount`: `"8000.00"`, `discount_amount`: `"800.00"` (10% sibling discount frozen in `charge_discounts`), `net_amount`: `"7200.00"`, `currency_code`: `"EGP"`
  - Note: May be linked to an `installment_plans` schedule (e.g., 2 term installments of `3600.00` each).
- **(c) Events Emitted:**
  1. `ChargeCreated(source_type="transport_subscription", source_id="219", net_amount="7200.00")`
  2. `PaymentSucceeded(source_type="transport_subscription", source_id="219", amount_paid="7200.00")` (when settled in full, or per-term if billed per term).
- **(d) Module State Transitions (`transport_subscriptions.status`):**
  - `pending_assignment` -> `active_pending_settlement` (seat assigned per school policy) -> `active_paid` (on `PaymentSucceeded`); if withdrawn mid-year, prorated refund emits `ChargeRefunded` -> `terminated`.

---

### Example 4 — Admission Application Fee (`admissions` — Phase 08)

**Scenario:** Prospective parent submits an online admission application (`admission_applications.id = 771`). No `students` record exists yet (`student_id = null`), so the charge is anchored to the applicant/guardian context until conversion.

- **(a) Request Payload (`CreateChargeRequest`):**
```json
{
  "source_type": "admission_application",
  "source_id": "771",
  "billable_item_code": "ADM-APPLICATION-FEE",
  "student_id": null,
  "guardian_id": null,
  "academic_year_id": 4,
  "branch_id": 1,
  "quantity": 1,
  "due_date": "2027-02-01",
  "actor_user_id": null,
  "metadata": {
    "application_number": "ADM-2027-00771",
    "applicant_name": "Omar Khaled",
    "payer_name": "Khaled Mahmoud",
    "payer_phone": "+201001234567"
  }
}
```
- **(b) Snapshot Created (`charges`):**
  - `charge_number`: `CHG-2026-004824`, `status`: `open`
  - `student_id`: `null`, `student_financial_account_id`: `null` (linked to the student's new `student_financial_accounts` upon admission conversion if applicable)
  - `unit_amount`: `"500.00"`, `gross_amount`: `"500.00"`, `net_amount`: `"500.00"`, `currency_code`: `"EGP"`
- **(c) Events Emitted:**
  1. `ChargeCreated(source_type="admission_application", source_id="771", net_amount="500.00")`
  2. `PaymentSucceeded(source_type="admission_application", source_id="771", amount_paid="500.00")`
- **(d) Module State Transitions (`admission_applications.status`):**
  - `draft` -> `pending_application_fee` (on `ChargeCreated`) -> `submitted_for_review` (on `PaymentSucceeded`, unlocking interview scheduling).
  - If `finance` is OFF or `ADM-APPLICATION-FEE` is configured as `0.00`: `draft` -> `submitted_for_review` immediately.

---

### Example 5 — Document / Certificate Fee (`student_affairs` — Phase 09 `StudentRequestType`)

**Scenario:** Guardian requests an Official Enrollment Certificate (`StudentRequestType.code = 'ENROLLMENT_CERT'`, `student_requests.id = 338`) for student `#1045`. The `StudentRequestType` maps to `billable_item_code = 'DOC-ENROLLMENT-CERT'` (no price stored on `student_request_types`).

- **(a) Request Payload (`CreateChargeRequest`):**
```json
{
  "source_type": "student_request",
  "source_id": "338",
  "billable_item_code": "DOC-ENROLLMENT-CERT",
  "student_id": 1045,
  "guardian_id": 310,
  "academic_year_id": 3,
  "branch_id": 1,
  "quantity": 1,
  "due_date": "2026-12-30",
  "actor_user_id": 88,
  "metadata": { "request_type_code": "ENROLLMENT_CERT", "language": "en" }
}
```
- **(b) Snapshot Created (`charges`):**
  - `charge_number`: `CHG-2026-004825`, `status`: `open`
  - `description_en_snapshot`: `"Official Enrollment Certificate Fee"`, `description_ar_snapshot`: `"رسوم شهادة القيد الرسمية"`
  - `unit_amount`: `"100.00"`, `gross_amount`: `"100.00"`, `net_amount`: `"100.00"`, `currency_code`: `"EGP"`
- **(c) Events Emitted:**
  1. `ChargeCreated(source_type="student_request", source_id="338", net_amount="100.00")`
  2. `PaymentSucceeded(source_type="student_request", source_id="338", amount_paid="100.00")`
  3. If request is rejected before issuance and refunded: `ChargeRefunded(source_type="student_request", source_id="338", is_full_refund=true)`
- **(d) Module State Transitions (`student_requests.status`):**
  - `submitted` -> `awaiting_fee_payment` (on `ChargeCreated`) -> `in_review` (on `PaymentSucceeded`, entering Student Affairs queue) -> `issued`.
  - If school configures `DOC-ENROLLMENT-CERT` as `0.00` (free): skips `awaiting_fee_payment` and enters `in_review` immediately.

---

### Example 6 — Grade Appeal Fee (`results` — Phase 14 `grade_appeals`)

**Scenario:** Guardian submits a formal grade appeal for Mathematics Final Exam (`grade_appeals.id = 84`) for student `#1045`. School policy charges a refundable appeal fee (`150.00 EGP`) that is refunded if the appeal succeeds and the grade is raised.

- **(a) Request Payload (`CreateChargeRequest`):**
```json
{
  "source_type": "grade_appeal",
  "source_id": "84",
  "billable_item_code": "RES-GRADE-APPEAL-FEE",
  "student_id": 1045,
  "guardian_id": 310,
  "academic_year_id": 3,
  "branch_id": 1,
  "quantity": 1,
  "due_date": "2027-01-20",
  "actor_user_id": 88,
  "metadata": { "exam_period_id": 6, "subject_code": "MATH-05" }
}
```
- **(b) Snapshot Created (`charges`):**
  - `charge_number`: `CHG-2026-004826`, `status`: `open`
  - `description_en_snapshot`: `"Examination Grade Appeal Fee"`, `description_ar_snapshot`: `"رسوم تظلم نتيجة امتحان"`
  - `unit_amount`: `"150.00"`, `gross_amount`: `"150.00"`, `net_amount`: `"150.00"`, `currency_code`: `"EGP"`
- **(c) Events Emitted:**
  1. `ChargeCreated(source_type="grade_appeal", source_id="84", net_amount="150.00")`
  2. `PaymentSucceeded(source_type="grade_appeal", source_id="84", amount_paid="150.00")`
  3. If appeal is **upheld** (grade changed upward), Finance processes a full refund -> `ChargeRefunded(source_type="grade_appeal", source_id="84", refund_amount="150.00", is_full_refund=true)`
- **(d) Module State Transitions (`grade_appeals.status`):**
  - `draft` -> `pending_fee_payment` (on `ChargeCreated`) -> `submitted_for_recheck` (on `PaymentSucceeded`) -> `upheld` (triggers refund workflow -> `ChargeRefunded`) OR `dismissed` (fee retained).
  - If `finance` is OFF or `RES-GRADE-APPEAL-FEE` is `0.00`: `draft` -> `submitted_for_recheck` immediately.
