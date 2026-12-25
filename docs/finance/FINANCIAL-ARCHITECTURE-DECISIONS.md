# Financial Architecture Decisions (ADRs: D1 – D17)

**Date:** 2026-12-25  
**Status:** Proposed / Locked for Phase 17–20 Design  
**Scope:** Optional Finance (`finance`), Installments (`installments`), Online Payments (`online_payments`), and Chargeable Integrations across Phases 14, 15, 17, 18, and 20.  
**Companion Audit:** [FINANCE-AUDIT.md](FINANCE-AUDIT.md)

---

## Decision Index

| ID | Title | Primary Phase |
|---|---|---|
| **D1** | No Price or Fee in Code (100% DB-Backed, Admin UI Editable) | Phase 17 |
| **D2** | Separation of Pricing, Billing, and Payments | Phase 17 |
| **D3** | Price Catalog & Versioned Price Lists | Phase 17 |
| **D4** | Immutable Price Snapshot on Every Charge & Invoice Line | Phase 17 |
| **D5** | Charges/Receivables, Invoices, Student Financial Account & Responsible Payer | Phase 17 |
| **D6** | Installment Plans, Partial Payments, Allocation & Overdue Policies | Phase 17 |
| **D7** | Discounts, Scholarships & Waivers | Phase 17 |
| **D8** | Internal Payment Transaction Ledger (Single Source of Truth) | Phase 17 |
| **D9** | Server-Verified Payment Confirmation (Redirect Is Never Proof) | Phase 17 & 20 |
| **D10** | `PaymentGatewayInterface` & Three Phase 17 Adapters Only | Phase 17 & 20 |
| **D11** | Append-Only Refunds, Reversals & Adjustments (Immutability) | Phase 17 |
| **D12** | Branded PDF Receipts & Statements with Sequential Receipt Numbers | Phase 17 |
| **D13** | Chargeable Item Contract for Other Modules | Phase 17 & 18 |
| **D14** | Optional Module Behavior (Graceful Disable & Read-Only Preservation) | Phase 17 |
| **D15** | Currency, `DECIMAL(12,2)` Precision, Rounding & Tax Extension Point | Phase 17 |
| **D16** | Operational Finance Scope & Future Accounting Export Boundary | Phase 17 & 19 |
| **D17** | Security, Granular RBAC, Segregation of Duties, Cash Drawer Close & Audit | Phase 17 & 20 |

---

## D1 — No Price or Fee in Code (100% DB-Backed, Admin UI Editable)

### Statement
Zero prices, tuition amounts, late fees, discount values, certificate fees, bus fees, or activity fees may be hardcoded in PHP, TypeScript, configuration files, enums, or database seeders as business logic. Every chargeable item and every monetary amount must be stored in database tables and managed exclusively through the Finance Admin UI.

### Rationale
This is an independent single-school installation deployed across schools with vastly different fee structures, currencies, educational systems, and local regulations. Hardcoding even a single default fee (e.g., an appeal fee or bus fee) causes silent billing errors, requires code deployments for annual fee updates, and violates administrative autonomy.

### Alternatives Considered
- **Config files (`config/finance.php`) or `.env` variables:** Rejected because school Finance Managers cannot safely edit server files, changes are not versioned by academic year, and per-grade/per-branch variations cannot be expressed cleanly.
- **Hardcoded defaults in module services with DB overrides:** Rejected because fallback constants mask misconfigured price lists instead of failing loudly during billing setup.

### Consequences
- All chargeable workflows must look up active catalog/price-list entries at charge-creation time; if a chargeable item has no published price for the target context, billing fails explicitly with an actionable admin message rather than inventing a fallback amount.
- Seeders may only populate empty catalog categories or demo fixtures in development/test environments, never production fee amounts.

---

## D2 — Separation of Pricing, Billing, and Payments

### Statement
The Finance domain is strictly partitioned into three bounded sub-domains with independent lifecycles and data models:
1. **Pricing** (Fee Catalog, Versioned Price Lists, Discount Rules) — defines *what things cost* and *when*.
2. **Billing** (Student Financial Accounts, Charges/Receivables, Invoices, Installment Schedules) — defines *who owes how much* and *when it is due*.
3. **Payments** (Payment Transactions, Attempts, Gateway Adapters, Allocations, Refunds, Receipts) — defines *what money moved*, *how it was verified*, and *which charges it settled*.

### Rationale
Mixing pricing, billing, and payment state in the same tables creates fragile coupling: changing next year's tuition mutates historical invoices, refunding a payment corrupts charge totals, and partial or multi-student payments become impossible to model accurately.

