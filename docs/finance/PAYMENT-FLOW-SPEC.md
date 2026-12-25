# Finance Module — Payment Flow Specification

> **STATUS: PLANNED (Phase 17 — Not Yet Implemented)**
>
> This specification defines the exact runtime flows, state transitions, and correctness invariants for online payments, webhook handling, reconciliation, manual collections, and refunds. It implements Decisions **D8, D9, D10, D11, D12, and D17** in [`FINANCIAL-ARCHITECTURE-DECISIONS.md`](./FINANCIAL-ARCHITECTURE-DECISIONS.md).

---

## 1. Canonical Payment Transaction States (D8)

Every `payment_transactions` row is owned by our internal ledger and transitions strictly through the following 9 states:

| Status | Terminal? | Meaning |
| --- | --- | --- |
| `pending` | No | Transaction created locally; awaiting gateway checkout initiation or manual verification. |
| `processing` | No | Gateway attempt initiated or bank transfer awaiting finance verification. |
| `succeeded` | Partially (refundable) | Verified by signed webhook, server-side `queryStatus`, or authorized manual approval; funds allocated. |
| `failed` | Yes | Confirmed declined/failed by gateway or rejected by verifier. |
| `cancelled` | Yes | Cancelled by payer or staff before capture/settlement. |
| `expired` | Yes | Gateway session/checkout window elapsed with no confirmed payment. |
| `partially_refunded` | Partially | One or more append-only partial `refunds` completed (`0 < refunded_amount < amount`). |
| `refunded` | Yes | Append-only `refunds` total equals `amount` (`refunded_amount == amount`). |
| `under_review` | No (manual resolution) | Discrepancy detected (e.g., amount/currency mismatch, late webhook after expiry, conflicting gateway status). Quarantined for Finance Manager review. |

### Global Invariants (Apply to All 6 Flows)
1. **Single Source of Truth (D8):** UI, portals, and consuming modules read payment state **only** from `payment_transactions`.
2. **No Trust in Browser Redirects (D9):** Query parameters on return/callback URLs (`?status=success`) are **never** treated as proof of payment.
3. **Row-Level Locking:** Every state transition executes inside a DB transaction acquiring `SELECT ... FOR UPDATE` on `payment_transactions` (and affected `charges` / `installments`).
4. **Append-Only Audit Trail (D8, D11):** Every incoming webhook, status query, state transition, allocation, reversal, and manual decision appends an immutable row to `payment_events` with `actor_user_id` (or `source`), `occurred_at`, and `reason`.
5. **Exact Amount & Currency Match (D9, D15):** Before marking `succeeded`, the verified gateway amount (`DECIMAL(12,2)`) and `currency_code` must exactly equal `payment_transactions.amount` and `payment_transactions.currency_code`. Any mismatch transitions the transaction to `under_review` and **never** allocates funds automatically.

---

## 2. Flow 1 — Online Payment with Verified Signed Webhook

Normal happy-path online checkout using `PaymentGatewayInterface` (Phase 17: `FakeSandboxGateway`; Phase 20: live providers).

