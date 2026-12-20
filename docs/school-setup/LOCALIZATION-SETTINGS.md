# School Localization Settings

- **Table:** `school_localization_settings` (1-to-1 with `school_profiles`).
- **Configuration:** `default_locale` (`en`/`ar`), `enabled_locales`, IANA `timezone` (validated with Laravel's `timezone` rule, default `Africa/Cairo`), `date_format`, `time_format`, `week_start_day` (0–6), `number_format` (`western`/`arabic_indic`), decimal/thousands separators, ISO `currency_code` (default `EGP`, optional Finance), and optional `secondary_calendar` (`hijri`).
- **Routes & UI:** `GET/PUT /school-setup/localization` → `resources/js/pages/school-setup/localization.tsx`.
