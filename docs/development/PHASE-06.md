# PHASE 06 — Academic Structure Management

**Project:** School Management System & LMS  
**Module:** `App\Modules\Academic` (`app/Modules/Academic/`)  
**Status:** COMPLETE  
**Completed:** 2026-12-21

---

## 1. Phase Objective

Establish the school's complete, configurable academic structure foundation — Educational Stages, Grade Levels, Branch Academic Availability, Academic Departments, Subject Categories, Subjects, Subject Offerings, Curricula, Curriculum Versions, Curriculum Units, Learning Objectives, Teaching Plans, Academic Classes/Sections (with Bulk Generation & Previous-Year Structure Copy), and Physical Classrooms — without hardcoding any country's educational model.

## 2. Architecture Decisions

- **Modular Monolith:** Isolated inside `app/Modules/Academic/` and registered via `AcademicServiceProvider` in `bootstrap/providers.php`.
- **Single-School Independence:** Reuses Phase 05 `Branch` and `AcademicYear` tables without duplicating them and without multi-tenancy.
- **Historical Preservation:** Foreign keys use `restrictOnDelete` on stages, grades, subjects, offerings, curricula, versions, units, and classes so referenced academic history cannot be destructively deleted.

## 3. Domain Terminology

- **Educational Stage:** Broad school level (configurable per school).
- **Grade Level:** Specific grade belonging to one Educational Stage.
- **Academic Class / Section (`school_classes`):** Student group belonging to one Academic Year, one Branch, and one Grade Level — **never** a physical room.
- **Classroom (`classrooms`):** Physical room/lab/facility belonging to a Branch — completely independent from Academic Classes.
- **Subject (not Course):** Reusable academic subject linked optionally to an Academic Department and Subject Category.
- **Subject Offering:** Availability of a Subject for a specific Academic Year + Branch + Grade Level.
- **Curriculum / Curriculum Version / Unit / Learning Objective:** Versioned educational framework separate from LMS lesson delivery.
- **Teaching Plan:** Annual distribution of Curriculum Units for a Subject Offering.

## 4. Database Entities & Relationships (3 Migrations · 15 Tables)

| Migration | Tables | Key Constraints |
|---|---|---|
| `2026_12_21_010500_create_academic_stages_grades_branches_tables.php` | `educational_stages`, `grade_levels`, `branch_grade_levels`, `academic_departments`, `subject_categories` | Unique codes, `restrictOnDelete` FKs, unique `(branch_id, grade_level_id)` |
| `2026_12_21_010501_create_subjects_offerings_curricula_tables.php` | `subjects`, `subject_offerings`, `curricula`, `curriculum_versions`, `curriculum_units`, `curriculum_learning_objectives` | Unique `(academic_year_id, branch_id, grade_level_id, subject_id)`, unique `(curriculum_id, version_number)`, unique `(curriculum_version_id, code)` |
| `2026_12_21_010502_create_teaching_plans_classes_classrooms_tables.php` | `teaching_plans`, `teaching_plan_items`, `school_classes`, `classrooms` | Unique `(academic_year_id, branch_id, code)` on `school_classes`, unique `(branch_id, code)` on `classrooms` |

## 5. Business & Validation Rules

- Branch-grade availability (`branch_grade_levels.is_available = true`) is enforced via `AcademicIntegrityService::assertGradeAvailableAtBranch()` before creating any Subject Offering or Academic Class (`GRADE_UNAVAILABLE_AT_BRANCH`).
- Duplicate Subject Offerings (`DUPLICATE_SUBJECT_OFFERING`) and duplicate Academic Classes (`DUPLICATE_ACADEMIC_CLASS`) are blocked.
- Referenced Educational Stages (`STAGE_REFERENCED`) and Grade Levels (`GRADE_LEVEL_REFERENCED`) cannot be deleted; administrators archive them instead.
- Conflicting active Curriculum Versions for the same curriculum + academic year scope are rejected (`CONFLICTING_ACTIVE_VERSION`).
- Teaching Plans validate that the Curriculum Version matches the Subject Offering's subject and grade level (`CURRICULUM_OFFERING_MISMATCH`) and that every Teaching Plan Item's unit belongs to that Curriculum Version (`UNIT_VERSION_MISMATCH`).
- Capacity on Grade Levels, Academic Classes, and Physical Classrooms must be a positive integer (`min:1`).

## 6. Branch Academic Structure & Subject Offerings

Branches independently toggle available Grade Levels via `/academic/branch-structure`. Subject Offerings (`/academic/subject-offerings`) link `(academic_year_id, branch_id, grade_level_id, subject_id)` with `required`, `elective`, or `optional` offering types.

## 7. Curriculum Versioning & Teaching Plans

Curricula support multiple immutable historical `CurriculumVersion` releases (`draft`, `active`, `retired`, `archived`), each containing ordered `CurriculumUnit` records and nested `CurriculumLearningObjective` records. `TeachingPlan` and `TeachingPlanItem` distribute those units across planned start/end dates for a specific Subject Offering.

## 8. Academic Class Lifecycle & Classroom Management

- **Academic Classes (`/academic/classes`):** Supports single creation, **Bulk Class Generation** with JSON preview (`POST /academic/classes/bulk/preview`) and duplicate-safe transactional creation (`POST /academic/classes/bulk`), and **Previous-Year Structure Copy** (`POST /academic/classes/copy-year`) copying ONLY grade/section/code/capacity (zero students, enrollments, grades, or operational records).
- **Physical Classrooms (`/academic/classrooms`):** Managed per branch with building, floor, room number, room type (`standard`, `computer_lab`, `science_lab`, `laboratory`, `art_room`, `sports_hall`, `auditorium`, `other`), facilities, and positive capacity.

## 9. Permissions & Routes

38 granular permissions registered in `PermissionCatalog` (`educational_stages.*`, `grade_levels.*`, `academic_departments.*`, `subject_offerings.*`, `curricula.*`, `curriculum_versions.*`, `teaching_plans.*`, `academic_classes.*`, `classrooms.*` alongside existing `subjects.*`) and synced to `School Administrator` (total: 176 permissions). All routes under `/academic/*` are protected by `auth`, `verified`, and Spatie `permission:*` middleware.

## 10. Verification & Testing Instructions

```bash
php artisan migrate
php artisan db:seed --class=RolesAndPermissionsSeeder
npm run types:check && npm run build
composer lint:check && composer types:check && php artisan test
```

## 11. Known Limitations & Future Integration Points

- **Phase 07 (Staff & Teachers):** Will link academic department heads and teacher-to-subject / teacher-to-class assignments to `academic_departments`, `subjects`, and `school_classes`.
- **Phase 08 (Student Management & Enrollment):** Will validate enrollments against `school_classes.capacity` and prevent lowering capacity below active enrollment counts.
- **Phase 10 (Timetable):** Will schedule periods across `subject_offerings`, `school_classes`, and `classrooms` with room conflict detection.
- **Phase 12 (LMS & Homework):** Will attach lessons, resources, and homework to `curriculum_units` and `curriculum_learning_objectives`.
