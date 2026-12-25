# Phase 17 — Finance & Installments Implementation Breakdown

**Date:** 2026-12-25  
**Status:** PLANNED (Documentation & Architecture Baseline — Not Yet Implemented)  
**Module Key:** `finance` (Optional, disabled by default) + sub-toggles `installments` and `online_payments`  
**Architecture References:**
- [FINANCE-AUDIT.md](FINANCE-AUDIT.md) — Existing repository hook points
- [FINANCIAL-ARCHITECTURE-DECISIONS.md](FINANCIAL-ARCHITECTURE-DECISIONS.md) — Approved Decisions **D1–D17**
- [FINANCE-ERD-PROPOSAL.md](FINANCE-ERD-PROPOSAL.md) — Planned Phase 17 database schema
- [PAYMENT-FLOW-SPEC.md](PAYMENT-FLOW-SPEC.md) — Payment lifecycles & webhook invariants
- [INTEGRATION-CONTRACT.md](INTEGRATION-CONTRACT.md) — D13 `FinanceChargeContract` & domain events
- [OPEN-QUESTIONS.md](OPEN-QUESTIONS.md) — School-owner policy checklist

---

## 1. Execution Principles

1. **Zero Hardcoded Prices (D1):** Every fee, tuition rate, discount rule, and installment template is stored in MySQL and managed via Admin UI.
2. **Strict Layer Separation (D2):** Pricing Catalog (`billable_items`, `price_lists`), Billing (`charges`, `invoices`, `installments`), and Payments (`payment_transactions`, `payment_allocations`, `payment_events`) evolve on independent lifecycles.
3. **Append-Only Financial Integrity (D8, D11):** Confirmed transactions, payment events, refunds, and adjustments are never mutated or deleted; corrections are recorded as new append-only entries.
4. **Ledger Is the Single Source of Truth (D9):** Browser redirects from payment gateways are never proof of payment. Only verified signed webhooks or server-side `queryStatus` reconciliation confirm settlement.
5. **Optional-Module Safety (D14):** Disabling `finance` allows all other modules to operate charge-free; disabling `finance` after use preserves historical financial records in read-only mode.
6. **Monetary Precision (D15):** All monetary columns use `DECIMAL(12,2)` (never `float`); currency code and formatting come exclusively from `SchoolLocalizationSetting`.
7. **Phase 17 Gateway Boundary (D10):** Phase 17 ships exactly **three** `PaymentGatewayInterface` adapters: **Manual Cash**, **Bank Transfer**, and the in-app **Fake Sandbox Gateway**. Live third-party gateways (Fawry, Paymob, Stripe, etc.) belong exclusively to **Phase 20**.

---

## 2. 20-Subphase Roadmap (`17.01` – `17.20`)

### Dependency Flow Overview

```mermaid
flowchart TD
    S01["17.01 Module Scaffold & Settings"]
    S02["17.02 Pricing Catalog"]
    S03["17.03 Versioned Price Lists"]
    S04["17.04 Student Financial Accounts"]
    S05["17.05 Charges & Snapshots"]
    S06["17.06 Invoicing Engine"]
    S07["17.07 Installment Plans"]
    S08["17.08 Discounts & Waivers"]
    S09["17.09 Payment Ledger & State Machine"]
    S10["17.10 Payment Allocation Engine"]
    S11["17.11 Gateway Interface & Manual Adapters"]
    S12["17.12 Fake Sandbox Gateway Adapter"]
    S13["17.13 Webhooks & Reconciliation"]
    S14["17.14 Refunds & Adjustments"]
    S15["17.15 Cash Drawer & Daily Close"]
    S16["17.16 Branded PDF Documents"]
    S17["17.17 D13 Integration Contract & Events"]
    S18["17.18 RBAC & Admin Workspace UI"]
    S19["17.19 Operational Reports & Exports"]
    S20["17.20 Sandbox Test Suite & Hardening"]

    S01 --> S02 --> S03
    S01 --> S04
    S03 --> S05
    S04 --> S05
    S05 --> S06
    S05 --> S08 --> S06
    S06 --> S07
    S04 --> S09
    S06 --> S10
    S07 --> S10
    S09 --> S10
    S09 --> S11 --> S12 --> S13
    S10 --> S13
    S10 --> S14
    S13 --> S14
    S11 --> S15
    S10 --> S16
    S14 --> S16
    S05 --> S17
    S10 --> S17
    S14 --> S17
    S13 --> S18
    S15 --> S18
    S16 --> S18
    S17 --> S18
    S18 --> S19 --> S20
```