```mermaid
sequenceDiagram
    autonumber
    actor Payer as Guardian / Payer
    participant UI as Web Portal (React)
    participant API as Finance API (Laravel)
    participant Ledger as Payment Ledger (MySQL)
    participant GW as Payment Gateway Adapter
    participant Events as Domain Event Bus
    participant PDF as ChromiumPdfService

    Payer->>UI: Click "Pay Now" on Charge/Invoice
    UI->>API: POST /api/finance/payments/initiate (idempotency_key, charge_ids)
    API->>Ledger: BEGIN TX; check idempotency_key & open balance
    Ledger-->>API: Create payment_transaction (status=pending) + payment_event(created)
    API->>GW: createPayment(tx_ref, amount, currency, return_url, webhook_url)
    GW-->>API: checkout_url, gateway_session_id
    API->>Ledger: Insert payment_attempt(initiated), update status=processing, append payment_event
    API-->>UI: 201 Created { transaction_reference, checkout_url }
    UI->>GW: Redirect browser to checkout_url
    Payer->>GW: Complete payment on hosted checkout

    Note over GW,API: Server-to-server signed webhook (authoritative)
    GW->>API: POST /api/finance/webhooks/{gateway} (headers + raw body)
    API->>GW: parseAndVerifyWebhook(headers, raw_body)
    GW-->>API: VerifiedWebhookPayload { external_event_id, gateway_ref, status=succeeded, amount, currency }
    API->>Ledger: BEGIN TX; SELECT payment_transaction FOR UPDATE
    API->>Ledger: Verify external_event_id unseen, amount & currency exact match
    API->>Ledger: Transition processing -> succeeded; set verification_source=webhook
    API->>Ledger: Append payment_event(webhook_received + status_changed)
    API->>Ledger: Insert payment_allocations; update charges/installments/account balance
    API->>Ledger: COMMIT TX
    API-->>GW: 200 OK (acknowledged)

    API->>Events: Dispatch PaymentSucceeded(charge_id, source_type, source_id, tx_id)
    API->>PDF: Queue branded PDF receipt generation -> financial_documents

    GW-->>UI: Browser redirects to /finance/payments/{ref}/return
    UI->>API: GET /api/finance/payments/{ref}/status
    API->>Ledger: Read payment_transactions.status
    API-->>UI: 200 OK { status: "succeeded", receipt_url }
    UI-->>Payer: Show "Payment Confirmed" + Download Receipt
```

### Invariants (Flow 1)
- **Raw Body Signature Verification:** `parseAndVerifyWebhook()` verifies the HMAC/signature against the **raw HTTP request body** before JSON decoding or DB writes. Invalid signatures return `401/403`, log a security audit event, and do not touch `payment_transactions`.
- **Atomic Settlement:** Status update (`succeeded`), `payment_events` insert, `payment_allocations` inserts, and `charges.paid_amount` / `student_financial_accounts.current_balance` updates commit in **one** DB transaction.
- **Post-Commit Side Effects:** `PaymentSucceeded` domain events and PDF receipt generation run **after** commit (`afterCommit`), preventing ghost notifications if the transaction rolls back.

---

## 3. Flow 2 — Gateway Redirect Returns Before Webhook Arrives

The payer's browser returns to our application before the asynchronous server-to-server webhook is delivered. The UI **never** trusts the redirect query string and polls our internal ledger status endpoint.

```mermaid
sequenceDiagram
    autonumber
    actor Payer as Guardian / Payer
    participant UI as Web Portal (React)
    participant API as Finance API (Laravel)
    participant Ledger as Payment Ledger (MySQL)
    participant GW as Payment Gateway Adapter

    Payer->>GW: Complete payment on hosted checkout
    GW-->>UI: 302 Redirect -> /finance/payments/{ref}/return?status=success
    Note over UI,API: Redirect query params (?status=success) are IGNORED

    UI->>API: GET /api/finance/payments/{ref}/status
    API->>Ledger: Read payment_transactions.status
    Ledger-->>API: status = "processing"
    API-->>UI: 200 OK { status: "processing", poll_after_ms: 2000 }
    UI-->>Payer: Show "Verifying your payment..." spinner

    loop Bounded polling (e.g. every 2-3s, up to 30s)
        UI->>API: GET /api/finance/payments/{ref}/status
        API->>Ledger: Read payment_transactions.status
        Ledger-->>API: status = "processing"
        API-->>UI: 200 OK { status: "processing" }
    end

    Note over GW,API: Webhook arrives asynchronously a few seconds later
    GW->>API: POST /api/finance/webhooks/{gateway} (signed)
    API->>GW: parseAndVerifyWebhook() -> verified succeeded
    API->>Ledger: Lock tx -> mark succeeded -> allocate -> COMMIT
    API-->>GW: 200 OK

    UI->>API: GET /api/finance/payments/{ref}/status
    API->>Ledger: Read payment_transactions.status
    Ledger-->>API: status = "succeeded"
    API-->>UI: 200 OK { status: "succeeded", receipt_url }
    UI-->>Payer: Show "Payment Confirmed" + Download Receipt
```

