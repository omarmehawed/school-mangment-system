# Phase 12A — Learning Management Permissions Matrix

| Permission | School Admin | Principal | Academic Supervisor | Department Head | Teacher | Assistant Teacher | Student | Parent |
| --- | :---: | :---: | :---: | :---: | :---: | :---: | :---: | :---: |
| `learning_spaces.view` | ✅ | ✅ | ✅ | ✅ | ✅ (assigned) | ✅ (assigned) | — | — |
| `learning_spaces.manage` / `sync` | ✅ | — | — | — | — | — | — | — |
| `learning_content.author` | ✅ | — | ✅ | ✅ | ✅ (assigned subject+grade) | — | — | — |
| `learning_content.author_all` | ✅ | — | ✅ | ✅ | — | — | — | — |
| `learning_content.copy_year` | ✅ | — | ✅ | — | — | — | — | — |
| `learning_units.manage` | ✅ | — | ✅ | ✅ | ✅ (scoped) | — | — | — |
| `learning_lessons.view` / `manage` / `publish` | ✅ | view | ✅ | ✅ | ✅ (scoped) | view | — | — |
| `learning_resources.view` / `upload` / `manage` / `download` | ✅ | view+dl | view+up+dl | view+up+dl | ✅ | view+dl | dl | — |
| `questions.view` / `manage` | ✅ | — | ✅ | ✅ | ✅ | — | — | — |
| `homework.view` / `create` / `update` / `publish` / `close` / `archive` | ✅ | view | view | view | ✅ (scoped) | view | view | view |
| `homework.assign_multiple_classes` | ✅ | — | — | — | ✅ | — | — | — |
| `homework.mark_completion` | ✅ | — | — | — | ✅ | — | — | — |
| `homework.submit` | ✅ | — | — | — | — | — | ✅ (enrolled class) | — |
| `homework_submissions.view` / `review` / `grade` / `return` / `release` / `export` | ✅ | view | view | view | ✅ (scoped) | view | — | — |
| `learning_progress.view` / `view_class` / `view_student` | ✅ | ✅ | ✅ | view+class | ✅ (scoped) | view | — | — |
| `learning_reports.view` / `export` | ✅ | ✅ | ✅ | view | ✅ (scoped) | — | — | — |
| `learning_student.access` | ✅ | — | — | — | — | — | ✅ | — |
| `guardian_learning.access` | ✅ | — | — | — | — | — | — | ✅ (read-only) |
