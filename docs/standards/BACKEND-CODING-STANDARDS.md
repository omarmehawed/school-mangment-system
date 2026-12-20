# Backend Coding Standards

**Project:** School Management System & LMS  
**Runtime:** PHP 8.5 · Laravel 13 · Larastan Level 7 · Laravel Pint

---

## 1. Strictness & Static Analysis

- Declare `declare(strict_types=1);` in all new application classes under `app/Modules/` and `app/Shared/`.
- Every new or modified PHP file must pass:
  - `composer lint:check` (Laravel Pint)
  - `composer types:check` (Larastan / PHPStan Level 7)
  - `php artisan test` (Pest)
- Use explicit parameter types, return types, readonly properties where appropriate, and PHPDoc generics (`@param array<string, mixed>`, `@return list<T>`) for collections/arrays.

---

## 2. Naming Conventions

| Artifact | Convention | Example |
|---|---|---|
| Classes / Enums / Interfaces | `PascalCase` | `SystemHealthService`, `Locale`, `HealthChecker` |
| Methods / Variables | `camelCase` | `checkPrivateStorage()`, `$probePath` |
| Constants | `UPPER_SNAKE_CASE` | `DISK_PRIVATE`, `STATUS_PASS` |
| Controllers | Singular/plural resource + `Controller` | `ProfileController`, future `StudentController` |
| Form Requests | `<Verb><Resource>Request` | `ProfileUpdateRequest`, future `StoreHomeworkRequest` |
| Actions | `<Verb><Entity>Action` | Future `CreateStudentAction`, `PromoteStudentAction`, `PublishHomeworkAction`, `CreateParentSummonsAction` |
| Services | `<Domain>Service` | `SystemHealthService` |
| Events | Past-tense domain fact | Future `StudentEnrolled`, `HomeworkPublished` |
| Listeners | Imperative reaction | Future `SendParentSummonsNotification` |
| Jobs | Imperative task + `Job` | `VerifyQueueConnectivityJob` |
| Policies | `<Model>Policy` | Future `StudentPolicy`, `SubjectPolicy` |
| Database Tables | `plural_snake_case` | `users`, future `students`, `subjects`, `student_class_cards` |
| Database Columns | `singular_snake_case` | `created_at`, `academic_year_id` |

### Approved Domain Terminology
Always use: **Subject** (not Course), **Homework** (not Assignment), **FloorSupervisor** (مشرف الدور), **ParentSummons** (استدعاء ولي الأمر), **StudentClassCard** (بطاقة الفصل).

---

## 3. Controllers, Actions & Services

- **Controllers:** Thin HTTP coordinators only — receive request, validate via Form Request, delegate to an Action or Service, return Inertia/Redirect/JSON response.
- **Actions:** Single-responsibility use cases (`execute(...)` or `__invoke(...)`). Preferred for discrete write operations.
- **Services:** Cohesive domain/infrastructure capabilities shared across multiple use cases or bound behind Contracts via Laravel's Service Container (never "dumping ground" utility classes).
- **Form Requests:** Mandatory for all non-trivial input validation; keep validation rules separate from persistence and domain logic.

---

## 4. Database Transactions

`DB::transaction(...)` is **mandatory** for any operation that mutates multiple related records or enforces financial/academic integrity, including:
- Multi-record student enrollment and class assignment
- Student promotion across academic years
- Payment recording, installment updates, and financial reconciliation
- Examination grade approval and transcript finalization

---

## 5. Documentation & Comments

- Prefer self-documenting names and types over redundant comments.
- Document **why** (invariants, business rules, transaction boundaries, security constraints), not **what** the syntax already says.
