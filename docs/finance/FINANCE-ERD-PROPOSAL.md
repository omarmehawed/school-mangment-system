# Finance Module — Database ERD Proposal

> **STATUS: PLANNED (Phase 17 — Not Yet Migrated)**
>
> This document defines the proposed relational schema for the Phase 17 Finance module. **No migrations, models, or tables exist yet.** All table designs, foreign keys, and invariants implement the architectural decisions recorded in [`FINANCIAL-ARCHITECTURE-DECISIONS.md`](./FINANCIAL-ARCHITECTURE-DECISIONS.md) (Decisions **D1–D17**).

---

## 1. Schema Conventions & Monetary Standards

| Convention | Rule | Reference |
| --- | --- | --- |
| **Database Engine** | MySQL `8.4.13 LTS`, `InnoDB`, `utf8mb4_unicode_ci` | Platform standard |
| **Primary Keys** | `BIGINT UNSIGNED AUTO_INCREMENT` (`id`) | Matches existing schema |
| **Monetary Columns** | **`DECIMAL(12,2)`** — NEVER `FLOAT` or `DOUBLE`. Maximum value `9,999,999,999.99`. | **D15** |
| **Percentage Columns** | `DECIMAL(5,2)` (e.g. `15.00` for 15%, `100.00` for 100%) | **D7** |
| **Currency** | Single currency per installation, sourced from `school_localization_settings.currency_code` and frozen as `CHAR(3)` (`currency_code`) on transactional records for immutability. | **D15** |
| **Immutability** | Confirmed `charges`, `invoices`, `payment_transactions`, `payment_events`, `payment_allocations`, `refunds`, `financial_adjustments`, and `financial_documents` are **append-only** (never hard-deleted or mutated after confirmation). | **D4, D8, D11** |
| **Reused Existing Tables** | `branches`, `academic_years`, `educational_stages`, `grade_levels`, `students`, `student_enrollments`, `guardians`, `users`. Zero duplication of identity or academic structure. | **D2, D5** |
| **Taxes / VAT** | Out of scope for Phase 17. `tax_amount` (`DECIMAL(12,2)`, default `0.00`) and nullable `tax_metadata` (`JSON`) are reserved as non-breaking extension columns on `charges` and `invoice_items`. | **D15** |

---

## 2. Full Unified Entity-Relationship Diagram (PLANNED — Phase 17)

The diagram below shows all **23 planned Finance tables** grouped across Pricing, Accounts & Billing, and Payments & Ledger, together with explicit foreign keys to the **8 reused existing platform tables**.

> Note: In Mermaid `erDiagram`, `decimal` columns carry their exact SQL precision (`DECIMAL(12,2)` or `DECIMAL(5,2)`) in the attribute comment for parser compatibility.

