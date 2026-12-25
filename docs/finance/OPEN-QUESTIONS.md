# Finance & Installments — School-Owner Open Questions Checklist

**Date:** 2026-12-25  
**Status:** Pending School-Owner Policy Decisions (Pre-Phase 17 Implementation)  
**Purpose:** Capture school-specific business policy decisions before configuring Phase 17 defaults and seeders. Because **D1** requires all pricing and policy rules to be database-backed, most choices below become configurable Admin UI settings rather than hardcoded branches—however, confirming the school's preferred defaults ensures accurate workflows, templates, and acceptance tests.

---

## Decision Summary Index

| ID | Topic | Architecture Default (D1–D17) | Owner Decision Status |
|---|---|---|---|
| **OQ-01** | Fees per Student vs. per Family | Per-student `student_financial_accounts` + guardian-level consolidated invoicing & sibling allocation (D5) | `[ ] Open` |
| **OQ-02** | Installment Schedules & Partial Payments | Configurable equal/unequal plans + partial payments + `oldest_first` default allocation (D6) | `[ ] Open` |
| **OQ-03** | Late Fees | **OFF by default**; optional DB-configured policy hook only (D6) | `[ ] Open` |
| **OQ-04** | Sibling Discount Eligibility & Stacking | DB-backed rules, anti-stacking enforced, non-negative guard, approval workflow (D7) | `[ ] Open` |
| **OQ-05** | Refund & Withdrawal Policy | Append-only `refunds` / credit notes, never mutate confirmed ledger entries (D11) | `[ ] Open` |
| **OQ-06** | VAT & Taxes | **Out of scope** in Phase 17 with schema extension point (D15) | `[ ] Open` |
| **OQ-07** | Accepted Payment Methods | Manual Cash, Bank Transfer, and Fake Sandbox in Phase 17; Live Gateways in Phase 20 (D10) | `[ ] Open` |
| **OQ-08** | Cash Drawer & Daily Close Segregation | Cashier ≠ daily-close verifier; discount approver ≠ cash recorder (D17) | `[ ] Open` |
| **OQ-09** | Currency & Rounding Rules | Single currency from `SchoolLocalizationSetting`, `DECIMAL(12,2)` (D15) | `[ ] Open` |

---

## OQ-01: Fees per Student vs. per Family

**Context (D5):** The architecture maintains a dedicated `student_financial_accounts` ledger per student (for accurate academic-year history, transfers, and certificates) while allowing a financially responsible guardian (`student_guardians.can_view_financial = true`) to receive consolidated multi-student invoices and make a single payment allocated across siblings.

**Questions for School Owner:**
- [ ] Should annual tuition statements be issued **per student**, **consolidated per family/guardian**, or **both** (per-student detail + family summary)?
- [ ] If a guardian overpays for Child A, may the resulting unallocated credit be automatically transferred to Child B's open charges, or must Finance staff explicitly approve inter-sibling credit transfers?
- [ ] When two guardians are linked to one student (e.g., mother and father), is there always **one** primary financially responsible payer, or can both guardians pay and view financial statements?

**Selected Policy / Notes:**
> _To be filled by school owner._

---

## OQ-02: Installment Schedules & Partial Payment Rules

**Context (D6):** Phase 17 supports both equal and unequal installment plans (e.g., 40% / 30% / 30% or monthly), configurable grace periods, and partial payments with selectable allocation policies (`oldest_first`, `specific_target`, or `unallocated_credit`).

**Questions for School Owner:**
- [ ] What standard installment templates does the school offer (e.g., 1 full payment, 2 term payments, 3–4 quarterly payments, or 9–10 monthly payments)?
- [ ] Can Finance managers create custom per-student installment schedules for exceptional family circumstances?
- [ ] Are **partial payments** on an individual installment allowed (e.g., paying 2,000 of a 5,000 installment), and is there a minimum partial payment amount?
- [ ] When a guardian pays without specifying an invoice/installment, should the default allocation policy be:
  - [ ] **Oldest due item first** (`oldest_first` — recommended default)
  - [ ] **Specific target required** (`specific_target`)
  - [ ] **Hold as unallocated credit** until Finance staff assigns it (`unallocated_credit`)
