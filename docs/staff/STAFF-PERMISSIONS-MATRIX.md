# STAFF MODULE PERMISSIONS MATRIX

| Permission | English | Arabic | Default Roles |
|---|---|---|---|
| `staff.view` | View Staff Directory | عرض دليل الموظفين | School Admin, Principal, Branch Manager (branch), Dept Head (dept), HR Manager, HR Officer |
| `staff.create` / `staff.update` | Create / Update Staff | إنشاء / تعديل ملفات الموظفين | School Admin, Branch Manager (branch), HR Manager, HR Officer |
| `staff.archive` / `staff.change_status` | Archive / Change Status | أرشفة / تغيير حالة الموظفين | School Admin, HR Manager, Branch Manager (`change_status`) |
| `staff.view_sensitive` | View Sensitive Data | عرض بيانات الموظفين الحساسة | School Admin, HR Manager |
| `staff.link_account` | Link / Create Accounts | ربط أو إنشاء حسابات المستخدمين | School Admin, HR Manager |
| `teachers.view` / `teachers.update` | View / Update Teachers | عرض / تعديل بيانات المعلمين | School Admin, Principal/Branch/Dept (view), HR Manager & Branch Manager (update) |
| `teaching_assignments.{view,create,update}` | Manage Teaching Assignments | إدارة إسناد المواد الدراسية | School Admin, Branch Manager, Department Head, Principal (view) |
| `teaching_assignments.override_subject_rule` | Override Teachable Subject | تجاوز شرط تخصص المادة الدراسية | School Admin |
| `class_teachers.manage` | Manage Class Teachers | إدارة رواد الفصول | School Admin, Branch Manager |
| `floor_supervisors.{view,manage}` | Floor Supervisor Assignments | تعيينات مشرفي الأدوار | School Admin, Branch Manager, Principal (view), Floor Supervisor (view) |
| `staff_contracts.{view,manage}` | Staff Contracts | عقود الموظفين | School Admin, HR Manager, HR Officer, Principal/Branch (view) |
| `staff_documents.{view,manage,download}` | Staff Documents | مستندات الموظفين | School Admin, HR Manager, HR Officer, Branch Manager (view/download) |
| `leave_types.manage` / `leave_balances.manage` | Leave Types & Balances | أنواع وأرصدة الإجازات | School Admin, HR Manager, HR Officer (balances) |
| `leave_requests.{view,approve}` | View / Approve Leave | عرض / اعتماد طلبات الإجازات | School Admin, Principal, Branch Manager, Department Head, HR Manager, HR Officer (view) |
| `leave_requests.create_own` / `staff_self_service.access` | Staff Self-Service | الخدمة الذاتية وطلبات الإجازة الشخصية | School Admin, HR, Branch Manager, Dept Head, Teacher, Assistant Teacher, Floor Supervisor |