### Alternatives Considered
- **Single `student_fees` table holding amount, discount, due date, and `is_paid` flag:** Rejected because it cannot support partial payments, installment schedules, multi-charge invoices, sibling lump-sum payments, refunds, or mid-year price list revisions.
- **Invoice-centric model where payments are columns on `invoices`:** Rejected because payments can fail, retry, span multiple invoices/siblings, or arrive as unallocated credit.

### Consequences
- Each sub-domain has its own tables, services, state machines, and permissions.
- A payment transaction settles one or more charges/installments through explicit `payment_allocations` rows rather than mutating charge definitions.
- Updating a price list never alters existing charges or invoices; voiding or refunding a payment never deletes the underlying charge.

---

## D3 — Price Catalog & Versioned Price Lists

### Statement
Finance maintains a **Fee Catalog** of named chargeable items (bilingual `name_en`, `name_ar`, `code`, category, `is_recurring`, `is_optional`, `status`) and **Versioned Price Lists** scoped by:
- `academic_year_id` (required)
- `branch_id` (optional — null means all branches)
- `educational_system_id` (optional — study system)
- `educational_stage_id` (optional)
- `grade_level_id` (optional)
- `student_category` (optional — e.g., new, returning, transfer, staff_child)
- `effective_from` and `effective_to` dates

Price lists follow a `draft` → `published` → `archived` lifecycle with explicit version numbers, overlapping-scope conflict detection before publication, and permanent preservation of historical published versions.

### Rationale
Schools routinely vary tuition and service fees across branches, study systems (National, IGCSE, American, IB), stages, grades, and student categories, and occasionally revise mid-year fees for new enrollees while honoring prior commitments. Conflict detection prevents ambiguous pricing at billing time.

### Alternatives Considered
- **Flat `grade_fees` table with a single `amount` column per grade:** Rejected because it cannot represent branch/study-system/student-category differences, effective date windows, or historical versions.
- **In-place editing of active price lists:** Rejected because it destroys historical auditability and creates ambiguity about which price applied on a given date.

### Consequences
- Publishing a new price list runs a deterministic overlap check against existing `published` price lists on the same `(catalog_item, academic_year, branch, study_system, stage, grade, student_category, effective_date_range)` tuple and blocks publication on conflict.
- Published price lists are immutable; changes require cloning into a new `draft` version and publishing it, while old versions remain archived and queryable.

---

## D4 — Immutable Price Snapshot on Every Charge & Invoice Line

### Statement
When any charge or invoice line is generated, Finance copies and freezes the resolved catalog item code, bilingual description, price list ID and version, unit price, quantity, gross amount, applied discount lines (rule ID, type, value, computed discount amount), and net amount onto the charge/invoice line record itself.

### Rationale
Financial records must remain historically self-contained and reproducible years later—even if a catalog item is renamed, a price list is archived, or a discount rule is retired.

### Alternatives Considered
- **Dynamic calculation by joining live `price_list_items` and `discount_rules`:** Rejected because any catalog or rule edit would retroactively alter historical balances, statements, and receipts.

### Consequences
- Every charge and invoice line carries snapshot columns (plus child `charge_discount_lines` snapshot rows).
- Regenerating a PDF invoice or statement always produces the exact figures frozen at issuance.
- Correcting a billing error after confirmation requires an append-only adjustment/credit note (**D11**), never editing the snapshot.

---

## D5 — Charges/Receivables, Invoices, Student Financial Account & Responsible Payer

### Statement
Every student with financial activity has a dedicated `student_financial_account` linked to `students.id` and a designated `responsible_guardian_id` (defaulting to the active `student_guardians` link with `can_view_financial = true` and `is_primary_contact = true`, overridable per student).
- **Charges (Receivables)** represent individual obligations (tuition, bus, activity, certificate, appeal) posted to a student's account.
- **Invoices** group one or more charges (multi-charge invoices) for billing presentation and due-date tracking.
- **Sibling / Multi-Student Payments** allow a single payment transaction from a shared guardian (`guardians.id`) to be allocated across multiple students' accounts and charges via `payment_allocations`.

### Rationale
In real school operations, parents frequently pay for multiple children in a single cash visit, bank transfer, or online checkout, and a single term invoice often bundles tuition, books, and bus fees. Meanwhile, `student_guardians.can_view_financial` already exists in the codebase (`app/Modules/Students/Models/StudentGuardian.php`) to authorize which guardians may view financial data.