- [ ] Should non-tuition fees (e.g., books, uniforms, bus) be eligible for installments, or must they be paid in full upfront?

**Selected Policy / Notes:**
> _To be filled by school owner._

---

## OQ-03: Late Fees (Off by Default vs. Active Policy)

**Context (D6):** Late fees are **disabled by default**. The schema includes an optional policy hook so schools that charge late fees can enable them via Admin UI without code changes.

**Questions for School Owner:**
- [ ] Does the school charge late-payment fees at all?
  - [ ] **No** — keep late fees permanently OFF (default).
  - [ ] **Yes** — define the exact policy below.
- [ ] If enabled:
  - What is the **grace period** after the due date (e.g., 7, 14, or 30 days)?
  - Is the late fee a **flat amount** or a **percentage** of the overdue installment, and is it one-time or recurring monthly?
  - Is there a maximum late-fee cap per academic year?
  - Which role has authority to waive a late fee (e.g., Finance Manager vs. Principal)?
- [ ] Should overdue balances trigger **informational alerts only**, or should the school later consider administrative holds (e.g., blocking non-mandatory trip bookings)? *(Note: Core academic attendance and learning access remain unaffected unless explicitly mandated by school policy.)*

**Selected Policy / Notes:**
> _To be filled by school owner._

---

## OQ-04: Sibling Discount Eligibility & Discount Stacking

**Context (D7):** Discounts, scholarships, and waivers are database-configured (`discounts`) with fixed or percentage values, effective date windows, approval workflows, anti-stacking rules, and a strict non-negative net-amount guard.

**Questions for School Owner:**
- [ ] What are the exact **sibling discount tiers** (e.g., 2nd child = 5–10%, 3rd child = 10–15%, 4th+ child = 15–20%)?
- [ ] Which child receives the sibling discount—the **youngest** (lowest grade/fee), the **oldest**, or **newest enrolled**?
- [ ] Do sibling discounts apply to **tuition only**, or also to transportation, activities, or registration fees?
- [ ] What is the **stacking rule** when a student qualifies for multiple discounts (e.g., sibling discount + merit scholarship + staff child discount)?
  - [ ] **No stacking — highest single discount wins** (recommended default)
  - [ ] **No stacking — fixed priority order** (e.g., Scholarship overrides Sibling)
  - [ ] **Controlled stacking allowed** up to a maximum combined percentage cap (specify cap: `___%`)
- [ ] Which discount types are auto-applied vs. requiring formal approval (e.g., Principal / School Owner sign-off for financial-aid waivers)?

**Selected Policy / Notes:**
> _To be filled by school owner._

---

## OQ-05: Refund & Withdrawal Policy

**Context (D11):** Confirmed financial records are never edited or deleted. Refunds and adjustments are recorded as append-only entries that reverse allocations and issue a branded refund receipt or credit note.

**Questions for School Owner:**
- [ ] Which fees are strictly **non-refundable** (e.g., admission application fee, seat-reservation deposit, used uniforms/books)?
- [ ] For mid-year student withdrawals, how is the refundable tuition portion calculated?
  - [ ] **Fixed schedule by withdrawal date** (e.g., 100% before start, 75% within 2 weeks, 50% within 1 month, 0% after)
  - [ ] **Pro-rata by remaining full months or remaining terms**
  - [ ] **Case-by-case manual adjustment approved by Principal**
- [ ] How are approved refunds disbursed: **bank transfer**, **cash payout**, **original online gateway refund** (Phase 20), or **credit note** toward a sibling/next year?
- [ ] What approval thresholds apply (e.g., Finance Manager up to amount X; Principal / School Owner above amount X)?

**Selected Policy / Notes:**
> _To be filled by school owner._

---

## OQ-06: VAT & Taxes (Currently Out of Scope with Extension Point)