```mermaid
erDiagram
    %% =========================================================================
    %% REUSED EXISTING PLATFORM TABLES (Phases 03, 05, 06, 07)
    %% =========================================================================
    users {
        bigint id PK
        string name
        string username UK
    }
    branches {
        bigint id PK
        string code UK
        string name_en
        string name_ar
    }
    academic_years {
        bigint id PK
        string name
        date start_date
        date end_date
    }
    educational_stages {
        bigint id PK
        string code UK
        string name_en
        string name_ar
    }
    grade_levels {
        bigint id PK
        bigint educational_stage_id FK
        string code UK
        string name_en
        string name_ar
    }
    students {
        bigint id PK
        string student_code UK
        string full_name_en
        string full_name_ar
    }
    student_enrollments {
        bigint id PK
        bigint student_id FK
        bigint academic_year_id FK
        bigint branch_id FK
        bigint grade_level_id FK
    }
    guardians {
        bigint id PK
        string full_name_en
        string full_name_ar
        string phone
    }

    %% =========================================================================
    %% DOMAIN 1: PRICING CATALOG & VERSIONED PRICE LISTS (D1, D2, D3)
    %% =========================================================================
    billable_categories {
        bigint id PK
        string code UK
        string name_en
        string name_ar
        string category_type "tuition|service|activity|admin_fee|other"
        int sort_order
        boolean is_active
        timestamp created_at
        timestamp updated_at
    }
    billable_items {
        bigint id PK
        bigint billable_category_id FK "-> billable_categories.id"
        string code UK
        string name_en
        string name_ar
        text description_en "nullable"
        text description_ar "nullable"
        string billing_frequency "one_time|annual|term|monthly|per_request"
        string source_module "nullable: finance|admissions|student_affairs|results|activities|transportation|inventory"
        boolean is_mandatory
        boolean allow_installments
        boolean allow_discounts
        boolean is_active
        timestamp created_at
        timestamp updated_at
    }
    price_lists {
        bigint id PK
        bigint academic_year_id FK "-> academic_years.id"
        bigint branch_id FK "nullable -> branches.id"
        string code UK
        string name_en
        string name_ar
        int version_number
        string status "draft|published|superseded|archived"
        date effective_from
        date effective_to "nullable"
        string currency_code "CHAR(3) from SchoolLocalizationSetting"
        bigint published_by FK "nullable -> users.id"
        timestamp published_at "nullable"
        bigint created_by FK "-> users.id"
        timestamp created_at
        timestamp updated_at
    }
    price_list_items {
        bigint id PK
        bigint price_list_id FK "-> price_lists.id"
        bigint billable_item_id FK "-> billable_items.id"
        bigint educational_stage_id FK "nullable -> educational_stages.id"
        bigint grade_level_id FK "nullable -> grade_levels.id"
        string study_system_code "nullable"
        string student_category_code "nullable: regular|new|transfer|staff_child"
        decimal amount "DECIMAL(12,2) >= 0.00"
        decimal min_amount "nullable DECIMAL(12,2)"
        decimal max_amount "nullable DECIMAL(12,2)"
        boolean is_active
        timestamp created_at
        timestamp updated_at
    }

    %% =========================================================================
    %% DOMAIN 2: ACCOUNTS, BILLING, INSTALLMENTS & DISCOUNTS (D4, D5, D6, D7)
    %% =========================================================================
    student_financial_accounts {
        bigint id PK
        bigint student_id FK "UK -> students.id"
        bigint primary_payer_guardian_id FK "nullable -> guardians.id"
        bigint branch_id FK "-> branches.id"
        string account_number UK
        string currency_code "CHAR(3)"
        decimal total_charged "DECIMAL(12,2) cached"
        decimal total_discounted "DECIMAL(12,2) cached"
        decimal total_paid "DECIMAL(12,2) cached"
        decimal total_refunded "DECIMAL(12,2) cached"
        decimal unallocated_credit "DECIMAL(12,2) cached"
        decimal current_balance "DECIMAL(12,2) cached"
        string status "active|frozen|closed"
        boolean portal_access_blocked "default false"
        timestamp created_at
        timestamp updated_at
    }
    charges {
        bigint id PK
        bigint student_financial_account_id FK "nullable -> student_financial_accounts.id"
        bigint student_id FK "nullable -> students.id (null for pre-enrollment admissions)"
        bigint student_enrollment_id FK "nullable -> student_enrollments.id"
        bigint academic_year_id FK "-> academic_years.id"
        bigint branch_id FK "-> branches.id"
        bigint billable_item_id FK "-> billable_items.id"
        bigint price_list_item_id FK "nullable -> price_list_items.id"
        string charge_number UK
        string source_type "D13 idempotency pair"
        string source_id "D13 idempotency pair"
        string description_en_snapshot "D4 frozen"
        string description_ar_snapshot "D4 frozen"
        string currency_code "CHAR(3) frozen"
        int quantity "default 1"
        decimal unit_amount "DECIMAL(12,2) D4 frozen"
        decimal gross_amount "DECIMAL(12,2) D4 frozen"
        decimal discount_amount "DECIMAL(12,2) default 0.00"
        decimal tax_amount "DECIMAL(12,2) default 0.00 ext"
        decimal net_amount "DECIMAL(12,2) >= 0.00"
        decimal paid_amount "DECIMAL(12,2) default 0.00"
        decimal remaining_amount "DECIMAL(12,2)"
        date due_date
        string status "draft|open|partially_paid|paid|cancelled|refunded|waived"
        json price_snapshot_json "D4 full catalog snapshot"
        json tax_metadata "nullable ext"
        bigint created_by FK "nullable -> users.id"
        timestamp confirmed_at "nullable"
        timestamp created_at
        timestamp updated_at
    }
    invoices {
        bigint id PK
        bigint student_financial_account_id FK "nullable -> student_financial_accounts.id"
        bigint payer_guardian_id FK "nullable -> guardians.id"
        bigint academic_year_id FK "-> academic_years.id"
        bigint branch_id FK "-> branches.id"
        string invoice_number UK
        string billing_scope "student|family"
        string currency_code "CHAR(3)"
        decimal subtotal_amount "DECIMAL(12,2)"
        decimal discount_total "DECIMAL(12,2)"
        decimal tax_total "DECIMAL(12,2) default 0.00"
        decimal total_amount "DECIMAL(12,2)"
        decimal paid_amount "DECIMAL(12,2) default 0.00"
        decimal balance_due "DECIMAL(12,2)"
        date issued_date
        date due_date
        string status "draft|issued|partially_paid|paid|overdue|voided"
        text notes "nullable"
        bigint issued_by FK "nullable -> users.id"
        timestamp issued_at "nullable"
        timestamp created_at
        timestamp updated_at
    }
    invoice_items {
        bigint id PK
        bigint invoice_id FK "-> invoices.id"
        bigint charge_id FK "-> charges.id"
        bigint student_id FK "-> students.id"
        string description_en_snapshot "D4 frozen"
        string description_ar_snapshot "D4 frozen"
        int quantity
        decimal unit_amount "DECIMAL(12,2)"
        decimal discount_amount "DECIMAL(12,2)"
        decimal tax_amount "DECIMAL(12,2) default 0.00"
        decimal line_total "DECIMAL(12,2)"
        json tax_metadata "nullable"
        timestamp created_at
    }
    installment_plans {
        bigint id PK
        bigint student_financial_account_id FK "-> student_financial_accounts.id"
        bigint invoice_id FK "nullable -> invoices.id"
        bigint academic_year_id FK "-> academic_years.id"
        string plan_number UK
        string name_en
        string name_ar
        string schedule_type "equal|custom_unequal"
        string allocation_policy "oldest_first|specific_installment|unallocated_credit"
        int installment_count
        int grace_period_days "default 0"
        boolean late_fee_enabled "D6 default false"
        decimal late_fee_amount "nullable DECIMAL(12,2)"
        decimal total_planned_amount "DECIMAL(12,2)"
        string status "active|completed|defaulted|cancelled"
        bigint created_by FK "-> users.id"
        timestamp created_at
        timestamp updated_at
    }
    installments {
        bigint id PK
        bigint installment_plan_id FK "-> installment_plans.id"
        bigint charge_id FK "nullable -> charges.id"
        int sequence_number
        date due_date
        date grace_until_date
        decimal amount_due "DECIMAL(12,2)"
        decimal paid_amount "DECIMAL(12,2) default 0.00"
        decimal remaining_amount "DECIMAL(12,2)"
        string status "upcoming|due|partially_paid|paid|overdue|waived"
        timestamp paid_at "nullable"
        timestamp created_at
        timestamp updated_at
    }
    discounts {
        bigint id PK
        string code UK
        string name_en
        string name_ar
        string discount_type "fixed|percentage"
        string category "scholarship|sibling|staff_child|early_bird|financial_aid|waiver"
        decimal value "DECIMAL(12,2) or percentage"
        boolean is_stackable "default false"
        int stack_priority "default 100"
        boolean requires_approval "default true"
        int min_siblings_required "nullable"
        date valid_from "nullable"
        date valid_to "nullable"
        boolean is_active
        timestamp created_at
        timestamp updated_at
    }
    charge_discounts {
        bigint id PK
        bigint charge_id FK "-> charges.id"
        bigint discount_id FK "-> discounts.id"
        string discount_name_en_snapshot "D4 frozen"
        string discount_name_ar_snapshot "D4 frozen"
        string discount_type_snapshot "fixed|percentage"
        decimal value_snapshot "DECIMAL(12,2)"
        decimal calculated_amount "DECIMAL(12,2) non-negative guard"
        string approval_status "pending|approved|rejected|revoked"
        text reason "nullable"
        bigint requested_by FK "-> users.id"
        bigint approved_by FK "nullable -> users.id (D17 != cash recorder)"
        timestamp approved_at "nullable"
        timestamp created_at
    }

    %% =========================================================================
    %% DOMAIN 3: PAYMENTS, LEDGER, RECONCILIATION, REFUNDS & DOCS (D8-D12, D17)
    %% =========================================================================
    payment_methods {
        bigint id PK
        string code UK "cash|bank_transfer|fake_sandbox|future_gateway"
        string name_en
        string name_ar
        string channel_type "manual_cash|manual_bank|online_gateway"
        string gateway_driver "manual_cash|bank_transfer|fake_sandbox"
        boolean requires_verification "true for bank_transfer"
        boolean requires_cash_drawer "true for cash"
        boolean is_active
        json config_json "non-secret display settings"
        timestamp created_at
        timestamp updated_at
    }
    cash_drawer_sessions {
        bigint id PK
        bigint branch_id FK "-> branches.id"
        bigint cashier_user_id FK "-> users.id"
        bigint verified_by_user_id FK "nullable -> users.id (D17 != cashier)"
        string session_number UK
        string currency_code "CHAR(3)"
        decimal opening_float "DECIMAL(12,2) default 0.00"
        decimal expected_cash_total "DECIMAL(12,2) default 0.00"
        decimal counted_cash_total "nullable DECIMAL(12,2)"
        decimal variance_amount "nullable DECIMAL(12,2)"
        string status "open|closed_pending_review|verified|discrepancy_flagged"
        text close_notes "nullable"
        timestamp opened_at
        timestamp closed_at "nullable"
        timestamp verified_at "nullable"
    }
    payment_transactions {
        bigint id PK
        bigint student_financial_account_id FK "nullable -> student_financial_accounts.id"
        bigint payer_guardian_id FK "nullable -> guardians.id"
        bigint branch_id FK "-> branches.id"
        bigint payment_method_id FK "-> payment_methods.id"
        bigint cash_drawer_session_id FK "nullable -> cash_drawer_sessions.id"
        string transaction_reference UK
        string idempotency_key UK
        string gateway_code "manual_cash|bank_transfer|fake_sandbox"
        string gateway_reference "nullable indexed"
        string currency_code "CHAR(3)"
        decimal amount "DECIMAL(12,2) > 0.00"
        decimal allocated_amount "DECIMAL(12,2) default 0.00"
        decimal refunded_amount "DECIMAL(12,2) default 0.00"
        string status "pending|processing|succeeded|failed|cancelled|expired|refunded|partially_refunded|under_review"
        string verification_source "webhook|query_status|manual_approval|none"
        string external_bank_reference "nullable"
        text under_review_reason "nullable"
        bigint recorded_by FK "nullable -> users.id"
        bigint verified_by FK "nullable -> users.id (D17)"
        timestamp paid_at "nullable"
        timestamp expires_at "nullable"
        timestamp created_at
        timestamp updated_at
    }
    payment_attempts {
        bigint id PK
        bigint payment_transaction_id FK "-> payment_transactions.id"
        int attempt_number
        string gateway_code
        string gateway_session_id "nullable"
        string checkout_url "nullable"
        string status "initiated|redirected|completed|failed|expired"
        json request_payload_redacted "nullable"
        json response_payload_redacted "nullable"
        string failure_code "nullable"
        string failure_message "nullable"
        timestamp initiated_at
        timestamp completed_at "nullable"
    }
    payment_events {
        bigint id PK
        bigint payment_transaction_id FK "-> payment_transactions.id"
        string event_type "created|attempt_started|webhook_received|status_queried|status_changed|allocated|under_review_flagged|refund_linked"
        string from_status "nullable"
        string to_status "nullable"
        string source "system|webhook|reconciliation_job|user|gateway_adapter"
        string external_event_id "nullable UK per gateway"
        bigint actor_user_id FK "nullable -> users.id"
        text reason "nullable"
        json payload_snapshot "append-only"
        timestamp occurred_at
    }
    payment_allocations {
        bigint id PK
        bigint payment_transaction_id FK "-> payment_transactions.id"
        bigint charge_id FK "-> charges.id"
        bigint invoice_id FK "nullable -> invoices.id"
        bigint installment_id FK "nullable -> installments.id"
        bigint student_id FK "-> students.id"
        string entry_type "allocation|reversal"
        bigint reverses_allocation_id FK "nullable -> payment_allocations.id"
        decimal amount "DECIMAL(12,2) signed or paired with entry_type"
        bigint created_by FK "nullable -> users.id"
        timestamp created_at
    }
    reconciliation_runs {
        bigint id PK
        string run_number UK
        string gateway_code
        string trigger_type "scheduled|manual"
        timestamp window_from
        timestamp window_to
        int checked_count "default 0"
        int resolved_count "default 0"
        int discrepancy_count "default 0"
        string status "running|completed|failed"
        bigint initiated_by FK "nullable -> users.id"
        timestamp started_at
        timestamp finished_at "nullable"
    }
    reconciliation_items {
        bigint id PK
        bigint reconciliation_run_id FK "-> reconciliation_runs.id"
        bigint payment_transaction_id FK "-> payment_transactions.id"
        string local_status
        string gateway_status "nullable"
        decimal local_amount "DECIMAL(12,2)"
        decimal gateway_amount "nullable DECIMAL(12,2)"
        string gateway_currency "nullable CHAR(3)"
        string resolution_action "no_change|marked_succeeded|marked_failed|marked_expired|flagged_under_review"
        text discrepancy_notes "nullable"
        json raw_query_response "nullable"
        timestamp checked_at
    }
    refunds {
        bigint id PK
        bigint payment_transaction_id FK "-> payment_transactions.id"
        bigint student_financial_account_id FK "-> student_financial_accounts.id"
        bigint branch_id FK "-> branches.id"
        string refund_number UK
        string idempotency_key UK
        string refund_type "full|partial"
        string refund_method "original_gateway|cash|bank_transfer|account_credit"
        string currency_code "CHAR(3)"
        decimal amount "DECIMAL(12,2) > 0.00"
        string status "requested|approved|processing|completed|failed|rejected"
        string gateway_refund_reference "nullable"
        text reason
        bigint requested_by FK "-> users.id"
        bigint approved_by FK "nullable -> users.id (D17 != requested_by)"
        bigint processed_by FK "nullable -> users.id"
        timestamp approved_at "nullable"
        timestamp completed_at "nullable"
        timestamp created_at
    }
    financial_adjustments {
        bigint id PK
        bigint student_financial_account_id FK "-> student_financial_accounts.id"
        bigint charge_id FK "nullable -> charges.id"
        bigint branch_id FK "-> branches.id"
        string adjustment_number UK
        string adjustment_type "credit_note|debit_note|write_off|late_fee|correction"
        string currency_code "CHAR(3)"
        decimal amount "DECIMAL(12,2) > 0.00"
        string direction "credit|debit"
        string approval_status "pending|approved|rejected"
        text reason
        bigint requested_by FK "-> users.id"
        bigint approved_by FK "nullable -> users.id (D17 != requested_by)"
        timestamp approved_at "nullable"
        timestamp created_at
    }
    financial_documents {
        bigint id PK
        bigint branch_id FK "-> branches.id"
        bigint student_financial_account_id FK "nullable -> student_financial_accounts.id"
        bigint payer_guardian_id FK "nullable -> guardians.id"
        string document_number UK "sequential per school"
        string document_type "receipt|invoice_pdf|refund_voucher|statement|credit_note"
        string reference_type "payment_transaction|invoice|refund|financial_adjustment|statement"
        bigint reference_id
        string locale "ar|en"
        string storage_disk "local_private"
        string storage_path
        string sha256_hash
        bigint generated_by FK "nullable -> users.id"
        timestamp generated_at
        timestamp created_at
    }

    %% =========================================================================
    %% RELATIONSHIPS — DOMAIN 1: PRICING
    %% =========================================================================
    billable_categories ||--o{ billable_items : "categorizes"
    academic_years ||--o{ price_lists : "scopes"
    branches ||--o{ price_lists : "optionally_scopes"
    users ||--o{ price_lists : "creates_or_publishes"
    price_lists ||--o{ price_list_items : "contains"
    billable_items ||--o{ price_list_items : "priced_by"
    educational_stages ||--o{ price_list_items : "targets_stage"
    grade_levels ||--o{ price_list_items : "targets_grade"

    %% =========================================================================
    %% RELATIONSHIPS — DOMAIN 2: ACCOUNTS & BILLING
    %% =========================================================================
    students ||--|| student_financial_accounts : "owns_account"
    guardians ||--o{ student_financial_accounts : "primary_payer"
    branches ||--o{ student_financial_accounts : "belongs_to"
    student_financial_accounts ||--o{ charges : "holds"
    students ||--o{ charges : "billed_for"
    student_enrollments ||--o{ charges : "enrollment_context"
    academic_years ||--o{ charges : "for_year"
    branches ||--o{ charges : "at_branch"
    billable_items ||--o{ charges : "billed_item"
    price_list_items ||--o{ charges : "snapshot_source"
    users ||--o{ charges : "creates"

    student_financial_accounts ||--o{ invoices : "invoiced_to"
    guardians ||--o{ invoices : "addressed_to"
    academic_years ||--o{ invoices : "for_year"
    branches ||--o{ invoices : "issued_by_branch"
    users ||--o{ invoices : "issues"
    invoices ||--o{ invoice_items : "lines"
    charges ||--o{ invoice_items : "included_in"
    students ||--o{ invoice_items : "line_student"

    student_financial_accounts ||--o{ installment_plans : "scheduled_under"
    invoices ||--o{ installment_plans : "splits"
    academic_years ||--o{ installment_plans : "for_year"
    users ||--o{ installment_plans : "creates"
    installment_plans ||--o{ installments : "schedules"
    charges ||--o{ installments : "optionally_linked"

    charges ||--o{ charge_discounts : "discounted_by"
    discounts ||--o{ charge_discounts : "applied_as"
    users ||--o{ charge_discounts : "requests_or_approves"

    %% =========================================================================
    %% RELATIONSHIPS — DOMAIN 3: PAYMENTS, LEDGER & DOCUMENTS
    %% =========================================================================
    branches ||--o{ cash_drawer_sessions : "operates"
    users ||--o{ cash_drawer_sessions : "cashier_or_verifier"

    student_financial_accounts ||--o{ payment_transactions : "credits"
    guardians ||--o{ payment_transactions : "paid_by"
    branches ||--o{ payment_transactions : "collected_at"
    payment_methods ||--o{ payment_transactions : "via_method"
    cash_drawer_sessions ||--o{ payment_transactions : "collected_in_drawer"
    users ||--o{ payment_transactions : "records_or_verifies"

    payment_transactions ||--o{ payment_attempts : "attempts"
    payment_transactions ||--o{ payment_events : "audit_trail"
    users ||--o{ payment_events : "actor"

    payment_transactions ||--o{ payment_allocations : "allocated_from"
    charges ||--o{ payment_allocations : "settled_by"
    invoices ||--o{ payment_allocations : "settled_by"
    installments ||--o{ payment_allocations : "settled_by"
    students ||--o{ payment_allocations : "for_student"
    payment_allocations ||--o{ payment_allocations : "reverses"

    reconciliation_runs ||--o{ reconciliation_items : "checks"
    payment_transactions ||--o{ reconciliation_items : "reconciled_in"
    users ||--o{ reconciliation_runs : "initiates"

    payment_transactions ||--o{ refunds : "refunded_by"
    student_financial_accounts ||--o{ refunds : "debited_or_credited"
    branches ||--o{ refunds : "processed_at"
    users ||--o{ refunds : "requests_approves_processes"

    student_financial_accounts ||--o{ financial_adjustments : "adjusted_by"
    charges ||--o{ financial_adjustments : "adjusts"
    branches ||--o{ financial_adjustments : "at_branch"
    users ||--o{ financial_adjustments : "requests_or_approves"

    branches ||--o{ financial_documents : "issues"
    student_financial_accounts ||--o{ financial_documents : "issued_for"
    guardians ||--o{ financial_documents : "addressed_to"
    users ||--o{ financial_documents : "generates"
```