### Invariants (Flow 2)
- **Redirect Is Display-Only:** The return route performs **zero** state mutations. Even if a user tampers with `?status=paid&amount=0`, the ledger remains `processing`.
- **Graceful Timeout UX:** If bounded polling reaches its cap (e.g., 30 seconds) while status is still `processing`, the UI displays a calm pending confirmation message ("Payment verification is in progress; your receipt will appear automatically once confirmed") and stops aggressive polling; Flow 3 (reconciliation) resolves the transaction server-side.
- **No Double-Charge Button:** While a charge has an active `processing` transaction within its expiry window, the UI warns the payer and disables duplicate checkout creation unless explicitly cancelled/expired.

---

## 4. Flow 3 — Webhook Never Arrives (Scheduled Reconciliation / `queryStatus`)

Network failure, firewall drop, or gateway outage prevents the webhook from ever reaching our server. A scheduled reconciliation job actively queries the gateway server-to-server.

```mermaid
sequenceDiagram
    autonumber
    participant Cron as Laravel Scheduler
    participant Job as ReconcilePendingPaymentsJob
    participant Ledger as Payment Ledger (MySQL)
    participant GW as Payment Gateway Adapter
    participant Events as Domain Event Bus
    participant Mgr as Finance Manager Queue

    Cron->>Job: Trigger every N minutes (e.g. every 5 min)
    Job->>Ledger: Create reconciliation_run (status=running)
    Job->>Ledger: Query payment_transactions WHERE status IN (pending, processing) AND age > grace_window
    Ledger-->>Job: List of stale transactions

    loop For each stale transaction
        Job->>GW: queryStatus(transaction_reference, gateway_reference)
        GW-->>Job: GatewayStatusResult { status, amount, currency, raw_payload }
        Job->>Ledger: BEGIN TX; SELECT payment_transaction FOR UPDATE

        alt Gateway says succeeded AND amount & currency match
            Job->>Ledger: Update status=succeeded, verification_source=query_status
            Job->>Ledger: Append payment_event(status_queried + status_changed)
            Job->>Ledger: Allocate funds -> update charges & balances
            Job->>Ledger: Insert reconciliation_item(resolution=marked_succeeded)
            Job->>Ledger: COMMIT TX
            Job->>Events: Dispatch PaymentSucceeded + Queue PDF Receipt
        else Gateway says succeeded BUT amount or currency MISMATCH
            Job->>Ledger: Update status=under_review, under_review_reason="amount_or_currency_mismatch"
            Job->>Ledger: Append payment_event(under_review_flagged)
            Job->>Ledger: Insert reconciliation_item(resolution=flagged_under_review)
            Job->>Ledger: COMMIT TX
            Job->>Mgr: Notify Finance Manager (Under Review Queue)
        else Gateway says failed or expired
            Job->>Ledger: Update status=failed|expired; append payment_event
            Job->>Ledger: Insert reconciliation_item(resolution=marked_failed|marked_expired)
            Job->>Ledger: COMMIT TX
        else Gateway still pending/processing
            Job->>Ledger: If now() > expires_at -> mark expired, else no_change
            Job->>Ledger: Insert reconciliation_item(resolution=no_change|marked_expired)
            Job->>Ledger: COMMIT TX
        end
    end

    Job->>Ledger: Update reconciliation_run (status=completed, counts)
```

