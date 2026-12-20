# Accessibility & Responsive Design

## Responsive Breakpoints
- **Desktop (`lg+`):** Full persistent sidebar + top header + multi-column stat/table grids.
- **Tablet (`md`):** Collapsible icon sidebar with tooltips + wrapping filter toolbars.
- **Mobile (`sm` / `<768px`):** Slide-out sheet navigation drawer, compact header, horizontally scrollable data tables (`overflow-x-auto`).

## Accessibility Standards
- Semantic landmarks (`<header>`, `<nav>`, `<main>`, `<table>`, `<h1>`–`<h3>` hierarchy).
- Keyboard-accessible controls, visible focus rings (`focus-visible:ring`), ARIA roles (`role="switch"`, `aria-checked`, `aria-label`), Radix accessible Dialogs & Dropdowns.
- Reduced-motion media query (`@media (prefers-reduced-motion: reduce)`) in `resources/css/app.css`.
- Full RTL (`dir="rtl"`) and LTR (`dir="ltr"`) alignment verified across sidebar placement, header controls, tables, dialogs, and mixed-content `<LtrText>` fields.
