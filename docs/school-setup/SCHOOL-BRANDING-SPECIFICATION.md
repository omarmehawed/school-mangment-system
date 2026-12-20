# School Branding Specification

- **Logo Assets (`school_branding`):** 6 slots (`main_logo`, `alt_logo`, `light_logo`, `dark_logo`, `favicon`, `login_logo`) uploaded to `public` disk under `school-assets/branding/` (`mimes:png,jpg,jpeg,webp,ico`, max 2MB), automatically replacing previous files. Private documents remain strictly isolated on `local` disk.
- **Colors & Typography:** Validated HEX colors (`primary_color`, `secondary_color`, `accent_color`, `background_color`, `sidebar_color`, `header_color`) and controlled EN/AR font lists — no arbitrary CSS/JS uploads.
- **Dynamic Theme Injection:** Shared via `HandleInertiaRequests` (`school.branding`) and synced dynamically to `--brand-primary`, `--brand-secondary`, `--brand-accent` in `useLocale()`.
- **UI & Preview:** `GET/PUT /school-setup/branding`, `POST /school-setup/branding/logo`, `POST /school-setup/branding/reset` → `resources/js/pages/school-setup/branding.tsx` with live previews for Login, Administration, Teacher, Student, and Parent layouts.