---

### Detailed Subphase Plan

| Subphase | Title | Dependencies | Aligned Decisions | Key Deliverables | Acceptance Criteria |
|---|---|---|---|---|---|
| **17.01** | **Module Scaffold, Registry & Settings** | Phase 05 (`ModuleRegistry`, `SchoolLocalizationSetting`), Phase 08 (`students`, `guardians`) | D1, D14, D15 | `app/Modules/Finance/` directory structure & `FinanceServiceProvider`; update `ModuleRegistry` availability metadata for `finance`, `installments`, `online_payments`; `FinanceSettings` model/service reading currency & rounding from `SchoolLocalizationSetting`; middleware/guard checking `finance` module toggle (including read-only archive mode when turned off after use). | `finance` defaults to `false`; when OFF, finance routes return 404/disabled state and core modules remain unaffected; currency/rounding pulls live from `SchoolLocalizationSetting`; zero `float` money helpers; Larastan L7 & Pint pass. |
| **17.02** | **Pricing Catalog** | `17.01` | D1, D2 | Migration & models for `billable_categories` (tuition, transport, uniforms, trips, exams/appeals, documents, canteen, miscellaneous) and `billable_items` (code, bilingual `name_en`/`name_ar`, category, `is_recurring`, `is_active`, optional tax-extension metadata stub). | Admins can create/edit/archive categories and items; deactivating an item blocks new charges without affecting historical records; unique codes enforced; bilingual validation passes. |
| **17.03** | **Versioned Price Lists & Conflict Detection** | `17.02`, Phase 05 (`branches`, `academic_years`), Phase 06 (`educational_stages`, `grade_levels`) | D1, D2, D3 | Migration & models for `price_lists` and `price_list_items` scoped by academic year, branch, educational stage, grade level, study system, student category, and `effective_from`/`effective_to`; lifecycle (`draft` → `published` → `archived`); `PriceResolverService` with overlap/conflict detection. | Publishing a price list rejects overlapping active scopes for the same `billable_item` + dimensions; editing a published list requires creating a new version; historical price lists remain immutable and queryable. |
| **17.04** | **Student Financial Accounts & Responsible Payer** | `17.01`, Phase 08 (`students`, `guardians`, `student_guardians`) | D5, D15 | Migration & model for `student_financial_accounts` (linked to `students.id`, branch, academic year summary cache, `DECIMAL(12,2)` balance fields, credit balance, status); `ResponsiblePayerResolver` honoring `student_guardians.can_view_financial` and shared `guardian_id` sibling grouping. | Every enrolled student resolves a single financial account; guardian visibility strictly checks `can_view_financial = true`; sibling lookup returns all linked students under the same responsible guardian without duplicating account records. |
| **17.05** | **Charges (Receivables) & Immutable Snapshots** | `17.03`, `17.04` | D2, D4, D5, D13 | Migration & model for `charges` (`source_type`, `source_id`, idempotency key, `billable_item_id`, `price_list_item_id`, frozen `unit_price`, `quantity`, `gross_amount`, `discount_amount`, `net_amount`, frozen bilingual description snapshot, status `draft|posted|partially_paid|paid|cancelled|refunded`); `ChargeService` supporting `amount = 0.00` charge-free pass-through. | Modifying a price list later never alters an existing charge's frozen amounts or labels; duplicate `(source_type, source_id)` requests are idempotent; `0.00` charges settle automatically without creating payment transactions. |
| **17.06** | **Invoicing Engine & Multi-Charge Consolidation** | `17.05`, `17.08` | D2, D4, D5, D11 | Migrations & models for `invoices` and `invoice_items`; sequential per-school invoice numbering; supports single-student and multi-charge / sibling-consolidated invoices for a responsible guardian; lifecycle (`draft` → `issued` → `partially_paid` → `paid` / `voided`). | Issued invoices are immutable (no in-place amount edits); voiding an unpaid invoice requires a reason and records an audit event; invoice totals always equal the sum of frozen `invoice_items` in `DECIMAL(12,2)`. |
| **17.07** | **Installment Plans & Due-Date Scheduling** | `17.06` | D6 | Migrations & models for `installment_plans` and `installments` (gated by `installments` optional toggle); equal and unequal schedules, custom due dates, configurable grace period days, overdue status marking scheduled job, and optional late-fee policy hook (**OFF by default**). | Sum of installment amounts strictly equals invoice/plan principal; grace period prevents premature overdue flagging; overdue job is idempotent; late fees are never assessed unless explicitly enabled and configured in DB. |
| **17.08** | **Discounts, Scholarships & Waivers Engine** | `17.05` | D4, D7, D17 | Migrations & models for `discounts` (fixed or percentage, sibling tiers, merit/need scholarships, staff/waiver, `valid_from`/`valid_to`, `stacking_policy`, `requires_approval`) and `charge_discounts` (frozen applied lines); approval workflow (`pending` → `approved` / `rejected`); non-negative net-amount guard. | Anti-stacking rules prevent unauthorized double discounts; total discounts can never push a charge below `0.00`; approval-required discounts do not reduce payable balance until approved by an authorized user; every approval/rejection is audited. |
| **17.09** | **Internal Payment Transaction Ledger & State Machine** | `17.04` | D8, D9, D11, D15 | Migrations & models for `payment_methods`, `payment_transactions`, `payment_attempts`, and append-only `payment_events` (actor, timestamp, reason, payload hash); explicit `PaymentTransactionStateMachine` enforcing all 9 statuses (`pending`, `processing`, `succeeded`, `failed`, `cancelled`, `expired`, `refunded`, `partially_refunded`, `under_review`) and idempotency keys. | Illegal status transitions throw domain exceptions; every transition appends an immutable `payment_events` row; `payment_transactions` is the sole authority for payment state; no update/delete allowed on `payment_events`. |
| **17.10** | **Payment Allocation Engine** | `17.06`, `17.07`, `17.09` | D5, D6, D11 | Migration & model for `payment_allocations`; `PaymentAllocationService` supporting partial payments, multi-student sibling allocation from one guardian payment, and configurable allocation policies (`oldest_first`, `specific_target`, `unallocated_credit`); transactional balance recalculation with row-level locking. | Sum of allocations for a transaction never exceeds transaction amount; overpayments cleanly become unallocated account credit; partial payments update charge/invoice/installment statuses accurately under concurrent load. |
| **17.11** | **`PaymentGatewayInterface` & Manual Adapters** | `17.09`, `17.10` | D10, D17 | `PaymentGatewayInterface` contract (`createPayment`, `parseAndVerifyWebhook`, `queryStatus`, `refund`) + Gateway Manager; Adapter 1: **Manual Cash** (immediate collection into open cash drawer session); Adapter 2: **Bank Transfer** (reference/slip upload to private storage → `pending` → Finance Reviewer verification/approval → `succeeded` + allocation). | Manual cash payments require an active cash drawer session; bank transfers never mark charges paid until explicitly verified/approved; both adapters write identical ledger structures (`payment_transactions` + `payment_events`). |
| **17.12** | **In-App Fake Sandbox Gateway Adapter** | `17.11` | D9, D10 | Adapter 3: **Fake Sandbox Gateway** (`FakeSandboxGatewayAdapter`, enabled only in local/testing/sandbox mode) with simulated checkout UI/endpoint and deterministic scenario triggers (success, failure, redirect-before-webhook, missing webhook, delayed webhook, duplicate webhook, out-of-order webhook, amount/currency mismatch, invalid signature, partial/full refund). | Sandbox adapter implements the exact `PaymentGatewayInterface` with zero special-case bypasses in the ledger core; signed HMAC payloads are generated and verified using the same pipeline as Phase 20 live gateways. |
| **17.13** | **Webhook Verification, Idempotency & Reconciliation** | `17.10`, `17.12` | D8, D9 | Signed webhook endpoint (`POST /finance/webhooks/{gateway}`); signature verification, amount/currency/reference validation, idempotent event deduplication, out-of-order state guard; UI status-polling endpoint querying our own ledger (redirect page never confirms payment); migrations & models for `reconciliation_runs` and `reconciliation_items`; scheduled `ReconcilePendingPaymentsJob` invoking `queryStatus()`; `under_review` quarantine queue for mismatches. | Invalid signatures return 401/403 with zero DB mutation; amount or currency mismatches move the transaction to `under_review` without allocating funds; missing webhooks are automatically resolved by scheduled `queryStatus` reconciliation; redirect returns never flip status to `succeeded`. |
| **17.14** | **Append-Only Refunds, Reversals & Adjustments** | `17.10`, `17.13` | D11, D17 | Migrations & models for `refunds` and `financial_adjustments` (credit notes, debit adjustments, write-offs); `RefundService` calling `gateway->refund()` (or manual cash/bank payout), reversing `payment_allocations` via offsetting records, updating transaction to `partially_refunded` / `refunded`, and recalculating account balances. | Confirmed `payment_transactions` and `charges` rows are never deleted or overwritten; refund total cannot exceed settled transaction amount; every refund/adjustment requires reason, actor, and approval where configured. |
| **17.15** | **Cash Drawer Sessions & Daily Close** | `17.11` | D17 | Migration & model for `cash_drawer_sessions` (branch, cashier user, opened/closed timestamps, opening float, expected cash total, counted cash, variance, variance note, supervisor verifier user); daily close workflow enforcing segregation of duties (`closed_verified_by !== cashier_user_id`). | A cashier cannot approve/verify their own daily close; expected cash equals opening float + cash collections − cash refunds for that session; closed sessions lock against backdated cash entries. |
| **17.16** | **Branded PDF Receipts, Invoices & Statements** | `17.10`, `17.14`, Phase 05 (`SchoolBranding`) | D12 | Migration & model for `financial_documents` (type: `invoice|receipt|refund_receipt|statement`, unique sequential document number per school, snapshot payload, private storage path); bilingual EN/AR RTL/LTR Blade templates rendered via `ChromiumPdfService` using live `SchoolBranding`; authorized audited downloads. | Every settled payment generates a unique sequential receipt number; PDFs render cleanly in both English (LTR) and Arabic (RTL) with school logo/colors; downloads check branch/guardian permissions and log access. |
| **17.17** | **D13 Integration Contract & Domain Events** | `17.05`, `17.10`, `17.14` | D13, D14 | `FinanceChargeContract` PHP interface + `FinanceChargeService` (when `finance` is ON) + `NullFinanceChargeService` (when `finance` is OFF — charge-free pass-through); domain events `ChargeCreated`, `PaymentSucceeded`, `ChargeCancelled`, `ChargeRefunded`; DTOs matching [INTEGRATION-CONTRACT.md](INTEGRATION-CONTRACT.md). | Calling modules never store prices or payment states; toggling `finance` OFF automatically binds `NullFinanceChargeService` with zero exceptions; `PaymentSucceeded` fires exactly once per settled charge. |
| **17.18** | **RBAC, Permissions Matrix & Admin Workspace UI** | `17.13`, `17.15`, `17.16`, `17.17` | D1, D17 | Add granular `finance.*` permissions to `PermissionCatalog` & `RoleCatalog` (e.g., `finance.catalog.manage`, `finance.pricelists.manage`, `finance.charges.manage`, `finance.discounts.approve`, `finance.payments.collect`, `finance.payments.verify`, `finance.refunds.approve`, `finance.reconciliation.manage`, `finance.cash_drawer.close`, `finance.reports.view`); enforce segregation of duties (discount approver ≠ cash recorder); bilingual EN/AR Inertia React pages under `resources/js/pages/finance/` following Phase 04 design system & `DataTable`/`FormDialog`/`ConfirmDialog` standards. | All routes enforce permission + branch scoping; segregation-of-duties policy blocks self-approval; zero inline static-text `isAr` ternaries; `LayoutArchitectureGuardTest`, `I18nConsistencyGuardTest`, and `CrudInteractionGuardTest` pass. |
| **17.19** | **Operational Reports, Exports & Accounting Boundary** | `17.18` | D12, D16 | 8 operational reports (Collections Summary, Outstanding Balances, Installment Aging, Discounts & Waivers, Refunds & Adjustments, Daily Cash Close, Student Account Statement, Reconciliation & `under_review` Exceptions) with 15-row server pagination, `XlsxExporter` Excel export, and `ChromiumPdfService` PDF export; read-only `AccountingExportContract` DTO boundary for future GL/ERP integration. | All 8 reports match ledger totals to the cent (`DECIMAL(12,2)`); branch scoping enforced on every query; no full GL/chart-of-accounts tables created in Phase 17. |
| **17.20** | **Sandbox Test Suite, Security/IDOR & E2E Hardening** | `17.19` | D8–D17 | Full **Fake Sandbox Gateway Scenario Test Suite** (Section 3 below); concurrent double-payment idempotency tests; RBAC, branch, and guardian `can_view_financial`/`portal_access_blocked` IDOR tests; `RouteSmokeTest` updates; Playwright E2E tests (EN/AR, Desktop/Mobile). | 100% of sandbox scenarios pass; `composer lint:check`, `composer types:check` (PHPStan L7), `npm run types:check`, `npm run build`, `php artisan test`, and `./scripts/run-e2e.sh` all green. |