### Invariants (Flow 3)
- **Deterministic Resolution:** Every `pending`/`processing` online transaction is guaranteed to eventually reach a terminal or `under_review` state even with 100% webhook loss.
- **Full Traceability:** Every checked transaction writes a `reconciliation_items` row storing `local_status`, `gateway_status`, `local_amount`, `gateway_amount`, and `raw_query_response`.
- **Manual Trigger Supported:** Finance Managers with `finance.reconciliation.run` permission can trigger an on-demand reconciliation run for a specific transaction or time window.

---

## 5. Flow 4 — Duplicate and Out-of-Order Webhook

Gateways routinely retry webhooks (causing duplicates) or deliver events out of sequence (e.g., `succeeded` arrives before `processing`, or a late `succeeded` arrives after `expired`).

```mermaid
sequenceDiagram
    autonumber
    participant GW as Payment Gateway
    participant API as Webhook Controller
    participant Ledger as Payment Ledger (MySQL)
    participant Mgr as Finance Manager Queue

    Note over GW,API: Case A — Duplicate Webhook (same external_event_id)
    GW->>API: POST /api/finance/webhooks/{gateway} (external_event_id=evt_100)
    API->>API: parseAndVerifyWebhook() -> valid signature
    API->>Ledger: BEGIN TX; SELECT payment_transaction FOR UPDATE
    API->>Ledger: Check payment_events WHERE external_event_id = "evt_100"
    Ledger-->>API: Already exists!
    API->>Ledger: ROLLBACK / No-op (zero state change, zero duplicate allocation)
    API-->>GW: 200 OK { status: "already_processed" }

    Note over GW,API: Case B — Out-of-Order Older Event (processing arrives after succeeded)
    GW->>API: POST /api/finance/webhooks/{gateway} (external_event_id=evt_101, status=processing)
    API->>API: parseAndVerifyWebhook() -> valid signature
    API->>Ledger: BEGIN TX; SELECT payment_transaction FOR UPDATE
    Ledger-->>API: Current status = "succeeded"
    API->>API: State Machine Guard: succeeded -> processing is FORBIDDEN
    API->>Ledger: Append payment_event(webhook_received, note="ignored_stale_out_of_order")
    API->>Ledger: COMMIT TX (status remains succeeded)
    API-->>GW: 200 OK { status: "ignored_stale_transition" }

    Note over GW,API: Case C — Conflicting Late Success (succeeded arrives after expired/cancelled)
    GW->>API: POST /api/finance/webhooks/{gateway} (external_event_id=evt_102, status=succeeded)
    API->>API: parseAndVerifyWebhook() -> valid signature
    API->>Ledger: BEGIN TX; SELECT payment_transaction FOR UPDATE
    Ledger-->>API: Current status = "expired" (or "cancelled")
    API->>API: State Machine Guard: expired -> succeeded requires manual review
    API->>Ledger: Transition expired -> under_review (reason="late_success_after_expiry")
    API->>Ledger: Append payment_event(under_review_flagged)
    API->>Ledger: COMMIT TX (NO auto-allocation)
    API->>Mgr: Alert Finance Manager (Late Capture Review)
    API-->>GW: 200 OK { status: "flagged_under_review" }
```

### Invariants (Flow 4)
- **Idempotency via `external_event_id`:** Replaying the same webhook 1 time or 100 times produces **exactly one** allocation and **exactly one** `PaymentSucceeded` event.
- **Strict State Machine Guard:** Terminal states (`succeeded`, `failed`, `cancelled`, `expired`, `refunded`) can never regress to `pending` or `processing`.
- **Safe Handling of Late Money:** If a gateway reports `succeeded` after we already marked the transaction `expired` or `cancelled`, the system never silently drops the money and never double-allocates; it quarantines the transaction into `under_review` for Finance Manager resolution (either accept & allocate, or issue a refund).
- **200 OK on Handled Duplicates/Stale Events:** Returning `200 OK` after safely recording/ignoring prevents infinite gateway retry storms.

---

## 6. Flow 5 — Manual Cash / Bank Transfer Collection

