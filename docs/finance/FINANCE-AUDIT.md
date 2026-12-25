# Finance Pre-Implementation Audit & Cross-Phase Hook Points

**Date:** 2026-12-25  
**Scope:** Read-only codebase audit prior to designing and implementing Phase 17 (Finance & Installments), Phase 18 (School Operations), and Phase 20 (Integrations & Production Gateways).  
**Status:** Architecture Documentation Only (no code, migration, or route changes in this pass).  
**Companion ADR:** [FINANCIAL-ARCHITECTURE-DECISIONS.md](FINANCIAL-ARCHITECTURE-DECISIONS.md)

---

## 1. Executive Summary

No `app/Modules/Finance/` module or financial database tables exist in the repository today. However, earlier phases (Phases 03, 05, 06, 08, 09, 11–13) and planned Phase 14–15 specifications already establish concrete foundations and extension points that Finance must honor rather than duplicate:

- **Optional module toggles & dependency graph** already exist in `ModuleRegistry` and `school_module_settings`.
- **Guardian financial visibility & sibling links** already exist on `student_guardians` (`can_view_financial`, `can_receive_school_communications`, shared `guardian_id`).
- **Currency & number formatting** already exist in `school_localization_settings`.
- **Bilingual RTL/LTR PDF generation & formula-safe XLSX exports** already exist in `ChromiumPdfService` and `XlsxExporter`.
- **Base Finance RBAC roles & starter permissions** (`Finance Manager`, `Accountant`, `Cashier`) already exist in `RoleCatalog` and `PermissionCatalog`.
- **Operational modules** (`Admissions`, `StudentAffairs`, future `Results` appeals, future Phase 18 operations) deliberately contain **zero hardcoded prices or payment columns**, preserving a clean boundary for Finance's Chargeable Item contract.

---

## 2. Inventory of Existing Codebase Foundations

### 2.1 Optional Module Registry & Activation Storage

| Asset | Exact Path | Verified Details |
|---|---|---|
| Module catalog | `app/Modules/SchoolSetup/Support/ModuleRegistry.php` | Registers optional modules with `default_enabled: false`:<br>• `finance` (`availability: 'available'`, `dependencies: ['school_setup']`)<br>• `installments` (`availability: 'available'`, `dependencies: ['finance']`)<br>• `online_payments` (`availability: 'not_yet_implemented'`, `dependencies: ['finance']`)<br>• `transportation` (`availability: 'available'`, `dependencies: ['school_setup']`)<br>• `activities` (`availability: 'available'`, `dependencies: ['school_setup']`)<br>• `library` (`availability: 'available'`, `dependencies: ['school_setup']`)<br>• `inventory` (`availability: 'available'`, `dependencies: ['school_setup']`) |
| Per-school toggle model | `app/Modules/SchoolSetup/Models/SchoolModuleSetting.php` | Table `school_module_settings`: `id`, `school_profile_id`, `module_key`, `is_enabled` (bool), `enabled_at` (datetime), `disabled_at` (datetime), `settings` (JSON). |
| Toggle controllers | `app/Modules/SchoolSetup/Http/Controllers/ModuleSettingsController.php`, `SetupWizardController.php` | Persist toggles via `SchoolModuleSetting::query()->updateOrCreate(...)`. |

**Audit Gaps Identified:**
1. `finance`, `installments`, `transportation`, `activities`, `library`, and `inventory` are currently marked `availability: 'available'` in `ModuleRegistry.php` even though their modules are not yet implemented.
2. There is currently no shared `ModuleActivationService` or `EnsureModuleEnabled` route middleware enforcing module state across backend routes and UI navigation. Phase 17 must introduce a canonical module-gating service so disabling `finance` (or `installments` / `online_payments`) cleanly hides write workflows while preserving historical data read-only (see **D14**).

---

### 2.2 Admissions & Prospective Payer Context