---

## 3. Fake Sandbox Gateway Scenario Test Suite

All 10 scenarios below **must** be automated in Pest feature tests (`tests/Feature/Finance/SandboxGatewayScenariosTest.php`) during `17.20` using `FakeSandboxGatewayAdapter`, proving that the payment ledger, webhook handler, reconciliation job, and refund engine are production-hardened before any Phase 20 live gateway is connected.

| # | Scenario | Simulated Trigger | Expected Ledger & System Behavior | Invariants Verified |
|---|---|---|---|---|
| **S1** | **Payment Success (Signed Webhook)** | Sandbox initiates payment → returns valid HMAC-signed `succeeded` webhook matching reference, amount, and currency. | `payment_transactions.status`: `pending` → `succeeded`; `payment_events` appended; `payment_allocations` created; charge/invoice marked `paid`; sequential PDF receipt issued; `PaymentSucceeded` event dispatched. | D8, D9, D12, D13 |
| **S2** | **Payment Failure (Declined)** | Sandbox sends valid signed `failed` webhook with decline code. | `payment_transactions.status`: `pending` → `failed`; `payment_events` records decline reason; zero `payment_allocations`; charge/invoice remains unpaid; student can initiate a new `payment_attempt`. | D8, D9 |
| **S3** | **Redirect Before Webhook** | Browser hits return URL with `?status=paid` **before** any webhook is delivered. | Return handler **ignores** query parameters; transaction stays `pending`/`processing`; UI renders "Verifying payment…" and polls our own ledger status endpoint; balance updates only after the signed webhook arrives. | D9 (Redirect is NEVER proof) |
| **S4** | **Missing Webhook → `queryStatus` Reconciliation** | Sandbox marks payment settled internally but drops webhook delivery completely. | Scheduled `ReconcilePendingPaymentsJob` queries `gateway->queryStatus()`, detects settled state, validates amount/currency, records `reconciliation_items`, transitions transaction to `succeeded`, allocates funds, and dispatches `PaymentSucceeded`. | D9, D10 |
| **S5** | **Duplicate Webhook Delivery** | Same signed `succeeded` webhook payload (same gateway event ID / idempotency key) is POSTed 3 times. | First delivery settles and allocates; deliveries 2 and 3 return HTTP 200 idempotent no-op; zero duplicate allocations, zero duplicate receipts, and `PaymentSucceeded` fires only once. | D8, D9, D13 |
| **S6** | **Out-of-Order Webhook** | (a) `succeeded` arrives before `processing`, and (b) stale `failed` or `processing` arrives after `succeeded`. | (a) Transaction transitions cleanly to `succeeded` and ignores later `processing`; (b) terminal `succeeded` state rejects regression to `failed`, logs ignored out-of-order event in `payment_events`, and preserves allocations. | D8, D9 |
| **S7** | **Amount or Currency Mismatch → `under_review`** | Valid signed webhook reports amount `950.00` instead of expected `1000.00` (or wrong currency code). | Webhook is accepted for audit logging, transaction transitions to `under_review`, **zero** allocations are created, charge remains unpaid, and item appears in the Finance Reconciliation `under_review` queue for manual resolution. | D8, D9, D15 |
| **S8** | **Invalid Webhook Signature** | Tampered payload or wrong HMAC signature is POSTed to webhook endpoint. | Endpoint returns HTTP `401`/`403`; security warning logged; **zero** changes to `payment_transactions`, `payment_allocations`, or `charges`. | D9, D17 |
| **S9** | **Partial & Full Refund** | Settled `1000.00` transaction receives a `300.00` partial refund, then a `700.00` remaining refund (plus an attempted `100.00` over-refund). | First refund creates append-only `refunds` row (`300.00`), reverses allocations, sets status `partially_refunded`, emits `ChargeRefunded`, generates refund PDF; second refund sets status `refunded`; third over-refund is rejected with validation error; original `payment_transactions` row is never edited/deleted. | D8, D11, D12, D13 |
| **S10** | **Concurrent Double-Payment Idempotency** | Two simultaneous requests attempt to pay the same charge/invoice with the same idempotency key (and a second test with two distinct keys racing on the same charge). | Same idempotency key returns the single existing `payment_transaction`; racing settlement callbacks acquire row locks so total allocated amount never exceeds charge net amount (any genuine double-collection is routed cleanly to unallocated credit or `under_review`, never corrupting balances). | D8, D9, D10 |