### Alternatives Considered
- **Guardian-only ledger without per-student accounts:** Rejected because school administration, promotion/withdrawal clearance, and academic-year reporting require per-student balances and statements.
- **One-payment-per-invoice restriction:** Rejected because it forces cashiers and parents to split a single real-world bank transfer or card payment into artificial separate transactions, breaking bank reconciliation.

### Consequences
- Portal queries enforce `Student::scopeVisibleToGuardianUser($user, 'can_view_financial')` and `portal_access_blocked = false`.
- A single `payment_transaction` records `payer_guardian_id` (nullable for walk-in/sponsor payments) and distributes its settled amount across one or more `charge_id` / `installment_id` rows via `payment_allocations`.
- Per-student balance is always deterministically derivable from posted charges, adjustments, and settled allocations.

---

## D6 — Installment Plans, Partial Payments, Allocation & Overdue Policies

### Statement
When the optional `installments` module is enabled (depends on `finance`), Finance supports configurable **Installment Plans** (equal or unequal custom splits, explicit due dates, and grace period days) attached to a student's eligible charges or invoice.
- **Partial payments** are first-class: any payment may partially settle one or more installments.
- **Allocation policies** are configurable per school and selectable at payment time:
  1. `oldest_first` (FIFO by due date — default)
  2. `specific_target` (cashier or payer selects specific charge/installment rows)
  3. `unallocated_credit` (excess or advance payment held as credit on the student/payer account for later allocation)
- **Overdue rules** transition unpaid installments past `due_date + grace_days` to `overdue` via a scheduled job and trigger configurable reminder notifications.
- **Late-fee policy** is optional and **OFF by default**; when explicitly enabled by the school, late fees are generated as separate DB-configured charges (never hardcoded) with full audit trail.

### Rationale
Most private and international schools collect annual tuition in 2–10 installments with varied schedules and frequent partial payments. Leaving late fees OFF by default respects schools with religious, cultural, or policy prohibitions against late penalties while supporting schools that require them.

### Alternatives Considered
- **Fixed equal-split installments only:** Rejected because schools commonly require a larger first installment (e.g., 40% registration + three 20% installments).
- **Automatic late fees baked into overdue status:** Rejected because many schools do not charge late fees, and mutating an existing installment's principal breaks auditability.

### Consequences
- Installment schedules belong to the Billing sub-domain and track `principal_amount`, `allocated_amount`, `due_date`, `grace_until`, and `status` (`scheduled|due|partially_paid|paid|overdue|cancelled`).
- If `installments` is disabled, Finance still supports full and partial payments directly against charges/invoices.

---

## D7 — Discounts, Scholarships & Waivers

### Statement
Finance supports configurable **Discounts, Scholarships, and Waivers** with:
- **Calculation types:** fixed amount or percentage.
- **Rule types:** manual grant, scholarship program, staff-child discount, **sibling discount rules** (automatically resolved via shared active `guardian_id` in `student_guardians`, e.g., 2nd/3rd child tiers), and temporary/time-bounded discounts (specific term or academic year).
- **Approval workflow:** creating/requesting a non-automatic discount or waiver enters `pending_approval` and requires approval by a user with `finance.discounts.approve` before taking effect.
- **Anti-stacking & caps:** each discount rule declares a stacking policy (`exclusive`, `stackable`, `highest_only`) and priority order, plus an explicit maximum cap.
- **Non-negative guard:** total discounts on any charge can never exceed the charge's gross amount (`net_amount >= 0.00` enforced in both service logic and DB constraints).
- **Full audit:** every grant, approval, rejection, and revocation records actor, timestamp, reason, and snapshot.

### Rationale
Discounts and fee waivers are the highest-risk area for revenue leakage and unauthorized favoritism in schools. Enforcing anti-stacking, non-negative bounds, and maker-checker approval protects school finances while supporting common policies like sibling discounts.

### Alternatives Considered
- **Free-text "discount amount" input on invoice creation:** Rejected because it bypasses approval workflows, makes sibling/scholarship reporting impossible, and invites abuse.
- **Unlimited stacking of percentage discounts:** Rejected because overlapping sibling + scholarship + early-bird rules can easily exceed 100% or create unintended compounding.

### Consequences
- Sibling discount evaluation reads active `student_guardians` relationships (never a manual free-text sibling count).
- Once applied to a confirmed charge, the resolved discount breakdown is frozen in the charge snapshot (**D4**); post-billing waivers are recorded as append-only credit adjustments (**D11**).

---

## D8 — Internal Payment Transaction Ledger (Single Source of Truth)

