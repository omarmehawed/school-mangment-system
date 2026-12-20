# Bilingual & RTL/LTR Foundation

**Supported Languages:** English (`en`, LTR) · Arabic (`ar`, RTL)

---

## 1. Locale Synchronization

- Server-side (`resources/views/app.blade.php` + `ApplyUserLocale` middleware): renders `<html lang="en|ar" dir="ltr|rtl">` on initial page load with zero layout flash.
- Client-side (`useLocale()` in `resources/js/lib/i18n.ts`): keeps `document.documentElement.lang` and `document.documentElement.dir` synchronized on Inertia navigation.
- Switching (`LanguageSwitcher` → `POST /locale`): persists to session + cookie for guests and `users.preferred_locale` for authenticated users.

## 2. Structured Translation Keys (`resources/js/i18n/messages.ts`)

All shared components consume dot-notation keys: `navigation.*`, `actions.*`, `common.*`, `notifications.*`, `layouts.*`, `dashboard.*`, `status.*`.

## 3. RTL & Mixed-Content Standards

- Sidebar dynamically positions on the right in RTL and left in LTR (`side={isRtl ? 'right' : 'left'}`).
- Logical CSS properties (`ms-*`, `me-*`, `ps-*`, `pe-*`, `text-start`, `end-*`, `rtl:-translate-x-4`) replace physical left/right styles.
- Mixed-content LTR values (emails, usernames, phone numbers, IDs) are wrapped in `<LtrText>` (`dir="ltr"` + `[unicode-bidi:isolate]`) so they never scramble inside Arabic RTL prose or tables.