Covers on-campus cash payments (bound to an open `cash_drawer_session`) and bank transfers (requiring finance verification before allocation).

```mermaid
sequenceDiagram
    autonumber
    actor Payer as Guardian / Payer
    actor Cashier as Cashier / Finance Clerk
    actor Verifier as Finance Supervisor
    participant API as Finance API (Laravel)
    participant Ledger as Payment Ledger (MySQL)
    participant Events as Domain Event Bus
    participant PDF as ChromiumPdfService

    Payer->>Cashier: Hand over Cash OR submit Bank Transfer slip/ref

    alt Channel = Manual Cash
        Cashier->>API: POST /api/finance/payments/manual (method=cash, cash_drawer_session_id, amount, charge_allocations)
        API->>Ledger: Verify cashier owns OPEN cash_drawer_session (D17)
        API->>Ledger: BEGIN TX; insert payment_transaction(status=succeeded, verification_source=manual_approval)
        API->>Ledger: Append payment_event(created + status_changed, actor=cashier)
        API->>Ledger: Insert payment_allocations; update charges, installments, account balance
        API->>Ledger: Increment cash_drawer_session.expected_cash_total
        API->>Ledger: COMMIT TX
        API->>Events: Dispatch PaymentSucceeded
        API->>PDF: Generate branded PDF Receipt (sequential RCP-YYYY-NNNNNN) -> financial_documents
        API-->>Cashier: 201 Created { transaction_reference, receipt_pdf_url }
        Cashier-->>Payer: Print / hand over branded receipt
        Note over Cashier,Verifier: End of day: Verifier (user != cashier) counts drawer & closes cash_drawer_session
    else Channel = Bank Transfer (Requires Verification)
        Cashier->>API: POST /api/finance/payments/manual (method=bank_transfer, external_bank_reference, amount, attachment)
        API->>Ledger: BEGIN TX; insert payment_transaction(status=processing, verification_source=none, recorded_by=cashier)
        API->>Ledger: Append payment_event(created, actor=cashier)
        API->>Ledger: COMMIT TX (NO allocation yet)
        API-->>Cashier: 201 Created { status: "processing", message: "Pending bank verification" }

        Verifier->>API: POST /api/finance/payments/{id}/verify (decision=approve|reject, notes)
        API->>API: Check D17 Segregation of Duties (verifier != recorded_by, if policy enforced)
        alt Decision = Approve
            API->>Ledger: BEGIN TX; SELECT payment_transaction FOR UPDATE
            API->>Ledger: Transition processing -> succeeded (verified_by=verifier, verification_source=manual_approval)
            API->>Ledger: Append payment_event(status_changed, actor=verifier)
            API->>Ledger: Insert payment_allocations; update charges, installments, account balance
            API->>Ledger: COMMIT TX
            API->>Events: Dispatch PaymentSucceeded
            API->>PDF: Generate branded PDF Receipt -> financial_documents
            API-->>Verifier: 200 OK { status: "succeeded", receipt_pdf_url }
        else Decision = Reject
            API->>Ledger: BEGIN TX; transition processing -> failed; append payment_event(actor=verifier, reason)
            API->>Ledger: COMMIT TX
            API-->>Verifier: 200 OK { status: "failed" }
        end
    end
```

### Invariants (Flow 5)
- **Cash Drawer Required (D17):** Manual cash collection is rejected if the cashier does not have an `open` `cash_drawer_sessions` row for the branch.
- **No Premature Allocation on Unverified Bank Transfers:** Bank transfers remain `processing` with `allocated_amount = 0.00` until verified against the bank statement.
- **Segregation of Duties (D17):** End-of-day cash drawer verification requires `verified_by_user_id != cashier_user_id`. Discount approval requires `approved_by != cash recorder`.
- **Sequential Branded Receipts (D12):** Receipts are generated via `ChromiumPdfService` using `school_branding` and `school_profiles` data, with a unique sequential `document_number` stored in `financial_documents`.