### Statement
Our application owns an internal **Payment Transaction Ledger** that is the sole authoritative record of payment state across all channels (cash, bank transfer, sandbox, and future online gateways):
- `payment_transactions`: canonical payment record (`reference_number`, `idempotency_key`, `gateway_code`, `provider_reference`, `payer_guardian_id`, `branch_id`, `amount`, `currency_code`, `status`, `confirmed_at`, `created_by`).
- `payment_attempts`: individual initiation/checkout/retry attempts against a gateway for a transaction, storing request/response metadata (sanitized, never raw PAN/CVV).
- **Canonical 9-status state machine** on `payment_transactions`:
  1. `pending`
  2. `processing`
  3. `succeeded`
  4. `failed`
  5. `cancelled`
  6. `expired`
  7. `refunded`
  8. `partially_refunded`
  9. `under_review`
- `payment_events`: **append-only** immutable event log recording every state transition, webhook receipt, status query, and manual review decision with **who** (`actor_type`: `user|webhook|job|system`, `actor_id`), **when** (`occurred_at`), **why** (`reason` / `event_type`), `from_status`, `to_status`, and sanitized `payload`.

### Rationale
External payment gateways differ wildly in their status vocabularies, retry semantics, and data retention. Owning a normalized ledger with an explicit 9-status state machine and append-only event history guarantees consistent reporting, safe retries, dispute resolution, and provider independence.

### Alternatives Considered
- **Storing gateway-specific status strings directly on invoices:** Rejected because switching or adding gateways leaks vendor semantics across the entire app and breaks reporting.
- **Overwriting a single `status` column without an event log:** Rejected because it destroys forensic evidence when investigating duplicate webhooks, timeouts, or manual reviews.

### Consequences
- All UI screens, receipts, balances, and cross-module notifications read exclusively from `payment_transactions` and `payment_allocations`.
- Illegal state transitions (e.g., `succeeded` → `failed`, or `refunded` → `pending`) are rejected by a dedicated `PaymentStateMachine` class.

---

## D9 — Server-Verified Payment Confirmation (Redirect Is Never Proof)

### Statement
A browser redirect, return URL, callback query parameter, or client-side SDK success callback is **NEVER** accepted as proof of payment.
- A payment transaction transitions to `succeeded` **only** after:
  1. A cryptographically signed, verified server-to-server webhook (`parseAndVerifyWebhook`), **or**
  2. An authenticated server-to-server status query (`queryStatus`) initiated by our backend, **or**
  3. An authorized staff confirmation for offline channels (Manual Cash / verified Bank Transfer).
- After a user returns from a gateway redirect, the frontend displays a "Verifying payment…" state and polls **our** backend endpoint for **our** recorded `payment_transactions.status`.
- Every webhook/query verification enforces:
  - **Cryptographic signature / HMAC verification** (constant-time comparison).
  - **Exact amount, currency (`SchoolLocalizationSetting.currency_code`), and merchant reference matching** against our `payment_transactions` row.
  - **Idempotency keys** and unique `(gateway_code, provider_event_id)` deduplication.
  - **Resilience to duplicate, late, and out-of-order webhooks** (e.g., a late `succeeded` webhook arriving after local `expired` or a duplicate `succeeded` webhook).
  - **Automated retries** for transient query failures and a scheduled **reconciliation job** that polls unresolved `pending`/`processing` transactions.
  - **`under_review` queue:** any mismatch (amount/currency discrepancy, late success after expiry/cancellation, or conflicting provider events) moves the transaction to `under_review`, never auto-credits the student balance, and alerts Finance Managers for manual resolution.

### Rationale
Redirect URLs can be forged, replayed, dropped when a parent closes their mobile browser, or arrive before/after server webhooks. Trusting client redirects is a critical security vulnerability that allows forged receipts and uncollected tuition.

### Alternatives Considered
- **Marking payment paid on return URL with query-string signature:** Rejected because network drops prevent return URLs from firing (causing paid parents to look unpaid) and browser-side flows are more exposed to tampering/replay.
- **Auto-accepting late webhooks after expiry:** Rejected because the parent may have already paid via another attempt or cash; routing to `under_review` prevents silent double-crediting.

### Consequences
- Redirect controller endpoints are strictly read-only with respect to payment confirmation; they may trigger an asynchronous or bounded server-side `queryStatus` check, never a blind status write.
- `under_review` transactions have a dedicated admin queue with audit-logged resolution actions (`confirm_and_allocate`, `mark_failed`, `initiate_refund`).

