# Optional Modules Configuration

- **Registry & Persistence:** Code-defined `App\Modules\SchoolSetup\Support\ModuleRegistry` paired with `school_module_settings` (unique `(school_profile_id, module_key)`).
- **Core Modules (Immutable):** `core`, `auth`, `school_setup` — cannot be disabled (`CORE_MODULE_PROTECTED`).
- **Optional Modules:** `finance`, `installments` (requires `finance`), `online_payments` (`not_yet_implemented`, requires `finance`), `library`, `transportation`, `clinic`, `activities`, `inventory`, `sms` (`not_yet_implemented`), `whatsapp` (`not_yet_implemented`), `video_conferencing` (`not_yet_implemented`).
- **Safety Rules:** Unimplemented modules cannot be activated (`MODULE_UNAVAILABLE`), dependencies are strictly enforced (`MODULE_DEPENDENCY_MISSING`, `MODULE_HAS_ACTIVE_DEPENDENTS`), and disabling a module preserves all historical data.