---

## 4. Cross-Phase Impact

### 4.1 Phase 15 — Student & Parent Portals (`app/Modules/Portals/`)

Phase 15 is designed as a presentation and request-routing layer and **must not** implement its own billing or payment logic. Its preparation for Phase 17 is strictly additive and toggle-gated:

- **Module Toggle Gate (D14):** Financial summary cards, invoice/installment tables, receipt download links, and "Pay Now" buttons render **only** when `finance` is enabled in `school_module_settings` (`online_payments` additionally gates the online checkout button). When `finance` is disabled, financial widgets and navigation entries are completely hidden.
- **Guardian Access Control (D5, D17):**
  - Parent Portal financial views strictly enforce `student_guardians.can_view_financial = true`. Guardians with `can_view_financial = false` receive `403 Forbidden` on financial routes and see no balances in child summaries.
  - Parent Portal policies continue to enforce `student_guardians.portal_access_blocked = true` (introduced in Phase 15), denying all child resources including financial views when blocked.
- **Student Portal Visibility:** Students do not see family-level billing or guardian payment controls unless a school explicitly enables a read-only fee-status badge; financial statements and payments remain guardian-scoped by default.
- **No Duplicated Payment State:** Portal status indicators read exclusively from Phase 17's `student_financial_accounts`, `invoices`, and `payment_transactions` via read-only query services.