---

## D10 — `PaymentGatewayInterface` & Three Phase 17 Adapters Only

### Statement
All payment channels implement a single backend contract `PaymentGatewayInterface` exposing four methods:
- `createPayment(PaymentIntentRequest $request): GatewayInitiationResult`
- `parseAndVerifyWebhook(Request $request): VerifiedWebhookEvent`
- `queryStatus(PaymentTransaction $transaction): GatewayStatusResult`
- `refund(PaymentTransaction $transaction, string $amount, string $reason): GatewayRefundResult`

**Phase 17 ships with exactly three adapters:**
1. **Manual Cash (`manual_cash`):** Desk collection recorded by an authorized Cashier/Accountant, tied to an open cash drawer session.
2. **Bank Transfer (`bank_transfer`):** Reference number + optional private proof-of-transfer attachment uploaded by parent or staff, starting in `pending` / `under_review` until verified by Finance staff.
3. **In-App Fake Sandbox Gateway (`fake_sandbox`):** A first-class local test gateway (available when `online_payments` sandbox mode is active in non-production or staging/testing environments) with an interactive simulator UI and signed local webhook emitter capable of deterministically simulating:
   - Immediate `succeeded`
   - `failed` / `cancelled` / `expired`
   - **Redirect-without-webhook** (verifies polling + reconciliation job)
   - **Delayed webhook** (arrives after user leaves return page)
   - **Duplicate webhook** (verifies idempotency)
   - **Out-of-order webhook** (e.g., `succeeded` after `expired` or `processing` after `succeeded`, verifying state machine & `under_review` queue)

**Real third-party payment providers** (e.g., Paymob, Fawry, Stripe, Moyasar) are explicitly deferred to **Phase 20**.

### Rationale
Building and testing the entire payment ledger, webhook verification pipeline, idempotency, polling UI, and reconciliation engine against a deterministic in-app Fake Sandbox Gateway eliminates external vendor flakiness during Phase 17 while proving every edge case under automated Pest and Playwright tests.

### Alternatives Considered
- **Integrating a live payment provider (e.g., Stripe or Paymob) in Phase 17:** Rejected because provider selection varies by country/school, requires merchant accounts/credentials, and couples core ledger verification to external sandbox uptime.
- **Skipping online payment plumbing until Phase 20:** Rejected because retrofitting async webhooks, idempotency, and `under_review` onto a cash-only design always causes major schema rewrites.

### Consequences
- Phase 20 adds real provider adapters by implementing `PaymentGatewayInterface` and registering them in a gateway resolver, without modifying billing, ledger, or allocation services.
- `fake_sandbox` must be strictly guarded against accidental enablement in live production billing (explicit environment/config guard and visible "SANDBOX" watermark on any sandbox receipt).

---

## D11 — Append-Only Refunds, Reversals & Adjustments (Immutability)

### Statement
Confirmed financial records — posted charges, issued invoices, settled `payment_transactions`, `payment_allocations`, `payment_events`, and issued receipts — are **immutable** and may **never** be edited in place or deleted (`DELETE` / `UPDATE` of monetary amounts is forbidden in application code).
- **Refunds** create a new append-only `refund_transactions` entry linked to the original `payment_transaction_id`, updating only the parent transaction's lifecycle status (`partially_refunded` / `refunded`) via `PaymentStateMachine` and logging a `payment_events` row.
- **Reversals / Voids** (e.g., a mistaken cash entry or bounced bank transfer) create an explicit counter-entry (`reversal`) with mandatory reason and approver.
- **Billing Adjustments / Credit Notes / Post-Billing Waivers** create new append-only `financial_adjustments` rows linked to the target charge/account.

### Rationale
Financial accountability and school audits require an unbroken trail of every number ever shown to a guardian or counted in a daily cash close. In-place edits destroy audit evidence and make reconciliation impossible.

### Alternatives Considered
- **Soft-deleting mistaken payments or editing charge amounts:** Rejected because it breaks sequential receipt integrity, invalidates previously printed statements, and enables concealed fraud.

### Consequences
- Draft charges/invoices (before confirmation/issuance) may be edited or discarded; once confirmed/issued, all corrections are append-only entries.
- Receipts for reversed/refunded payments remain archived and are visibly marked `VOIDED` or `REFUNDED` if re-viewed, rather than deleted.

---

## D12 — Branded PDF Receipts & Statements with Sequential Receipt Numbers