---

## 3. Domain Notes, Constraints & Key Indexes

### 3.1 Pricing Domain (`billable_categories`, `billable_items`, `price_lists`, `price_list_items`)
- **Zero Hardcoded Prices (D1):** Every fee (tuition, bus, uniform, trip, admission fee, certificate fee, grade appeal fee) resolves from a published `price_list_items` row.
- **Versioned & Conflict-Checked (D3):** Publishing a `price_lists` row runs a conflict check across `(academic_year_id, branch_id, effective_from, effective_to)` for overlapping active `price_list_items` with identical `(billable_item_id, educational_stage_id, grade_level_id, study_system_code, student_category_code)`. Once `published`, a price list is immutable; updates create a new `version_number` and mark the prior version `superseded`.
- **Zero-Amount Free Items (D13):** `price_list_items.amount` allows `0.00` so schools can mark an item free via Admin UI without code changes.

### 3.2 Accounts & Billing Domain (`student_financial_accounts`, `charges`, `invoices`, `invoice_items`, `installment_plans`, `installments`, `discounts`, `charge_discounts`)
- **One Account Per Student (D5):** `student_financial_accounts.student_id` is `UNIQUE`. Family/sibling payments are supported at the `invoices` (`billing_scope = 'family'`, `payer_guardian_id`) and `payment_transactions` + `payment_allocations` levels, allowing one guardian payment to settle charges across multiple siblings linked via `student_guardians` (`can_view_financial = true`).
- **D13 Idempotency Constraint:** `charges` enforces a unique index on `(source_type, source_id)` so external modules (Trips, Uniforms, Admissions, Requests, Grade Appeals) can safely retry charge creation without duplicating receivables.
- **Immutable Price Snapshot (D4):** `charges` freezes `description_en_snapshot`, `description_ar_snapshot`, `currency_code`, `unit_amount`, `gross_amount`, and `price_snapshot_json` at creation. Later edits to `price_list_items` never alter existing charges.
- **Discount Guardrails (D7):** `charge_discounts` enforces a non-negative net charge invariant (`charges.net_amount >= 0.00`), respects `discounts.is_stackable` and `stack_priority`, and records `approved_by` (segregation of duties per **D17**).
- **Late Fees Off By Default (D6):** `installment_plans.late_fee_enabled` defaults to `false`. When enabled by school policy, late fees are posted as separate `financial_adjustments` (`adjustment_type = 'late_fee'`) rather than mutating the original charge.

