# I18N & ARABIC LOCALIZATION AUDIT

**Audit Date:** 2026-12-21  
**Scope:** Full-stack audit of frontend (`resources/js/`) and backend (`app/`, `lang/`) Arabic/English localization.

---

## 1. Current Translation Mechanisms

1. **Locale Propagation (Backend → Frontend):**
   - `ApplyUserLocale` middleware sets `app()->setLocale()` from session / authenticated user `preferred_locale`.
   - `HandleInertiaRequests::share()` shares `locale` (`en` | `ar`) and `direction` (`ltr` | `rtl`) to Inertia React pages.
   - **Gap:** `school.localization` (`timezone`, `date_format`, `time_format`, `currency_code`, `week_start_day`, `number_format`) is **not** shared yet, so frontend `Intl` helpers cannot honor school localization settings.
2. **Frontend Translation (DUPLICATED — 3 competing patterns):**
   - `resources/js/i18n/messages.ts` — dot-notation dictionary (`navigation.*`, `actions.*`, `common.*`, `status.*`).
   - `legacyTranslations` inside `resources/js/lib/i18n.ts` — camelCase dictionary (`loginTitle`, `createRole`, `users`, etc.).
   - **223 inline `locale === 'ar' ? ... : ...` ternaries** scattered across 33 files, plus hundreds of hardcoded English-only strings.
   - No interpolation (`{name}`, `{count}`) or pluralization support in `t()`.
   - No shared `localized(item, 'name')` helper for bilingual data rows (`name_ar` / `name_en`).
3. **Backend Translation (`lang/` — COMPLETELY MISSING):**
   - `lang/` directory **does not exist**.
   - Laravel validation messages (`lang/ar/validation.php`), auth messages (`lang/ar/auth.php`), password reset messages (`lang/ar/passwords.php`), and custom attribute translations are missing (Laravel falls back to English vendor strings).
   - **66 controller flash & validation messages** across `Auth`, `SchoolSetup`, and `Academic` controllers are hardcoded in English.
   - Only **3 of 15 PHP Enums** (`Locale`, `AccountStatus`, `AuthorizationScope`) have `label()` methods; **12 enums** have no Arabic labels at all.

---

## 2. Audit Summary Table (Before Fix)

| File / Area | Issue Type | Count | Priority |
|---|---|---|---|
| `resources/js/config/navigation.ts` | Raw English strings used as `labelKey` in sidebar | 23 items | **Critical** |
| `lang/` (Laravel backend) | Missing `lang/ar/{validation,auth,passwords,pagination}.php` & `lang/{en,ar}.json` | 6 files missing | **Critical** |
| `app/Modules/*/Http/Controllers/` | Hardcoded English flash & validation strings | 66 strings | **Critical** |
| `app/Modules/*/Enums/` | Missing bilingual `label(string $locale)` on PHP enums | 12 / 15 enums | **High** |
| `resources/js/pages/admin/*` (8 pages) | Hardcoded English labels, raw enum badges (`school_wide`, `Protected`, `System`, `Custom`), plain `<h1>` on create/edit/show, 54 inline ternaries | 8 pages / 54 ternaries | **High** |
| `resources/js/pages/school-setup/*` (12 pages) | Hardcoded English form labels, buttons, card titles, placeholders, 97 inline ternaries | 12 pages / 97 ternaries | **High** |
| `resources/js/pages/academic/*` (12 pages) | Hardcoded English `<Head title>`, breadcrumbs, buttons, table/card headers, 61 inline ternaries | 12 pages / 61 ternaries | **High** |
| `resources/js/pages/auth/*` & `settings/*` (14 pages) | Starter-kit English-only text (`forgot-password`, `reset-password`, `confirm-password`, `verify-email`, `two-factor-challenge`, `register`, `profile`, `security`, `appearance`) | 14 pages | **High** |
| `resources/js/components/` & `layouts/settings/layout.tsx` | Hardcoded English in `DataTable` (`Previous`/`Next`), `UserMenuContent` (`Settings`/`Log out`), `DeleteUser`, `ErrorState`, `AppearanceTabs`, `SettingsLayout` | 8 components | **High** |
| `resources/js/lib/i18n.ts` | Duplicate `legacyTranslations`, no interpolation/pluralization, no `localized()` helper, no currency/time formatting | 1 core utility | **High** |
| `RoleCatalog` (24), `PermissionCatalog` (176), `ModuleRegistry` (14) | Arabic labels already populated in PHP catalogs; need automated Pest verification | 214 entries (verify) | **Medium** |
| Bilingual DB columns (`name_en`/`name_ar`) | All Phase 05 & Phase 06 domain tables have both `name_en` and `name_ar` (no schema changes needed); several UI selects/tables display `name_en` only | 0 schema gaps / UI display gaps | **Medium** |

---

## 3. Formatting & Bilingual Data Policy

- **Digits Policy:** Use Western Arabic numerals (`0-9`, `numberingSystem: 'latn'`) by default in `Intl.NumberFormat` / `Intl.DateTimeFormat` unless a school explicitly configures `arabic_indic` in `SchoolLocalizationSetting`, ensuring clean readability for IDs, codes, dates, and financial figures.
- **Currency & Timezone:** Read from `school.localization` shared via `HandleInertiaRequests` (`currency_code`, `timezone`, `date_format`, `time_format`, `week_start_day`).
- **Dynamic Bilingual Data:** Always resolve via `localized(record, 'name')` (returns `name_ar || name_en` in Arabic, `name_en || name_ar` in English).
- **Stable Identifiers:** Role `name` (`school_administrator`), permission `name` (`users.view`), module keys, and enum backing values remain untranslated internally; UI renders translated labels only.