### Statement
All financial PDFs — payment receipts, invoices, credit/refund notes, and student financial statements — are rendered via the existing `App\Support\Pdf\ChromiumPdfService` using bilingual (EN/AR, RTL/LTR) Blade templates branded with `SchoolProfile` and `SchoolBranding` (school name, logo, colors, contact details).
- Every confirmed payment receipt receives a **unique, gap-free sequential receipt number per school** (e.g., `RCP-2026-000001`), generated inside a serialized DB sequence/counter lock (`financial_sequences` with `SELECT ... FOR UPDATE`).
- Receipts and invoices are stored/regenerated from frozen snapshot data (**D4**) and include a verification code/metadata block.

### Rationale
`ChromiumPdfService` already provides full Arabic HarfBuzz shaping and RTL/LTR CSS `@page` rendering on native Ubuntu with zero extra dependencies. Gap-free sequential receipt numbering is a standard accounting and regulatory requirement for schools.

### Alternatives Considered
- **Using auto-increment `payment_transactions.id` as the receipt number:** Rejected because failed, expired, or cancelled payment attempts consume IDs and create gaps in receipt numbering.
- **Adding a second PHP PDF library (DomPDF/TCPDF):** Rejected because DomPDF struggles with Arabic shaping and duplicates `ChromiumPdfService`.

### Consequences
- Receipt numbers are allocated **only** when a payment reaches `succeeded` (never on `pending` or `failed`), inside the same database transaction that records settlement.
- Voiding or refunding a payment never reuses or deletes its receipt number.

---

## D13 — Chargeable Item Contract for Other Modules

### Statement
Other modules (`Admissions`, `StudentAffairs`, `Results` appeals, and Phase 18 `transportation`, `activities`, `library`, `inventory`) **never** store prices, compute discounts, or track payment state. Instead, they integrate with Finance through a single **Chargeable Item Contract**:
- **Inbound command:** `FinanceChargeService::createChargeForSource(ChargeableItemRequest $request)` accepting:
  - `source_type` (stable string key, e.g., `admission_application`, `student_request`, `result_appeal`, `bus_subscription`, `activity_registration`, `library_fine`, `inventory_issue`)
  - `source_id` (foreign record ID)
  - `student_id`
  - `guardian_id` (optional responsible payer hint)
  - `catalog_item_code` (or mapped catalog item ID)
  - `academic_year_id`, `branch_id`, optional `quantity`, `metadata`
- **Free items skip payment:** If the resolved catalog item has price `0.00` (or the school has no fee mapped for that item), the contract returns a `ChargeResult::free()` immediately without creating a payment requirement.
- **Outbound domain events:** Finance dispatches four canonical events that source modules listen to:
  1. `ChargeCreated`
  2. `PaymentSucceeded`
  3. `ChargeCancelled`
  4. `ChargeRefunded`

### Rationale
Decoupling operational modules from Finance prevents pricing logic from leaking across 6+ modules, allows every operational module to work identically whether `finance` is enabled or disabled, and ensures uniform receipts, discounts, and reporting across all school revenue streams.

### Alternatives Considered
- **Direct foreign keys and `amount`/`paid_at` columns inside `student_requests`, `result_appeals`, `bus_subscriptions`, etc.:** Rejected because it duplicates billing logic, breaks unified student statements, and forces non-finance modules to know about payment gateways and refunds.

### Consequences
- Source modules remain lightweight: they optionally display a Finance-provided badge/summary (`charge_status`) via a read-only query interface and react to the 4 domain events (e.g., activating a bus subscription or unlocking a certificate upon `PaymentSucceeded`).
- A unique constraint on `(source_type, source_id, catalog_item_id)` (for active non-cancelled charges) prevents duplicate billing from retried requests.

---

## D14 — Optional Module Behavior (Graceful Disable & Read-Only Preservation)

### Statement
`finance`, `installments`, and `online_payments` are **optional modules** (`default_enabled: false`) governed by `ModuleRegistry` and `school_module_settings`:
- **When `finance` is OFF:** All other modules (`Admissions`, `StudentAffairs`, `Results`, `Portals`, and Phase 18 operations) operate 100% charge-free with zero financial prompts, zero finance nav items, and zero errors.
- **When `finance` is turned OFF after prior use:** Existing financial tables and records are **never deleted or truncated**. Operational write workflows (creating new charges, recording new payments, online checkout) are disabled, while authorized admins (`finance.view` / `finance.export`) retain **read-only** access to historical statements, receipts, and reports for audit/compliance.
- **Sub-module dependencies:** `installments` and `online_payments` require `finance` to be enabled; disabling `installments` or `online_payments` individually preserves existing installment schedules/online transaction history read-only while continuing to allow core Finance operations.

