# Query Budget Baselines (T-PERF)

**Date:** 2026-12-27 · **Dataset:** MySQL 8.4 (`5,000` students, `5,000` financial accounts, `50,000` charges, `3`-child parent family, `20` exam timetable entries).

| Surface | Baseline Queries | Guardrail Budget | Measured Wall Time (ms) |
|---|---:|---:|---:|
| Student Directory | 63 | < 75 | 413.3 |
| Finance Dashboard | 37 | < 45 | 105.9 |
| Bulk Billing Hub | 73 | < 85 | 1936.3 |
| Parent Portal (3 children) | 64 | < 75 | 115.6 |
| Finance Reports | 24 | < 35 | 71.5 |
| Exam Timetables | 36 | < 45 | 116.1 |