### 4.2 Phase 18 — School Operations (`app/Modules/Operations/`: Trips, Uniforms, Books, Transport, Canteen)

Phase 18 optional operational modules consume Finance exclusively through the **D13 `FinanceChargeContract`**:

- **Zero Local Pricing or Payment Tables (D1, D13):** Phase 18 modules must **never** create `trip_prices`, `uniform_payments`, `bus_fee_invoices`, or `canteen_transactions` payment ledgers. All item prices live in Phase 17 `billable_items` and `price_lists`.
- **Standardized Charge Creation:** When a student registers for a trip, orders a uniform, subscribes to a bus route, or requests paid books, the Phase 18 module calls `FinanceChargeContract::createCharge()` with `source_type`, `source_id`, `student_id`, `guardian_id`, and `billable_item_id`.
- **Event-Driven Fulfillment:** Phase 18 listens to `ChargeCreated`, `PaymentSucceeded`, `ChargeCancelled`, and `ChargeRefunded` to transition booking/order statuses (e.g., `pending_payment` → `confirmed` or `cancelled`).
- **Optional-Module Independence (D14):** When `finance` is disabled, `NullFinanceChargeService` returns a charge-free pass-through result so Phase 18 features (trips, library, transport routes, uniforms) continue functioning smoothly without payment blockers.