| Asset | Exact Path | Verified Details |
|---|---|---|
| Application model | `app/Modules/Students/Models/AdmissionApplication.php` *(Note: resides inside `Students`, not a separate `Admissions` directory)* | Table `admission_applications`. Key columns: `id`, `application_number`, `student_id`, `linked_sibling_student_id`, `admission_period_id`, `academic_year_id`, `branch_id`, `educational_system_id`, `requested_grade_level_id`, `application_date`, `application_source`, `contact_phone`, `contact_email`, `status` (`AdmissionApplicationStatus`), `waitlist_position`, `documents_pending`, `form_payload` (JSON), `created_by`, `submitted_at`. |
| Student model | `app/Modules/Students/Models/Student.php` | Table `students`. Relevant columns: `id`, `student_number`, `user_id`, `enrollment_type` (`new` \| `transfer`), `status` (`StudentStatus`), `admission_application_id`, `admitted_at`, `wants_bus_service` (bool), `bus_pickup_point`. |
| Enrollment model | `app/Modules/Students/Models/StudentEnrollment.php` | Table `student_enrollments`. Relevant columns: `id`, `student_id`, `academic_year_id`, `branch_id`, `grade_level_id`, `school_class_id`, `admission_application_id`, `enrollment_number`, `enrollment_source`, `enrollment_date`, `start_date`, `end_date`, `enrollment_status` (`EnrollmentStatus`). *(Phase 14 adds `enrollment_kind`: `new\|returning\|repeating`.)* |

**Audit Findings:**
- `admission_applications` has **no fee, price, or payment status columns** — matching `docs/project/ROADMAP-ALIGNMENT.md` (Decision 2: admission/registration fee billing deferred to Phase 17).
- Pricing dimensions needed by Finance (see **D3**) are already normalized on `AdmissionApplication` and `StudentEnrollment`: `academic_year_id`, `branch_id`, `educational_system_id` (study system), `requested_grade_level_id` / `grade_level_id` (which links to `EducationalStage` via `app/Modules/Academic/Models/GradeLevel.php`).
- Financially responsible guardian for an applicant is resolved via the applicant's `student_id` → `student_guardians` (or intake guardian metadata in `form_payload` prior to full enrollment). `linked_sibling_student_id` provides an explicit sibling hint during admission intake.

---

### 2.3 Guardians, Financial Visibility & Sibling Resolution

| Asset | Exact Path | Verified Details |
|---|---|---|
| Pivot model | `app/Modules/Students/Models/StudentGuardian.php` | Table `student_guardians` (created in `2026_12_21_040000_create_students_and_admissions_tables.php`, extended in `2026_12_21_040100_extend_students_for_class_card_interviews_import.php`).<br>Columns: `id`, `student_id`, `guardian_id`, `relationship_type`, `is_primary_contact` (bool), `is_emergency_contact` (bool), `can_pick_up` (bool), `can_view_academic` (bool), `can_view_financial` (bool, default `true`), `has_legal_custody` (bool), `can_receive_school_communications` (bool, default `true`), `lives_with_student` (bool), `effective_from` (date), `effective_to` (date), `notes`. |
| Guardian entity | `app/Modules/Students/Models/Guardian.php` | Table `guardians`. Reusable across siblings, independent of `users` (`user_id` nullable). Stores `primary_phone`, `secondary_phone`, `whatsapp_number`, `email`, `preferred_locale`, encrypted `national_id`, and `SoftDeletes`. |
| Portal visibility scope | `app/Modules/Students/Models/Student.php` (`scopeVisibleToGuardianUser`, lines 221–232) | Filters students where `guardianLinks` has `effective_to IS NULL`, matches `guardian.user_id`, and optionally filters by `'can_view_financial'`, `'can_view_academic'`, `'can_pick_up'`, or `'can_receive_school_communications'`. |

