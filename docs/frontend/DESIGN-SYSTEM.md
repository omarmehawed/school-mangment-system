# Design System & Design Tokens

**Source of Truth:** `resources/css/app.css` (Tailwind CSS 4 `@theme` + OKLCH CSS custom properties)

---

## 1. Color Tokens (Light Default + Dark Theme)

- **Configurable School Branding (Phase 05 overrideable):** `--brand-primary`, `--brand-secondary`, `--brand-accent` (no hardcoded school identity).
- **Interface Surfaces:** `--background`, `--foreground`, `--card`, `--popover`, `--primary`, `--secondary`, `--muted`, `--accent`, `--border`, `--input`, `--ring`, `--sidebar-*`.
- **Semantic Status Tokens:** `--success` / `--success-foreground`, `--warning` / `--warning-foreground`, `--destructive` / `--destructive-foreground`, `--info` / `--info-foreground`.
- **Chart Palette:** `--chart-1` through `--chart-5` (tuned for both light and dark modes).

## 2. Typography & Spacing

- **English Font Stack:** `'Instrument Sans', 'Noto Sans Arabic', ui-sans-serif, system-ui, sans-serif`.
- **Arabic Font Stack (`html[lang='ar']` / `[dir='rtl']`):** `'Noto Sans Arabic', 'Cairo', 'Tajawal', 'Instrument Sans', ui-sans-serif, system-ui, sans-serif`.
- **Numeric Values:** `tabular-nums` applied to metric cards and tabular counts for aligned digits.
- **Border Radius:** Base `--radius: 0.625rem` (`--radius-lg`, `--radius-md`, `--radius-sm`).
- **Spacing:** Standardized page padding `p-4 md:p-6`, section gap `gap-6`, card grid gap `gap-4`, form field gap `gap-1.5`.
- **Theme Switching:** Light theme default; instant switching via `ThemeToggle` (`useAppearance` hook) without styling drift.
