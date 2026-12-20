# Dashboard Foundation

**Components:** `PageHeader`, `StatCard`, `ChartCard` (Recharts `3.11.3`), `EmptyState`, `StatusBadge`, `Alert`, `Card`

---

## Reusable Chart Variants (`resources/js/components/shared/chart-card.tsx`)

Supports `line`, `bar`, `area`, `pie`, and `donut` charts backed by Tailwind `--color-chart-1..5` tokens, responsive sizing (`ResponsiveContainer`), and LTR-isolated SVG axes (`dir="ltr"`) so tooltips and scales remain legible in Arabic RTL pages.

## Data Honesty Rule

`resources/js/pages/dashboard.tsx` displays only real authenticated user data (assigned role count, active permission count, current locale/direction, account status) and authorized quick actions — zero fabricated school business statistics.
