# School Management System & LMS

Enterprise School Management System and Learning Management Platform built natively on Ubuntu Linux with **Laravel 13**, **React 19**, **TypeScript**, **Inertia.js 3**, **Tailwind CSS 4**, and **shadcn/ui**.

> **Note:** This project uses a **100% native Ubuntu local development environment**. Docker and Laravel Sail are intentionally excluded.

## Technology Stack

- **Backend:** Laravel 13 (`13.48.0`), PHP 8.5 (`8.5.4`), Composer 2.x (`2.9.5`)
- **Frontend:** React 19 (`19.3.1`), TypeScript (`5.9.3`), Inertia.js 3 (`3.12.0`), Tailwind CSS 4 (`4.3.5`), shadcn/ui, Vite
- **Database:** MySQL 8.4 LTS (native `mysql.service`, `127.0.0.1:3306`)
- **Cache / Sessions / Queues:** Redis 8.x (`8.0.5`, native `redis-server.service`, `127.0.0.1:6379`)
- **Local Mail Testing:** Mailpit (`v1.35.1`, native user `mailpit.service`, SMTP `127.0.0.1:1025`, Web UI `http://127.0.0.1:8025/`)

## Quick Start (Native Ubuntu)

1. Verify native environment, services, and application health:
   ```bash
   ./scripts/check-environment.sh
   ./scripts/check-services.sh
   ./scripts/check-database.sh
   php artisan app:health-check
   ```
2. Install dependencies (if setting up a fresh clone):
   ```bash
   composer install
   npm install
   cp .env.example .env
   php artisan key:generate
   ```
3. Run the development servers:
   ```bash
   # Terminal 1 — Laravel
   php artisan serve --host=127.0.0.1 --port=8000

   # Terminal 2 — Vite
   npm run dev

   # Terminal 3 — Laravel Horizon (optional local queue worker)
   php artisan horizon
   ```
4. Run code quality & build checks:
   ```bash
   composer lint:check
   composer types:check
   php artisan test
   npm run types:check
   npm run build
   ```

## Documentation

### Development Phases
- [Phase 01.01 — Native Local Development Environment Setup](docs/development/PHASE-01-01.md)
- [Phase 01.02 — Laravel Application Creation & React Starter Kit](docs/development/PHASE-01-02.md)
- [Phase 02 — Backend Architecture & Core Foundation](docs/development/PHASE-02-COMPLETION.md)
- [Phase 03 — Authentication, Users, Roles & Permissions](docs/development/PHASE-03-COMPLETION.md)
- [Phase 04 — Frontend Foundation & Application Layout](docs/development/PHASE-04-COMPLETION.md)
- [Phase 05 — School Setup & Configuration](docs/development/PHASE-05-COMPLETION.md)
- [Phase 06 — Academic Structure Management](docs/development/PHASE-06.md) ([Audit](docs/development/PHASE-06-01-AUDIT.md))
- [Phase 07 — Staff & Teacher Management](docs/development/PHASE-07-COMPLETION.md)
- [Phase 11 — Attendance & Floor Supervision](docs/development/PHASE-11-COMPLETION.md) ([Audit](docs/attendance/PHASE-11-INITIAL-AUDIT.md))
- [Phase 12A — Learning Management (Stage 12A)](docs/development/PHASE-12A-COMPLETION.md) ([Audit](docs/learning/PHASE-12-INITIAL-AUDIT.md) · [Score Summary Contract](docs/learning/HOMEWORK-SCORE-SUMMARY-CONTRACT.md) · [Permissions Matrix](docs/learning/LEARNING-PERMISSIONS-MATRIX.md))
- [Phase 13A — Examinations & Control (Stage 13A)](docs/examinations/PHASE-13A-INITIAL-AUDIT.md) ([State Machines](docs/examinations/STATE-MACHINES.md) · [Question Bank & Papers](docs/examinations/QUESTION-BANK-AND-PAPERS.md) · [Committees & Allocation](docs/examinations/COMMITTEES-AND-ALLOCATION.md) · [Grading, Moderation & Phase 14 Contract](docs/examinations/GRADING-MODERATION-AND-CONTRACT.md) · [Permissions Matrix](docs/examinations/EXAMINATIONS-PERMISSIONS-MATRIX.md))
- [Phase 14 — Grades, Results & Student Promotion (Stage 14)](docs/results/PHASE-14-INITIAL-AUDIT.md) ([Calculation & Promotion](docs/results/CALCULATION-AND-PROMOTION.md) · [Report Cards & QR Verification](docs/results/REPORT-CARDS-AND-VERIFICATION.md) · [Permissions Matrix](docs/results/RESULTS-PERMISSIONS-MATRIX.md))
- [Phase 15 — Student & Parent Portals (Stage 15)](docs/portals/STUDENT-AND-PARENT-PORTALS.md) ([Permissions Matrix](docs/portals/PORTALS-PERMISSIONS-MATRIX.md))
- [Phase 17 — Finance Core & Billing (Optional Module)](docs/finance/FINANCIAL-ARCHITECTURE-DECISIONS.md) ([Audit](docs/finance/FINANCE-AUDIT.md) · [ERD](docs/finance/FINANCE-ERD-PROPOSAL.md) · [Payment Flows](docs/finance/PAYMENT-FLOW-SPEC.md))
- [Phase 23 — Teacher Portal](docs/development/PHASE-23-TEACHER-PORTAL.md)
- [Master System Audit & Requirements Traceability Matrix (Batches 1–5)](docs/audit/MASTER-SYSTEM-AUDIT-AND-TRACEABILITY.md)