### Rationale
Public schools, charity schools, and schools using an external ERP may run the platform with `finance` permanently OFF, while a school migrating away from the built-in Finance module still has legal obligations to retain historical financial records.

### Alternatives Considered
- **Hard-hiding all financial data when `finance` is turned OFF:** Rejected because schools need historical receipts and statements for audits even after disabling active billing.
- **Requiring `finance` to be always-on core:** Rejected because it violates the product's modular optional-addon design in `ModuleRegistry.php`.

### Consequences
- Phase 17 introduces a centralized `ModuleGate` service + middleware distinguishing `module_active` (allows writes) from `has_historical_data` (allows read-only archive access when disabled).
- Every cross-module call to `FinanceChargeService` gracefully short-circuits to a no-op / charge-free result when `finance` is disabled.

---

## D15 — Currency, `DECIMAL(12,2)` Precision, Rounding & Tax Extension Point

### Statement
- **Single currency per installation:** Read exclusively from `school_localization_settings.currency_code` (along with `number_format`, `decimal_separator`, and `thousands_separator` from `app/Modules/SchoolSetup/Models/SchoolLocalizationSetting.php`). Every financial record snapshots `currency_code` at creation for defensive verification.
- **Exact decimal storage & arithmetic:** All monetary columns use SQL `DECIMAL(12,2)` (max `9,999,999,999.99`). PHP `float` is **strictly forbidden** for monetary storage, arithmetic, or comparison; calculations use integer minor units or `bcmath` (`scale = 2` with explicit half-up rounding via a dedicated `Money` value object).
- **VAT / Taxes:** Out of scope for Phase 17 implementation, but the schema reserves a clean **extension point**: `tax_rate` (nullable `DECIMAL(5,4)` default `0`), `tax_amount` (`DECIMAL(12,2)` default `0.00`), and `tax_code` (nullable string) on charge/invoice lines so future tax compliance does not require breaking schema migrations.
- **Open Question (Tracked for Product Sign-Off before Phase 17B/20):** Should schools in VAT-mandated jurisdictions (e.g., KSA ZATCA / UAE VAT) configure tax-inclusive vs. tax-exclusive pricing per catalog item, and is e-invoicing QR/XML required in Phase 20?

### Rationale
Floating-point binary representation introduces penny-rounding drift (`0.1 + 0.2 !== 0.3`), which corrupts ledgers and reconciliation. Reading currency and formatting from `SchoolLocalizationSetting` guarantees consistency across the entire school installation.

### Alternatives Considered
- **Multi-currency billing per student in Phase 17:** Rejected because FX rate management, realized/unrealized FX gains, and cross-currency allocation add disproportionate complexity for a single-school installation.
- **Storing amounts as `float` / `double`:** Rejected due to IEEE-754 precision errors.
- **Omitting tax columns completely:** Rejected because retrofitting `tax_amount` onto immutable charge snapshots later is painful.

### Consequences
- All PHPStan/code reviews reject `float` types in Finance domain services; API JSON payloads serialize monetary values as formatted strings (e.g., `"1250.00"`) or integer minor units alongside `currency_code`.
- Rounding rules are centralized in a single tested `Money` / `CurrencyFormatter` utility.

---

## D16 — Operational Finance Scope & Future Accounting Export Boundary

### Statement
Phase 17 delivers **School Operational Finance**, **not** a full double-entry General Ledger (GL), Chart of Accounts, Accounts Payable, or Payroll accounting suite.
- **In-scope operational reports** (screen UI + `XlsxExporter` + `ChromiumPdfService` where applicable):
  1. Collections Report (by date range, branch, payment channel, cashier, catalog category)
  2. Outstanding Balances & Aging Report (by branch, stage, grade, class, student)
  3. Installments Schedule & Overdue Report
  4. Discounts, Scholarships & Waivers Report
  5. Refunds, Reversals & Adjustments Report
  6. Daily Cash Collection & Cashier Drawer Close Report
  7. Student / Family Financial Statement (PDF + screen)
  8. Payment Gateway Reconciliation & `under_review` Queue Report
- **Future Accounting Export Boundary:** Every catalog item and payment channel carries an optional `external_account_code` (nullable string) and Finance exposes a deterministic, date-bounded **Accounting Summary Export** (CSV/XLSX via `XlsxExporter`) grouped by posting date, branch, `external_account_code`, and debit/credit summary so schools using QuickBooks, Xero, Odoo, or local ERP software can import journal batches cleanly without turning the SMS into a GL.