**Audit Findings & Gaps:**
1. **Sibling resolution:** Two students are siblings (for sibling discounts in **D7** and multi-student payment allocation in **D5**) when they share an active `guardian_id` in `student_guardians` (`effective_to IS NULL`).
2. **Financial visibility gate:** `student_guardians.can_view_financial` already exists and is supported by `Student::scopeVisibleToGuardianUser($user, 'can_view_financial')`.
3. **Notification gate:** `student_guardians.can_receive_school_communications` gates billing/receipt/overdue notifications.
4. **Pivot omission to note:** `Student::guardians()` and `Guardian::students()` `->withPivot([...])` currently omit `can_view_financial`, `can_view_academic`, `can_pick_up`, `is_emergency_contact`, and `lives_with_student`. Finance services should query `StudentGuardian` (`guardianLinks` / `studentLinks`) directly or add `can_view_financial` to the pivot list in Phase 17.
5. **Responsible payer designation:** `student_guardians` tracks `can_view_financial` (who may see financial records) and `is_primary_contact`, but does not yet designate a single legally/financially responsible payer when multiple guardians have `can_view_financial = true`. Finance solves this on its own `student_financial_accounts.responsible_guardian_id` (defaulting to the active `can_view_financial = true` + `is_primary_contact = true` guardian, overridable per student — see **D5**).

---

### 2.4 Student Affairs Requests & Certificates

| Asset | Exact Path | Verified Details |
|---|---|---|
| Request type model | `app/Modules/StudentAffairs/Models/StudentRequestType.php` | Table `student_request_types` (`2026_12_21_050000_create_student_affairs_tables.php`, lines 213–221). Columns: `id`, `name_en`, `name_ar`, `code` (unique), `description`, `status`. |
| Request & certificate tables | `database/migrations/2026_12_21_050000_create_student_affairs_tables.php` | `student_requests` (`request_number`, `student_id`, `student_enrollment_id`, `requester_type`, `request_type_id`, `status`, `resolution`, `completed_at`) and `student_certificate_types` (`name_en`, `name_ar`, `code`, `description`, `status`). |

**Audit Findings:**
- Neither `student_request_types` nor `student_certificate_types` has fee/price columns today.
- **Hook Point:** When Phase 17 is implemented, Student Affairs must **not** store prices or payment states. Instead, a Finance-managed mapping (or an optional `fee_catalog_item_id` / `is_chargeable` reference evaluated only when `finance` is enabled) binds a `StudentRequestType` or `StudentCertificateType` to a Finance catalog item via the Chargeable Item contract (**D13**). Free request types or schools with `finance` OFF bypass Finance completely (**D13**, **D14**).

---

### 2.5 Phase 14 Result Appeals (Planned Hook Point)

| Asset | Exact Path | Verified Details |
|---|---|---|
| Phase 14 audit & spec | `docs/results/PHASE-14-INITIAL-AUDIT.md` (section `Appeals`) | `result_appeals` references a published `result_snapshot`, subject or examination, reason, and private files. Explicitly specifies: **"No fee fields."** |

**Audit Findings:**
- Phase 14 keeps `result_appeals` strictly free of pricing and payment columns.
- **Hook Point:** In Phase 17, schools that charge a re-grading/appeal fee configure an appeal fee item in Finance's Price Catalog and link it to `source_type = 'result_appeal'`. If the appeal fee is refunded when an appeal succeeds, Finance issues an append-only refund entry (**D11**) and emits `ChargeRefunded` (**D13**).

---

### 2.6 Localization, Currency & Number Formatting

| Asset | Exact Path | Verified Details |
|---|---|---|
| Model | `app/Modules/SchoolSetup/Models/SchoolLocalizationSetting.php` | Table `school_localization_settings` (`2026_12_20_190000_create_school_profile_branding_localization_tables.php`, lines 66–81).<br>Columns: `id`, `school_profile_id` (unique FK), `default_locale` (`'en'`), `enabled_locales` (JSON), `timezone` (`'Africa/Cairo'`), `date_format` (`'Y-m-d'`), `time_format` (`'H:i'`), `week_start_day` (`0`), `number_format` (`'western'`), `decimal_separator` (`'.'`), `thousands_separator` (`','`), `currency_code` (`'EGP'`, varchar 10), `secondary_calendar`. |
| Initializer | `app/Modules/SchoolSetup/Services/SchoolSetupService.php` | Creates the singleton `SchoolProfile`, `SchoolBranding`, and `SchoolLocalizationSetting` row automatically. |