---

## 7. Flow 6 — Partial & Full Refund

Refunds are strictly append-only (D11). Confirmed payments and allocations are **never** deleted or edited.

```mermaid
sequenceDiagram
    autonumber
    actor Staff as Finance Clerk
    actor Manager as Finance Manager
    participant API as Finance API (Laravel)
    participant Ledger as Payment Ledger (MySQL)
    participant GW as Payment Gateway Adapter
    participant Events as Domain Event Bus
    participant PDF as ChromiumPdfService

    Staff->>API: POST /api/finance/refunds (payment_tx_id, amount, refund_method, reason, idempotency_key)
    API->>Ledger: Validate tx.status IN (succeeded, partially_refunded) AND (tx.refunded_amount + amount <= tx.amount)
    API->>Ledger: Insert refunds(status=requested, requested_by=Staff, refund_type=partial|full)
    API-->>Staff: 201 Created { refund_number, status: "requested" }

    Manager->>API: POST /api/finance/refunds/{id}/approve
    API->>API: Enforce D17 Segregation of Duties (Manager.id != Staff.id)
    API->>Ledger: BEGIN TX; SELECT refund & payment_transaction FOR UPDATE
    API->>Ledger: Re-validate (tx.refunded_amount + refund.amount <= tx.amount)
    API->>Ledger: Update refund.status=processing, approved_by=Manager
    API->>Ledger: COMMIT TX

    alt refund_method == original_gateway
        API->>GW: refund(gateway_reference, amount, currency, idempotency_key, reason)
        GW-->>API: GatewayRefundResult { status=completed|failed, gateway_refund_ref }
    else refund_method IN (cash, bank_transfer, account_credit)
        Note over API: Manual payout / account credit recorded by authorized processor
    end

    alt Refund Succeeded
        API->>Ledger: BEGIN TX; SELECT refund, payment_transaction, charges FOR UPDATE
        API->>Ledger: Update refund.status=completed, completed_at=now()
        API->>Ledger: Insert append-only payment_allocations(entry_type=reversal, reverses_allocation_id=...)
        API->>Ledger: Increment payment_transaction.refunded_amount += refund.amount
        API->>Ledger: Update payment_transaction.status = (refunded_amount == amount ? "refunded" : "partially_refunded")
        API->>Ledger: Update affected charges (paid_amount, remaining_amount, status) & student_financial_accounts balance
        API->>Ledger: Append payment_event(refund_linked + status_changed, actor=Manager)
        API->>Ledger: COMMIT TX
        API->>Events: Dispatch ChargeRefunded(charge_id, source_type, source_id, refund_amount, is_full_refund)
        API->>PDF: Generate branded Refund Voucher PDF (RFN-YYYY-NNNNNN) -> financial_documents
        API-->>Manager: 200 OK { status: "completed", refund_voucher_url }
    else Gateway Refund Failed
        API->>Ledger: BEGIN TX; update refund.status=failed; append payment_event(reason=gateway_error)
        API->>Ledger: COMMIT TX (original payment & allocations untouched)
        API-->>Manager: 422 Unprocessable Entity { status: "failed", error }
    end
```

### Invariants (Flow 6)
- **Append-Only Ledger (D11):** Original `payment_transactions` and `payment_allocations` rows are never deleted. Every refund creates a `refunds` row and corresponding `payment_allocations(entry_type = 'reversal')` row(s).
- **Over-Refund Guard:** Enforced under row lock: `SUM(completed refunds for tx) + requested_amount <= payment_transactions.amount`.
- **Segregation of Duties (D17):** `refunds.approved_by` must never equal `refunds.requested_by`.
- **Downstream Notification (D13):** `ChargeRefunded` is emitted after commit so consuming modules (e.g., Trips, Uniforms, Admissions) can update booking/order status according to their own domain rules.