### Rationale
Schools already use dedicated accounting software for tax filings, vendor payables, fixed assets, and audited financial statements. Building a partial GL inside an SMS creates maintenance burden without replacing external accounting tools, whereas operational reports + clean journal exports cover 100% of school finance desk needs.

### Alternatives Considered
- **Building a full double-entry Chart of Accounts & GL in Phase 17:** Rejected as out-of-scope complexity that delays core tuition/installment/payment delivery.
- **No accounting export metadata at all:** Rejected because schools need a clean bridge from tuition collections to their external accountant.

### Consequences
- Finance stays focused, fast, and auditable for school Finance Managers, Accountants, and Cashiers.
- Optional `external_account_code` fields remain dormant (nullable) until a school chooses to map them for export.

---

## D17 — Security, Granular RBAC, Segregation of Duties, Cash Drawer Close & Audit

### Statement
Finance enforces defense-in-depth access control, maker-checker governance, cash accountability, and immutable auditing:
- **Granular RBAC permissions** (extending `PermissionCatalog.php` while preserving existing `finance.view`, `finance.create_payment`, `finance.refund`, `finance.export`, and `installments.*` keys):
  - `finance.catalog.manage` (fee items & draft price lists)
  - `finance.price_lists.publish` (publish/archive versioned price lists)
  - `finance.charges.manage` (generate/post charges & invoices)
  - `finance.discounts.request` (propose manual discounts/waivers)
  - `finance.discounts.approve` (approve/reject discounts/waivers)
  - `finance.adjustments.create` / `finance.adjustments.approve` (credit notes, reversals, write-offs)
  - `finance.payments.verify` (verify bank transfers & resolve `under_review` transactions)
  - `finance.cash_drawer.operate` (open/close own cash drawer session)
  - `finance.cash_drawer.audit` (review/approve variance on closed cash drawers)
  - `finance.gateways.manage` (configure gateway settings & secrets — restricted to System Admin / Finance Manager)
  - `finance.audit.view` (view financial audit logs and payment event timelines)
- **Segregation of Duties (SoD) enforced in service layer:**
  - The user who **requests** a discount/waiver/adjustment **cannot** be the user who **approves** it (`requested_by !== approved_by`).
  - A Cashier who **records cash payments** in a drawer session **cannot** approve their own cash drawer variance or approve discounts on payments they collect.
  - Refund execution requires `finance.refund` and (above configurable threshold or always) a distinct approver from the original payment collector.
- **Cash Drawer / Daily Close:**
  - Every `manual_cash` payment must bind to an open `cash_drawer_session` (`cashier_user_id`, `branch_id`, `opened_at`, `opening_float`).
  - At end of shift/day, the cashier counts physical cash and submits `declared_amount`; the system computes `expected_amount` from settled cash receipts minus cash refunds, records `variance_amount`, locks the session (`closed`), and routes any non-zero variance to a supervisor (`finance.cash_drawer.audit`).
- **Branch Scoping & IDOR Protection:**
  - `Accountant` and `Cashier` remain `BranchScoped`; `Finance Manager` is `SchoolWide` (matching `RoleCatalog.php`). Every query, receipt download, and action enforces branch/student/guardian policies.
- **Immutable Audit Trail:**
  - Every financial mutation writes an append-only row to `financial_audit_logs` (actor ID, role, branch, IP, user agent, entity type/ID, action, before/after JSON, mandatory reason for sensitive actions) alongside `payment_events` (**D8**). Sensitive gateway secrets and raw card/token payloads are never logged.

### Rationale
School finance desks handle physical cash, discounts, and refunds daily. Without granular permissions, maker-checker controls, and daily cash close reconciliation, internal fraud and accidental misposting go undetected.

### Alternatives Considered
- **Keeping only the 4 starter permissions (`finance.view`, `finance.create_payment`, `finance.refund`, `finance.export`):** Rejected because it makes segregation of duties impossible—any user who can collect cash could also grant discounts or issue arbitrary adjustments.
- **Relying solely on `authentication_logs`:** Rejected because `authentication_logs` is scoped to `AuthEventType` and does not capture financial entity before/after snapshots or business reasons.

### Consequences
- Role mappings in `RoleCatalog.php` are updated cleanly so `Cashier`, `Accountant`, `Finance Manager`, and `Principal` receive least-privilege defaults.
- All SoD checks are enforced in backend domain services (not merely hidden in the UI) and verified with automated Pest security/IDOR tests.
