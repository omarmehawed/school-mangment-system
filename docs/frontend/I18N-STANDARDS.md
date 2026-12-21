# FRONTEND & BACKEND I18N STANDARDS

**Status:** Mandatory Engineering Standard

> **No hardcoded user-facing text. Every key exists in `en` and `ar`.**

---

## 1. Single Frontend Translation Mechanism

- All frontend UI strings live in:
  - `resources/js/i18n/en.ts` (source of truth for `TranslationKey` union type)
  - `resources/js/i18n/ar.ts` (strict `Record<TranslationKey, string>` mirror)
  - `resources/js/i18n/messages.ts` (re-export)
- Components consume translations exclusively via `useLocale()` from `resources/js/lib/i18n.ts`:
  - `t('domain.key', { param })` — static strings with `{param}` interpolation
  - `tPlural('domain.items_count', count)` — `_zero` / `_one` / `_other` pluralization
  - `localized(record, 'name')` — dynamic bilingual database fields (`name_ar`/`name_en`, `display_name_ar`/`display_name_en`) with automatic fallback
  - `enumLabel('group', value)` — enum badges and `<select>` option labels
  - `formatNumber`, `formatCurrency`, `formatDate`, `formatTime`, `formatDateTime` — `Intl`-based formatters honoring `school.localization` (`timezone`, `currency_code`, `time_format`, `number_format`)
- **Forbidden:**
  - Hardcoded English user-facing strings in JSX, `<Head title="...">`, breadcrumbs, placeholders, or `window.confirm(...)`.
  - Inline `locale === 'ar' ? '...' : '...'` ternaries for static UI strings.
  - Translating internal stable identifiers (role `name`, permission `name`, enum values, module keys).

---

## 2. Backend Translation Standards

- Laravel Arabic translations live in `lang/ar/{validation,auth,passwords,pagination}.php` and `lang/ar.json`.
- All controller flash messages (`->with('success', __('...'))`) and custom validation messages must be wrapped in `__(...)` with matching Arabic entries in `lang/ar.json`.
- Every domain PHP Enum must implement `label(string $locale = 'en'): string` returning natural Arabic when `$locale === 'ar'`.
- All seeded Roles (`RoleCatalog`), Permissions (`PermissionCatalog`), and Modules (`ModuleRegistry`) must include Arabic labels following `docs/frontend/I18N-GLOSSARY.md`.

---

## 3. Automated Regression Guards

`tests/Unit/Frontend/I18nConsistencyGuardTest.php` runs automatically in `php artisan test` and fails CI if:
1. `en.ts` and `ar.ts` have mismatched keys or empty values.
2. Any `navigation.ts` `labelKey` is missing from `en.ts` or `ar.ts`.
3. Any PHP domain enum case lacks an Arabic label.
4. Any seeded role, permission, or module lacks an Arabic label.
5. Any authenticated/auth Inertia page uses a hardcoded English `<Head title="...">`.