### 3.3 Payments, Ledger, Reconciliation, Refunds & Documents (`payment_methods`, `payment_transactions`, `payment_attempts`, `payment_events`, `payment_allocations`, `reconciliation_runs`, `reconciliation_items`, `refunds`, `financial_adjustments`, `cash_drawer_sessions`, `financial_documents`)
- **Internal Ledger as Single Source of Truth (D8):** `payment_transactions.status` holds exactly one of the 9 canonical states:
  `pending` | `processing` | `succeeded` | `failed` | `cancelled` | `expired` | `refunded` | `partially_refunded` | `under_review`.
- **Append-Only Event Log (D8, D9):** `payment_events` has no `updated_at` column and is never updated or deleted. `(gateway_code, external_event_id)` (when `external_event_id IS NOT NULL`) provides webhook deduplication.
- **Append-Only Allocations & Reversals (D11):** Settling a charge inserts an `entry_type = 'allocation'` row in `payment_allocations`. Refunding or reversing never deletes that row; it inserts an `entry_type = 'reversal'` row pointing to `reverses_allocation_id`.
- **Cash Drawer Segregation of Duties (D17):** `cash_drawer_sessions.verified_by_user_id` must differ from `cashier_user_id`. Similarly, `refunds.approved_by != refunds.requested_by` and `financial_adjustments.approved_by != financial_adjustments.requested_by`.
- **Sequential Branded Documents (D12):** `financial_documents.document_number` is generated atomically via a school-scoped sequence (e.g., `RCP-2026-000001`, `INV-2026-000001`, `RFN-2026-000001`) and rendered through `App\Support\Pdf\ChromiumPdfService` into private storage with a `sha256_hash` for tamper verification.

---

## 4. Explicit Foreign Key Map to Existing Platform Tables

| Reused Existing Table | Phase | Referenced By (Phase 17 Planned Tables) |
| --- | --- | --- |
| `branches` | 05 | `price_lists`, `student_financial_accounts`, `charges`, `invoices`, `cash_drawer_sessions`, `payment_transactions`, `refunds`, `financial_adjustments`, `financial_documents` |
| `academic_years` | 05 | `price_lists`, `charges`, `invoices`, `installment_plans` |
| `educational_stages` | 06 | `price_list_items` |
| `grade_levels` | 06 | `price_list_items` |
| `students` | 07 | `student_financial_accounts`, `charges`, `invoice_items`, `payment_allocations` |
| `student_enrollments` | 07 | `charges` |
| `guardians` | 07 | `student_financial_accounts`, `invoices`, `payment_transactions`, `financial_documents` |
| `users` | 03 | `price_lists`, `charges`, `invoices`, `installment_plans`, `charge_discounts`, `cash_drawer_sessions`, `payment_transactions`, `payment_events`, `payment_allocations`, `reconciliation_runs`, `refunds`, `financial_adjustments`, `financial_documents` |