**Audit Findings:**
- `school_localization_settings.currency_code`, `number_format`, `decimal_separator`, and `thousands_separator` are the single source of truth for displaying and validating monetary values across the installation (**D15**).
- Note: `decimal_places` / `rounding_mode` are not yet columns on `school_localization_settings`; Phase 17 will either read currency minor-unit precision from a currency metadata map keyed by `currency_code` (defaulting to 2 decimal places with `DECIMAL(12,2)`) and/or store rounding policy in `school_module_settings.settings` for `finance`.

---

### 2.7 Document Generation (PDF) & Tabular Exports (XLSX)

| Asset | Exact Path | Verified Details |
|---|---|---|
| PDF service | `app/Support/Pdf/ChromiumPdfService.php` | Methods: `renderViewToPdf(string $view, array $data)`, `downloadView(...)`, `renderHtmlToPdf(string $html)`, `resolveChromiumBinary()`. Uses headless Chromium (Playwright cache or system binary) with Arabic HarfBuzz shaping, RTL/LTR layout, and automatic `schoolBrandingData()` (`locale`, `dir`, `schoolName`, `primaryColor` from `SchoolProfile` + `SchoolBranding`). |
| XLSX exporter | `app/Support/Exports/XlsxExporter.php` | Methods: `download(string $filename, string $sheetTitle, array $headers, iterable $rows)`, `writeToTempFile(...)`, `neutralizeFormula(string $value)`. Streams XML to temp files via `ZipArchive` and writes all text cells with `t="inlineStr"` (immune to CSV/XLSX formula injection). |

**Audit Findings:**
- Both services are production-ready and must be reused directly for receipts, invoices, student financial statements, and operational/accounting exports (**D12**, **D16**).
- Note for Phase 17 Blade templates: `ChromiumPdfService::schoolBrandingData()` injects `locale`, `dir`, `schoolName`, and `primaryColor`, but does not yet inject `SchoolBranding.main_logo_path` or `SchoolProfile` address/phone/tax-id fields; Finance PDF templates should pass the `SchoolProfile` + `SchoolBranding` objects in `$data`.

---

### 2.8 Notifications, Audit Logging & Existing Finance RBAC

| Asset | Exact Path | Verified Details |
|---|---|---|
| Notifications table | `database/migrations/2026_12_22_235812_create_notifications_table.php` | Standard Laravel `notifications` table: `id` (UUID PK), `type`, `morphs('notifiable')`, `data` (text/JSON), `read_at`, `timestamps`. Used by Attendance, Learning, Examinations, and Phase 15 Portals (in-app); Phase 16 adds Email/SMS/WhatsApp delivery channels. |
| Auth audit log | `app/Modules/Auth/Models/AuthenticationLog.php`, `app/Modules/Auth/Services/AuthenticationLogService.php` | Table `authentication_logs`: `id`, `user_id`, `attempted_identifier`, `event_type` (`AuthEventType`), `result`, `ip_address`, `user_agent`, `metadata` (JSON, sanitized), `created_at` (`$timestamps = false`, append-only). |
| Finance permissions | `app/Modules/Auth/Support/PermissionCatalog.php` (lines 399–402) | Already defines: `finance.view`, `finance.create_payment`, `finance.refund`, `finance.export`, plus `installments.view`, `installments.create`, `installments.manage`, and `core.audit_logs.view`. |
| Finance roles | `app/Modules/Auth/Support/RoleCatalog.php` (lines 133–144) | Already defines:<br>• `Finance Manager` (`SchoolWide`): `finance.view`, `finance.create_payment`, `finance.refund`, `finance.export`, `installments.*`, `reports.*`<br>• `Accountant` (`BranchScoped`): `finance.view`, `finance.create_payment`, `finance.export`, `installments.view`, `installments.manage`, `reports.view`<br>• `Cashier` (`BranchScoped`): `finance.view`, `finance.create_payment`, `installments.view`<br>• `Principal` & `Vice Principal` also hold `finance.view`. |