### School Setup & Configuration (Phase 05)
- [School Setup Initial Audit](docs/school-setup/PHASE-05-INITIAL-AUDIT.md)
- [School Setup Database Architecture](docs/architecture/SCHOOL-SETUP-DATABASE-ARCHITECTURE.md)
- [School Profile](docs/school-setup/SCHOOL-PROFILE-SPECIFICATION.md) · [Branding](docs/school-setup/SCHOOL-BRANDING-SPECIFICATION.md) · [Branches](docs/school-setup/BRANCH-MANAGEMENT.md) · [Departments](docs/school-setup/DEPARTMENT-MANAGEMENT.md)
- [Localization](docs/school-setup/LOCALIZATION-SETTINGS.md) · [Academic Years](docs/school-setup/ACADEMIC-YEAR-MANAGEMENT.md) · [Academic Terms](docs/school-setup/ACADEMIC-TERMS-MANAGEMENT.md) · [Calendar](docs/school-setup/SCHOOL-CALENDAR.md) · [Schedule](docs/school-setup/SCHOOL-SCHEDULE.md)
- [Grading](docs/school-setup/GRADING-CONFIGURATION.md) · [Attendance Policies](docs/school-setup/ATTENDANCE-POLICIES.md) · [Modules](docs/school-setup/MODULE-CONFIGURATION.md) · [Setup Wizard](docs/school-setup/SETUP-WIZARD.md)

### Frontend Architecture & Design System (Phase 04)
- [Frontend Audit](docs/frontend/PHASE-04-FRONTEND-AUDIT.md)
- [Frontend Architecture](docs/frontend/FRONTEND-ARCHITECTURE.md)
- [Design System & Tokens](docs/frontend/DESIGN-SYSTEM.md)
- [Bilingual & RTL/LTR Guide](docs/frontend/BILINGUAL-RTL-LTR.md)
- [Navigation Architecture](docs/frontend/NAVIGATION-ARCHITECTURE.md)
- [Role-Based Layouts](docs/frontend/LAYOUT-ARCHITECTURE.md)
- [UI Component Library](docs/frontend/UI-COMPONENT-LIBRARY.md)
- [Form Standards](docs/frontend/FORM-STANDARDS.md)
- [Data Table Standards](docs/frontend/DATA-TABLE-STANDARDS.md)
- [Dashboard Foundation](docs/frontend/DASHBOARD-FOUNDATION.md)
- [Notification UI](docs/frontend/NOTIFICATION-UI.md)
- [Accessibility & Responsive Design](docs/frontend/ACCESSIBILITY-AND-RESPONSIVE.md)

### Initial Setup Commands (Phase 03)
```bash
# Run additive migrations & idempotent role/permission seeder
php artisan migrate
php artisan db:seed --class=RolesAndPermissionsSeeder

# Create the initial School Administrator account (CLI only)
php artisan school:admin:create
```

### Authentication, Authorization & User Management
- [Authentication Audit](docs/authentication/PHASE-03-AUTHENTICATION-AUDIT.md)
- [Authentication Architecture](docs/authentication/AUTHENTICATION-ARCHITECTURE.md)
- [User Account Architecture](docs/authentication/USER-ACCOUNT-ARCHITECTURE.md)
- [Authentication Security](docs/authentication/AUTHENTICATION-SECURITY.md)
- [Role Catalog (24 Roles)](docs/authorization/ROLE-CATALOG.md)
- [Permission Catalog (109 Permissions)](docs/authorization/PERMISSION-CATALOG.md)
- [Authorization Matrix](docs/authorization/AUTHORIZATION-MATRIX.md)
- [Branch Authorization Architecture](docs/authorization/BRANCH-AUTHORIZATION.md)
- [User Management Specification](docs/user-management/USER-MANAGEMENT-SPECIFICATION.md)

### Architecture & Standards
- [Initial Project Audit](docs/architecture/PHASE-02-INITIAL-AUDIT.md)
- [Backend Architecture (Modular Monolith)](docs/architecture/BACKEND-ARCHITECTURE.md)
- [Modular Structure](docs/architecture/MODULAR-STRUCTURE.md)
- [Routing Architecture](docs/architecture/ROUTING-ARCHITECTURE.md)
- [Cache, Queue, Horizon, Storage & Mailpit](docs/architecture/CACHE-QUEUE-STORAGE.md)
- [Backend Coding Standards](docs/standards/BACKEND-CODING-STANDARDS.md)
- [Database Standards](docs/standards/DATABASE-STANDARDS.md)
- [Configuration Standards](docs/standards/CONFIGURATION-STANDARDS.md)
- [Error Handling & Logging](docs/standards/ERROR-HANDLING-AND-LOGGING.md)
- [Events & Jobs Standards](docs/standards/EVENTS-AND-JOBS-STANDARDS.md)
- [Testing Standards](docs/standards/TESTING-STANDARDS.md)
# school-mangment-system
