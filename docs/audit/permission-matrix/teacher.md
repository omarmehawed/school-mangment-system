# Permission Matrix — `teacher`

**Entries:** 30 · **Roles:** 25

| Route Name | Method | URI | School Administrator | Principal | Vice Principal | Branch Manager | Academic Supervisor | Department Head | Teacher | Assistant Teacher | Floor Supervisor | Student Affairs Officer | Admission Officer | Examination Officer | Finance Manager | Accountant | Cashier | HR Manager | HR Officer | Librarian | Transportation Officer | Clinic Staff | Activity Coordinator | Inventory Officer | custom_other | Student | Parent | Notes |
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
| `teacher.attendance` | `GET` | `/teacher/attendance` | allow | 403 | 403 | 403 | 403 | 403 | scoped | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 |  |
| `teacher.calendar` | `GET` | `/teacher/calendar` | allow | 403 | 403 | 403 | 403 | 403 | scoped | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 |  |
| `teacher.classes` | `GET` | `/teacher/classes` | allow | 403 | 403 | 403 | 403 | 403 | scoped | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 |  |
| `teacher.dashboard` | `GET` | `/teacher` | allow | 403 | 403 | 403 | 403 | 403 | scoped | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 |  |
| `teacher.exam-timetable` | `GET` | `/teacher/exam-timetable` | allow | 403 | 403 | 403 | 403 | 403 | scoped | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 |  |
| `teacher.examinations` | `GET` | `/teacher/examinations` | allow | 403 | 403 | 403 | 403 | 403 | scoped | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 |  |
| `teacher.gradebook` | `GET` | `/teacher/gradebook` | allow | 403 | 403 | 403 | 403 | 403 | scoped | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 |  |
| `teacher.homework` | `GET` | `/teacher/homework` | allow | 403 | 403 | 403 | 403 | 403 | scoped | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 |  |
| `teacher.lessons` | `GET` | `/teacher/lessons` | allow | 403 | 403 | 403 | 403 | 403 | scoped | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 |  |
| `teacher.notes` | `GET` | `/teacher/notes` | allow | 403 | 403 | 403 | 403 | 403 | scoped | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 |  |
| `teacher.notes.destroy` | `DELETE` | `/teacher/notes/{teacherNote}` | allow | 403 | 403 | 403 | 403 | 403 | scoped | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 |  |
| `teacher.notes.store` | `POST` | `/teacher/notes` | allow | 403 | 403 | 403 | 403 | 403 | scoped | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 |  |
| `teacher.preferences.update` | `POST` | `/teacher/preferences` | allow | 403 | 403 | 403 | 403 | 403 | scoped | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 |  |
| `teacher.profile` | `GET` | `/teacher/profile` | allow | 403 | 403 | 403 | 403 | 403 | scoped | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 |  |
| `teacher.progress` | `GET` | `/teacher/progress` | allow | 403 | 403 | 403 | 403 | 403 | scoped | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 |  |
| `teacher.question-bank` | `GET` | `/teacher/question-bank` | allow | 403 | 403 | 403 | 403 | 403 | scoped | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 |  |
| `teacher.quizzes` | `GET` | `/teacher/quizzes` | allow | 403 | 403 | 403 | 403 | 403 | scoped | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 |  |
| `teacher.referrals.store` | `POST` | `/teacher/referrals` | allow | 403 | 403 | 403 | 403 | 403 | scoped | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 |  |
| `teacher.requests` | `GET` | `/teacher/requests` | allow | 403 | 403 | 403 | 403 | 403 | scoped | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 |  |
| `teacher.requests.attachments.download` | `GET` | `/teacher/requests/attachments/{attachment}/download` | allow | 403 | 403 | 403 | 403 | 403 | scoped | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 |  |
| `teacher.requests.cancel` | `POST` | `/teacher/requests/{teacherRequest}/cancel` | allow | 403 | 403 | 403 | 403 | 403 | scoped | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 |  |
| `teacher.requests.store` | `POST` | `/teacher/requests` | allow | 403 | 403 | 403 | 403 | 403 | scoped | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 |  |
| `teacher.resources` | `GET` | `/teacher/resources` | allow | 403 | 403 | 403 | 403 | 403 | scoped | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 |  |
| `teacher.schedule` | `GET` | `/teacher/schedule` | allow | 403 | 403 | 403 | 403 | 403 | scoped | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 |  |
| `teacher.students` | `GET` | `/teacher/students` | allow | 403 | 403 | 403 | 403 | 403 | scoped | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 |  |
| `teacher.students.show` | `GET` | `/teacher/students/{student}` | allow | 403 | 403 | 403 | 403 | 403 | scoped | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 |  |
| `teacher.subjects` | `GET` | `/teacher/subjects` | allow | 403 | 403 | 403 | 403 | 403 | scoped | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 |  |
| `teacher.tasks.destroy` | `DELETE` | `/teacher/tasks/{teacherTask}` | allow | 403 | 403 | 403 | 403 | 403 | scoped | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 |  |
| `teacher.tasks.store` | `POST` | `/teacher/tasks` | allow | 403 | 403 | 403 | 403 | 403 | scoped | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 |  |
| `teacher.tasks.update` | `PATCH` | `/teacher/tasks/{teacherTask}` | allow | 403 | 403 | 403 | 403 | 403 | scoped | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 | 403 |  |