### 4.3 Phase 20 — Live Payment Gateways (`app/Modules/Integrations/`)

Phase 20 connects real production payment providers without touching the Phase 17 core:

- **Adapter-Only Implementation (D10):** Phase 20 adds concrete classes implementing `PaymentGatewayInterface` (e.g., `PaymobGatewayAdapter`, `FawryGatewayAdapter`, `StripeGatewayAdapter`, `GeideaGatewayAdapter`) registered in the Gateway Manager behind the `online_payments` toggle.
- **Zero Core Ledger Changes:** Pricing (`17.02`–`17.03`), billing/installments/discounts (`17.05`–`17.08`), internal ledger & allocations (`17.09`–`17.10`), webhook verification/reconciliation pipelines (`17.13`), refunds (`17.14`), and PDF receipts (`17.16`) require **zero** schema or business-logic modifications.
- **Provider Credentials & Hardening:** Encrypted gateway credentials, webhook signing secrets, IP allowlists, and production rate limiting are configured per installation in Phase 20 without altering Phase 17 contracts.

### 4.4 Earlier Phases (Phases 08, 09, 14 — Prepared Hook Points)

- **Phase 08 (Admissions):** Application/registration fees remain deferred until Phase 17 is enabled, at which point `AdmissionApplication` calls `FinanceChargeContract` using the applicant's financially responsible guardian.
- **Phase 09 (Student Affairs):** `StudentRequestType` already provides the fee-flag hook; when `finance` is enabled, paid document/certificate requests call `FinanceChargeContract` and wait for `PaymentSucceeded` before issuance.
- **Phase 14 (Results & Appeals):** `result_appeals` ships with zero fee columns; when `finance` is enabled, optional appeal fees attach via `source_type = 'result_appeal'` through D13 without altering Phase 14's schema.