**Context (D15):** VAT and tax calculation are **out of scope** for Phase 17 initial delivery, with a clean schema extension point on `billable_items` and `invoice_items` if tax law requires it later.

**Questions for School Owner:**
- [ ] Confirm whether educational tuition is **VAT-exempt** in the school's jurisdiction.
- [ ] Are ancillary items (uniforms, books, canteen, trips, transportation) also exempt, or will any of them require VAT/tax invoicing in the near future?
- [ ] If tax support is needed in a future increment, are school prices quoted **tax-inclusive** or **tax-exclusive**, and is e-invoicing (e.g., ZATCA / ETA) required?

**Selected Policy / Notes:**
> _To be filled by school owner._

---

## OQ-07: Accepted Payment Methods

**Context (D10):** Phase 17 ships **Manual Cash**, **Bank Transfer** (with verification workflow), and the in-app **Fake Sandbox Gateway**. Live online payment gateways are implemented in **Phase 20** via `PaymentGatewayInterface` adapters.

**Questions for School Owner:**
- [ ] Which offline methods should be enabled at launch?
  - [ ] Cash at school cashier desk
  - [ ] Bank transfer / wire deposit (requiring receipt slip upload & Finance verification)
  - [ ] On-site POS card terminal (recorded manually with terminal authorization code)
  - [ ] Cheques / post-dated cheques *(note: if required, clarify whether cheque-clearing status tracking is needed)*
- [ ] Which **Phase 20 live online payment gateways** are highest priority for this school (e.g., Paymob, Fawry, Stripe, Geidea, Tap, Moyasar)?
- [ ] For online payments, does the **school absorb** gateway processing fees, or is a disclosed convenience fee passed to the payer (subject to local regulations)?

**Selected Policy / Notes:**
> _To be filled by school owner._

---

## OQ-08: Cash Drawer & Daily Close Segregation of Duties

**Context (D17):** Phase 17 enforces granular RBAC permissions, `cash_drawer_sessions`, and segregation of duties (e.g., discount approver ≠ cash recorder; daily close verifier ≠ cashier).

**Questions for School Owner:**
- [ ] Does each branch have **one shared cash drawer per day** or **one drawer per cashier user**?
- [ ] Is a fixed daily **opening float** maintained, or does each drawer start at `0.00`?
- [ ] Should daily close require a **blind cash count** (cashier enters physical count before seeing system expected total) with mandatory variance explanation?
- [ ] Who is the designated **daily close verifier** per branch (e.g., Senior Accountant, Finance Manager, or Branch Manager)?
- [ ] In small branches with limited staff, should the School Administrator role have an audited override for segregation-of-duties checks, or must two distinct users always be required?

**Selected Policy / Notes:**
> _To be filled by school owner._

---

## OQ-09: Currency & Rounding Rules

**Context (D15):** Single currency per school installation, read from `SchoolLocalizationSetting`, with all monetary values stored as `DECIMAL(12,2)`.

**Questions for School Owner:**
- [ ] Confirm the installation's primary currency code (e.g., `EGP`, `SAR`, `AED`, `USD`, `JOD`, `KWD` — note: 3-decimal currencies like `KWD`/`BHD` would require `DECIMAL(12,3)` if ever targeted).
- [ ] Confirm rounding rules for percentage discounts and unequal/equal installment splits:
  - [ ] Standard half-up to 2 decimal places (`0.01`), with any rounding remainder added to the **first** or **last** installment?
  - [ ] Cash rounding to the nearest whole unit (`1.00`) or `0.50`?
- [ ] Confirm preferred currency symbol placement in English (`LTR`) and Arabic (`RTL`) on printed PDF invoices and receipts.

**Selected Policy / Notes:**
> _To be filled by school owner._

---

## Sign-Off

| Role | Name | Decision Date | Signature / Approval |
|---|---|---|---|
| School Owner / Director | | | |
| Finance Manager | | | |
| Technical Lead | | | |
