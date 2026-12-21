# STAFF CONTRACTS (METADATA ONLY) & PRIVATE DOCUMENTS

## Contracts (`staff_contracts`)
- Stores employment contract metadata only (`contract_number`, `contract_type`, `start_date`, `end_date`, `status`, `probation_end_date`, `working_hours_per_week`, `terms_notes`, `renewal_of_contract_id`).
- **Strictly NO salary, allowance, bank, or payroll fields** (reserved for optional `hr_payroll` module).
- **Single Active Contract Rule:** Enforced in `StaffContractController::store()` — a staff member cannot hold two `active` contracts simultaneously unless renewing (which marks the prior contract `expired` inside a transaction).
- Expiring active contracts within 30/60/90 days surface in the Staff Directory dashboard widgets.

## Private Documents (`staff_documents`)
- Stored exclusively on `StoragePaths::DISK_PRIVATE` (`local`) with UUID filenames under `staff/documents/{staff_id}/`.
- Never exposed via public URLs; downloaded strictly through `GET /staff/documents/{document}/download` with `staff_documents.download` permission + `StaffProfilePolicy::view` branch check + `staff_activity_logs` audit entry.
- Supports soft deletion and expiry tracking surfaced in the Staff Directory widget.