**Audit Gaps Identified:**
1. **Domain audit log:** `authentication_logs` is strictly typed to `AuthEventType` and there is no generic domain audit table in `app/Modules/Core/`. Finance must implement its own immutable, append-only `payment_events` and `financial_audit_logs` tables (recording actor, timestamp, IP, action, before/after snapshot, and mandatory reason) so financial accountability never depends on `authentication_logs` (**D8**, **D11**, **D17**).
2. **Coarse permissions:** The 4 existing `finance.*` permissions are insufficient for segregation of duties (**D17**). Phase 17 must add granular permissions (pricing catalog, discount request vs. discount approval, charge adjustments/waivers, cash drawer close, under-review resolution, gateway configuration) while preserving the existing 4 keys for backwards compatibility.

---

## 3. Cross-Phase Hook Points Matrix

Every phase touching chargeable workflows or financial surfaces must honor the following boundaries:

| Phase | Module / Surface | Must Honor (Do) | Must Avoid (Do Not) |
|---|---|---|---|
| **Phase 14** | `app/Modules/Results` (`result_appeals`, `issued_documents`) | Keep `result_appeals` and `issued_documents` free of fee/price columns. Expose clean `id` + `student_id` + `academic_year_id` identifiers so Phase 17 can attach optional appeal/reissue fees via the Chargeable Item contract (`source_type = 'result_appeal'`). | Never add `fee_amount`, `is_paid`, or `payment_reference` columns to `result_appeals` or `issued_documents`. |
| **Phase 15** | `app/Modules/Portals` (`Parent Portal`, `Student Portal`) | Respect `student_guardians.can_view_financial` and `portal_access_blocked` on guardian queries; keep portal navigation modular so Phase 17 can mount a conditional "Fees & Payments" tab/section only when `finance` is enabled and `can_view_financial = true`. Keep `student_requests` free of payment state. | Never render placeholder financial tabs when `finance` is OFF; never compute balances or trust redirect query params in portal controllers. |
| **Phase 17** | `app/Modules/Finance` (Core Finance, Installments, Sandbox Gateway) | Implement D1–D17: DB-backed catalog & versioned price lists, frozen charge snapshots, student financial accounts (`responsible_guardian_id`), installment plans, discount approval workflow, internal payment ledger (`payment_transactions`, `payment_attempts`, `payment_events`), `PaymentGatewayInterface` with 3 adapters (Manual Cash, Bank Transfer, In-App Fake Sandbox Gateway), `ChromiumPdfService` receipts/statements, `XlsxExporter` reports, granular RBAC + segregation of duties, and Chargeable Item contract (`ChargeCreated`, `PaymentSucceeded`, `ChargeCancelled`, `ChargeRefunded`). | Never hardcode any fee or price in PHP/TS; never use `float` for money; never confirm payment from a browser redirect; never integrate live external payment providers in Phase 17; never mutate confirmed financial rows. |
| **Phase 18** | `transportation`, `activities`, `library`, `inventory` (Optional Operations) | Integrate with Finance **exclusively** through the Chargeable Item contract (**D13**) using `source_type` (`bus_subscription`, `activity_registration`, `library_fine`, `inventory_issue`) + `source_id`. Operate 100% charge-free when `finance` is disabled (**D14**). | Never store prices, discounts, balances, or payment statuses in `transportation`, `activities`, `library`, or `inventory` tables. |
| **Phase 20** | Integrations, Security & Production Deployment | Plug real payment provider adapters (e.g., Paymob, Fawry, Stripe, Moyasar — per installation region) into `PaymentGatewayInterface` (**D10**) with zero changes to ledger/billing core. Surface `financial_audit_logs` and `payment_events` in the global Audit Log Explorer, and schedule automated reconciliation jobs + webhook secret rotation. | Never bypass `PaymentGatewayInterface`, webhook signature verification, idempotency checks, or the `under_review` queue. |
