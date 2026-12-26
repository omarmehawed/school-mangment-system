# Instructions

- Following Playwright test failed.
- Explain why, be concise, respect Playwright best practices.
- Provide a snippet of code with the fix, if possible.

# Test info

- Name: smoke.spec.ts >> School LMS Hardening E2E Smoke Suite (Isolated E2E DB, All Main Roles, EN/LTR + AR/RTL, Desktop + Mobile) >> Teacher opens main module pages and toggles EN (LTR) / AR (RTL)
- Location: tests/e2e/smoke.spec.ts:89:9

# Error details

```
Error: Teacher GET /learning/quizzes

expect(received).toBe(expected) // Object.is equality

Expected: 200
Received: 500
```

# Page snapshot

```yaml
- generic [ref=f11e2]:
  - generic [ref=f11e4]:
    - generic [ref=f11e5]: Internal Server Error
    - button "Copy as Markdown" [ref=f11e11] [cursor=pointer]
  - generic [ref=f11e18]:
    - generic [ref=f11e19]:
      - heading "Illuminate\\Database\\QueryException" [level=1] [ref=f11e20]
      - generic [ref=f11e21]: vendor/laravel/framework/src/Illuminate/Database/Connection.php:866
      - paragraph [ref=f11e23]: "SQLSTATE[42S22]: Column not found: 1054 Unknown column 'name' in 'field list' (Connection: mysql, Host: 127.0.0.1, Port: 3306, Database: school_management_e2e, SQL: select `id`, `name`, `is_current` from `academic_years` order by `is_current` desc, `id` desc)"
    - generic [ref=f11e24]:
      - generic [ref=f11e25]:
        - generic [ref=f11e26]:
          - generic [ref=f11e27]: LARAVEL
          - generic [ref=f11e28]: 13.48.0
        - generic [ref=f11e29]:
          - generic [ref=f11e30]: PHP
          - generic [ref=f11e31]: 8.5.4
      - generic [ref=f11e32]: UNHANDLED
      - generic [ref=f11e36]: CODE 42S22
    - generic [ref=f11e38]:
      - generic [ref=f11e39]: "500"
      - generic [ref=f11e43]: GET
      - generic [ref=f11e47]: http://127.0.0.1:8099/learning/quizzes
      - button [ref=f11e48] [cursor=pointer]
  - generic [ref=f11e53]:
    - generic [ref=f11e54]:
      - generic [ref=f11e55]:
        - heading "Exception trace" [level=3] [ref=f11e60]
        - link "1 previous exception" [ref=f11e61] [cursor=pointer]:
          - /url: "#previous-exceptions"
      - generic [ref=f11e62]:
        - generic [ref=f11e64] [cursor=pointer]:
          - generic [ref=f11e69]: 7 vendor frames
          - button [ref=f11e70]
        - generic [ref=f11e75]:
          - generic [ref=f11e76] [cursor=pointer]:
            - generic [ref=f11e79]:
              - code [ref=f11e83]:
                - generic [ref=f11e84]: Illuminate\Database\Eloquent\Builder->get()
              - generic [ref=f11e85]: app/Modules/Learning/Http/Controllers/LmsQuizController.php:120
            - button [ref=f11e88]
          - code [ref=f11e97]:
            - generic [ref=f11e98]: 115 'status' => $status,
            - generic [ref=f11e99]: "116 'subject_id' => $subjectId > 0 ? $subjectId : null,"
            - generic [ref=f11e100]: 117 ],
            - generic [ref=f11e101]: 118 'lookups' => [
            - generic [ref=f11e102]: 119 'subjects' => Subject::query()->orderBy('name_en')->get(['id', 'name_en', 'name_ar']),
            - generic [ref=f11e103]: 120 'academic_years' => AcademicYear::query()->orderByDesc('is_current')->orderByDesc('id')->get(['id', 'name', 'is_current']),
            - generic [ref=f11e104]: 121 'branches' => Branch::query()->orderBy('name_en')->get(['id', 'name_en', 'name_ar']),
            - generic [ref=f11e105]: 122 'school_classes' => SchoolClass::query()->orderBy('name_en')->get(['id', 'name_en', 'name_ar', 'branch_id']),
            - generic [ref=f11e106]: "123 'statuses' => array_map(static fn (QuizStatus $s): string => $s->value, QuizStatus::cases()),"
            - generic [ref=f11e107]: "124 'warning_actions' => array_map(static fn (WarningAction $a): string => $a->value, WarningAction::cases()),"
            - generic [ref=f11e108]: 125 ],
            - generic [ref=f11e109]: 126 ]);
            - generic [ref=f11e110]: "127 }"
            - generic [ref=f11e111]: "128"
            - generic [ref=f11e112]: "129 public function show(Request $request, LmsQuiz $quiz): Response"
            - generic [ref=f11e113]: "130 {"
            - generic [ref=f11e114]: 131 /** @var User $user */
            - generic [ref=f11e115]: "132"
        - generic [ref=f11e117] [cursor=pointer]:
          - generic [ref=f11e122]: 11 vendor frames
          - button [ref=f11e123]
        - generic [ref=f11e129] [cursor=pointer]:
          - generic [ref=f11e132]:
            - code [ref=f11e136]:
              - generic [ref=f11e137]: "Illuminate\\Pipeline\\Pipeline->{closure:{closure:Illuminate\\Pipeline\\Pipeline::carry():195}:196}()"
            - generic [ref=f11e138]: app/Http/Middleware/HandleAppearance.php:21
          - button [ref=f11e141]
        - generic [ref=f11e147] [cursor=pointer]:
          - generic [ref=f11e152]: 1 vendor frame
          - button [ref=f11e153]
        - generic [ref=f11e159] [cursor=pointer]:
          - generic [ref=f11e162]:
            - code [ref=f11e166]:
              - generic [ref=f11e167]: "Illuminate\\Pipeline\\Pipeline->{closure:{closure:Illuminate\\Pipeline\\Pipeline::carry():195}:196}()"
            - generic [ref=f11e168]: app/Modules/Auth/Http/Middleware/EnsurePasswordChanged.php:18
          - button [ref=f11e171]
        - generic [ref=f11e177] [cursor=pointer]:
          - generic [ref=f11e182]: 1 vendor frame
          - button [ref=f11e183]
        - generic [ref=f11e189] [cursor=pointer]:
          - generic [ref=f11e192]:
            - code [ref=f11e196]:
              - generic [ref=f11e197]: "Illuminate\\Pipeline\\Pipeline->{closure:{closure:Illuminate\\Pipeline\\Pipeline::carry():195}:196}()"
            - generic [ref=f11e198]: app/Modules/Auth/Http/Middleware/EnsureAccountIsActive.php:20
          - button [ref=f11e201]
        - generic [ref=f11e207] [cursor=pointer]:
          - generic [ref=f11e212]: 1 vendor frame
          - button [ref=f11e213]
        - generic [ref=f11e219] [cursor=pointer]:
          - generic [ref=f11e222]:
            - code [ref=f11e226]:
              - generic [ref=f11e227]: "Illuminate\\Pipeline\\Pipeline->{closure:{closure:Illuminate\\Pipeline\\Pipeline::carry():195}:196}()"
            - generic [ref=f11e228]: app/Modules/Auth/Http/Middleware/ApplyUserLocale.php:26
          - button [ref=f11e231]
        - generic [ref=f11e237] [cursor=pointer]:
          - generic [ref=f11e242]: 49 vendor frames
          - button [ref=f11e243]
        - generic [ref=f11e249] [cursor=pointer]:
          - generic [ref=f11e252]:
            - code [ref=f11e256]:
              - generic [ref=f11e257]: Illuminate\Foundation\Application->handleRequest()
            - generic [ref=f11e258]: public/index.php:20
          - button [ref=f11e261]
        - generic [ref=f11e267] [cursor=pointer]:
          - generic [ref=f11e272]: 1 vendor frame
          - button [ref=f11e273]
    - generic [ref=f11e278]:
      - heading "Previous exception" [level=3] [ref=f11e284]
      - generic [ref=f11e288] [cursor=pointer]:
        - generic [ref=f11e289]:
          - heading "PDOException" [level=4] [ref=f11e290]
          - paragraph [ref=f11e291]: "SQLSTATE[42S22]: Column not found: 1054 Unknown column 'name' in 'field list'"
        - button [ref=f11e292]
    - generic [ref=f11e297]:
      - generic [ref=f11e298]:
        - heading "Queries" [level=3] [ref=f11e303]
        - generic [ref=f11e304]: 1-10 of 31
      - generic [ref=f11e306]:
        - generic [ref=f11e307]:
          - generic [ref=f11e308]:
            - generic [ref=f11e309]: mysql
            - code [ref=f11e316]:
              - generic [ref=f11e317]: "select * from `users` where `id` = 2 limit 1"
          - generic [ref=f11e318]: 1.18ms
        - generic [ref=f11e319]:
          - generic [ref=f11e320]:
            - generic [ref=f11e321]: mysql
            - code [ref=f11e328]:
              - generic [ref=f11e329]: "select exists (select 1 from information_schema.tables where table_schema = schema() and table_name = 'school_profiles' and table_type in ('BASE TABLE', 'SYSTEM VERSIONED')) as `exists`"
          - generic [ref=f11e330]: 0.57ms
        - generic [ref=f11e331]:
          - generic [ref=f11e332]:
            - generic [ref=f11e333]: mysql
            - code [ref=f11e340]:
              - generic [ref=f11e341]: "select * from `school_profiles` limit 1"
          - generic [ref=f11e342]: 0.39ms
        - generic [ref=f11e343]:
          - generic [ref=f11e344]:
            - generic [ref=f11e345]: mysql
            - code [ref=f11e352]:
              - generic [ref=f11e353]: "select * from `school_branding` where `school_branding`.`school_profile_id` in (1)"
          - generic [ref=f11e354]: 0.31ms
        - generic [ref=f11e355]:
          - generic [ref=f11e356]:
            - generic [ref=f11e357]: mysql
            - code [ref=f11e364]:
              - generic [ref=f11e365]: "select * from `school_localization_settings` where `school_localization_settings`.`school_profile_id` in (1)"
          - generic [ref=f11e366]: 0.3ms
        - generic [ref=f11e367]:
          - generic [ref=f11e368]:
            - generic [ref=f11e369]: mysql
            - code [ref=f11e376]:
              - generic [ref=f11e377]: "select * from `branches` where `branches`.`school_profile_id` in (1) and `status` = 'active'"
          - generic [ref=f11e378]: 0.39ms
        - generic [ref=f11e379]:
          - generic [ref=f11e380]:
            - generic [ref=f11e381]: mysql
            - code [ref=f11e388]:
              - generic [ref=f11e389]: "select exists (select 1 from information_schema.tables where table_schema = schema() and table_name = 'school_module_settings' and table_type in ('BASE TABLE', 'SYSTEM VERSIONED')) as `exists`"
          - generic [ref=f11e390]: 0.39ms
        - generic [ref=f11e391]:
          - generic [ref=f11e392]:
            - generic [ref=f11e393]: mysql
            - code [ref=f11e400]:
              - generic [ref=f11e401]: "select exists(select * from `school_module_settings`) as `exists`"
          - generic [ref=f11e402]: 0.25ms
        - generic [ref=f11e403]:
          - generic [ref=f11e404]:
            - generic [ref=f11e405]: mysql
            - code [ref=f11e412]:
              - generic [ref=f11e413]: "select exists (select 1 from information_schema.tables where table_schema = schema() and table_name = 'academic_years' and table_type in ('BASE TABLE', 'SYSTEM VERSIONED')) as `exists`"
          - generic [ref=f11e414]: 0.34ms
        - generic [ref=f11e415]:
          - generic [ref=f11e416]:
            - generic [ref=f11e417]: mysql
            - code [ref=f11e424]:
              - generic [ref=f11e425]: "select exists (select 1 from information_schema.tables where table_schema = schema() and table_name = 'academic_years' and table_type in ('BASE TABLE', 'SYSTEM VERSIONED')) as `exists`"
          - generic [ref=f11e426]: 0.31ms
      - generic [ref=f11e427]:
        - button [disabled] [ref=f11e428]
        - button [disabled] [ref=f11e432]
        - button "1" [ref=f11e436] [cursor=pointer]
        - button "2" [ref=f11e438] [cursor=pointer]
        - button "3" [ref=f11e440] [cursor=pointer]
        - button "4" [ref=f11e442] [cursor=pointer]
        - button [ref=f11e443] [cursor=pointer]
        - button [ref=f11e446] [cursor=pointer]
  - generic [ref=f11e451]:
    - generic [ref=f11e452]:
      - heading "Headers" [level=2] [ref=f11e453]
      - generic [ref=f11e454]:
        - generic [ref=f11e455]:
          - generic [ref=f11e456]: host
          - generic [ref=f11e458]: 127.0.0.1:8099
        - generic [ref=f11e459]:
          - generic [ref=f11e460]: connection
          - generic [ref=f11e462]: keep-alive
        - generic [ref=f11e463]:
          - generic [ref=f11e464]: sec-ch-ua
          - generic [ref=f11e466]: "\"HeadlessChrome\";v=\"161\", \"Chromium\";v=\"161\", \"Not;A=Brand\";v=\"24\""
        - generic [ref=f11e467]:
          - generic [ref=f11e468]: sec-ch-ua-mobile
          - generic [ref=f11e470]: "?0"
        - generic [ref=f11e471]:
          - generic [ref=f11e472]: sec-ch-ua-platform
          - generic [ref=f11e474]: "\"Windows\""
        - generic [ref=f11e475]:
          - generic [ref=f11e476]: upgrade-insecure-requests
          - generic [ref=f11e478]: "1"
        - generic [ref=f11e479]:
          - generic [ref=f11e480]: user-agent
          - generic [ref=f11e482]: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/161.0.8219.4 Safari/537.36
        - generic [ref=f11e483]:
          - generic [ref=f11e484]: accept-language
          - generic [ref=f11e486]: en-US
        - generic [ref=f11e487]:
          - generic [ref=f11e488]: accept
          - generic [ref=f11e490]: text/html,application/xhtml+xml,application/xml;q=0.9,image/jxl,image/avif,image/webp,image/apng,*/*;q=0.8,application/signed-exchange;v=b3;q=0.7
        - generic [ref=f11e491]:
          - generic [ref=f11e492]: sec-fetch-site
          - generic [ref=f11e494]: none
        - generic [ref=f11e495]:
          - generic [ref=f11e496]: sec-fetch-mode
          - generic [ref=f11e498]: navigate
        - generic [ref=f11e499]:
          - generic [ref=f11e500]: sec-fetch-user
          - generic [ref=f11e502]: "?1"
        - generic [ref=f11e503]:
          - generic [ref=f11e504]: sec-fetch-dest
          - generic [ref=f11e506]: document
        - generic [ref=f11e507]:
          - generic [ref=f11e508]: accept-encoding
          - generic [ref=f11e510]: gzip, deflate, br, zstd
        - generic [ref=f11e511]:
          - generic [ref=f11e512]: cookie
          - generic [ref=f11e514]: appearance=light; XSRF-TOKEN=eyJpdiI6IlFramdmY3JxcEpESkhJZm9yelFVVnc9PSIsInZhbHVlIjoiR1VGMVNVYmJmcE9YcE1MZXZHNEZTU0x2RTdPc3gzeHhzL2NJdTBjUHRlWjIzcWVKNHd3RngzVU1lS2ZwUDYxL2FTampTTmRLTmhOK0hHbzhsZ1lXZ1VXQkttOER0aW1SR1hCYmJ2Z3JhNlRNUjhsZ1JBKzVQb3lsTFhSMFNKZHoiLCJtYWMiOiI0MjEzYWY0M2EwNmNhYjg0OGUzODVhYzNkZTMzZDk1NmM1NjY2ODM1YjczOTA1NTA3ZmI0NmEwZDVjZDcxZTNiIiwidGFnIjoiIn0%3D; school-management-system-session=eyJpdiI6Ii9JM1VJcm9JSjdod0ZHUUQxRGZqa2c9PSIsInZhbHVlIjoiSlJaUXpNTXVVT3lNUXVEcnVtczdUb3RtRitHK040MmVXMXUvUnZqWXBXU01xQnBKT0hSSVVZRks0aXZrVFV2UlJIRjIvL0ZPcnhJY01CSFZoSHpWU2NTN2xJY2dVaXh1UWlrQW0ySEpGM3F3emJVOHQxWm1oa29ydmlSQjc3Ym8iLCJtYWMiOiJiYjkxOGEwOTEzYmRhNTMxMTNkZDJlOWU0YzQwMDU0YWMxMjYwMDViOGU5MmFkMDY3OTFlY2IxYjdlZjRiMDg2IiwidGFnIjoiIn0%3D
    - generic [ref=f11e515]:
      - heading "Body" [level=2] [ref=f11e516]
      - generic [ref=f11e517]: // No request body
    - generic [ref=f11e518]:
      - heading "Routing" [level=2] [ref=f11e519]
      - generic [ref=f11e520]:
        - generic [ref=f11e521]:
          - generic [ref=f11e522]: controller
          - generic [ref=f11e524]: App\Modules\Learning\Http\Controllers\LmsQuizController@index
        - generic [ref=f11e525]:
          - generic [ref=f11e526]: route name
          - generic [ref=f11e528]: learning.quizzes.index
        - generic [ref=f11e529]:
          - generic [ref=f11e530]: middleware
          - generic [ref=f11e532]: web, auth, permission:learning_spaces.view
    - generic [ref=f11e533]:
      - heading "Routing parameters" [level=2] [ref=f11e534]
      - generic [ref=f11e535]: // No routing parameters
```

# Test source

```ts
  1   | import { expect, test } from '@playwright/test';
  2   | 
  3   | const E2E_PASSWORD = process.env.E2E_PASSWORD;
  4   | if (!E2E_PASSWORD) {
  5   |     throw new Error('E2E_PASSWORD environment variable is required. Run via ./scripts/run-e2e.sh');
  6   | }
  7   | 
  8   | async function login(page: import('@playwright/test').Page, email: string, password: string) {
  9   |     await page.goto('/login');
  10  |     await page.fill('input[name="login"], input[name="email"]', email);
  11  |     await page.fill('input[name="password"]', password);
  12  |     await page.click('button[type="submit"]');
  13  |     await page.waitForURL((url) => !url.pathname.includes('/login'), { timeout: 15_000 });
  14  | }
  15  | 
  16  | test.describe('School LMS Hardening E2E Smoke Suite (Isolated E2E DB, All Main Roles, EN/LTR + AR/RTL, Desktop + Mobile)', () => {
  17  |     test('login page renders cleanly', async ({ page }) => {
  18  |         await page.goto('/login');
  19  |         await expect(page.locator('form')).toBeVisible();
  20  |         await expect(page.locator('button[type="submit"]')).toBeVisible();
  21  |     });
  22  | 
  23  |     const roleMatrix: Array<{ role: string; email: string; routes: string[] }> = [
  24  |         {
  25  |             role: 'School Administrator',
  26  |             email: process.env.E2E_ADMIN_EMAIL || 'e2e.admin@school.test',
  27  |             routes: ['/dashboard', '/academic', '/staff', '/students', '/student-affairs/dashboard', '/timetable', '/attendance', '/learning', '/examinations', '/results', '/finance', '/teacher'],
  28  |         },
  29  |         {
  30  |             role: 'Teacher',
  31  |             email: process.env.E2E_TEACHER_EMAIL || 'e2e.teacher@school.test',
  32  |             routes: [
  33  |                 '/dashboard',
  34  |                 '/teacher',
  35  |                 '/teacher/calendar',
  36  |                 '/teacher/schedule',
  37  |                 '/teacher/classes',
  38  |                 '/teacher/students',
  39  |                 '/teacher/quizzes',
  40  |                 '/teacher/gradebook',
  41  |                 '/attendance',
  42  |                 '/learning',
  43  |                 '/learning/quizzes',
  44  |                 '/examinations',
  45  |                 '/results',
  46  |             ],
  47  |         },
  48  |         {
  49  |             role: 'Floor Supervisor',
  50  |             email: process.env.E2E_SUPERVISOR_EMAIL || 'e2e.supervisor@school.test',
  51  |             routes: ['/dashboard', '/attendance', '/examinations', '/examinations/invigilator/exam-day'],
  52  |         },
  53  |         {
  54  |             role: 'Student Affairs Officer',
  55  |             email: process.env.E2E_AFFAIRS_EMAIL || 'e2e.affairs@school.test',
  56  |             routes: ['/dashboard', '/student-affairs/dashboard', '/attendance', '/results'],
  57  |         },
  58  |         {
  59  |             role: 'Student',
  60  |             email: process.env.E2E_STUDENT_EMAIL || 'e2e.student@school.test',
  61  |             routes: ['/dashboard', '/portal/student', '/student/learning', '/results'],
  62  |         },
  63  |         {
  64  |             role: 'Parent (Guardian)',
  65  |             email: process.env.E2E_PARENT_EMAIL || 'e2e.parent@school.test',
  66  |             routes: [
  67  |                 '/dashboard',
  68  |                 '/portal/parent',
  69  |                 '/portal/parent/children',
  70  |                 '/portal/parent/attendance',
  71  |                 '/portal/parent/timetable',
  72  |                 '/portal/parent/homework',
  73  |                 '/portal/parent/online-exams',
  74  |                 '/portal/parent/exam-schedule',
  75  |                 '/portal/parent/results',
  76  |                 '/portal/parent/fees',
  77  |                 '/portal/parent/payments',
  78  |                 '/portal/parent/requests',
  79  |                 '/portal/parent/transfers',
  80  |                 '/portal/parent/summons',
  81  |                 '/portal/parent/lost-and-found',
  82  |                 '/portal/parent/notifications',
  83  |                 '/portal/parent/profile',
  84  |             ],
  85  |         },
  86  |     ];
  87  | 
  88  |     for (const entry of roleMatrix) {
  89  |         test(`${entry.role} opens main module pages and toggles EN (LTR) / AR (RTL)`, async ({ page }) => {
  90  |             await login(page, entry.email, E2E_PASSWORD);
  91  | 
  92  |             for (const route of entry.routes) {
  93  |                 const resp = await page.goto(route);
> 94  |                 expect(resp?.status(), `${entry.role} GET ${route}`).toBe(200);
      |                                                                      ^ Error: Teacher GET /learning/quizzes
  95  |                 await expect(page.locator('body')).not.toContainText('500 | Server Error');
  96  |             }
  97  | 
  98  |             const initialDir = (await page.locator('html').getAttribute('dir')) ?? 'ltr';
  99  |             expect(['ltr', 'rtl']).toContain(initialDir);
  100 | 
  101 |             const toggleBtn = page.locator('header button:has-text("English"), header button:has-text("العربية")').first();
  102 |             if (await toggleBtn.isVisible()) {
  103 |                 const expectedDir = initialDir === 'rtl' ? 'ltr' : 'rtl';
  104 |                 await toggleBtn.click();
  105 |                 await expect(page.locator('html')).toHaveAttribute('dir', expectedDir, { timeout: 10_000 });
  106 |             }
  107 |         });
  108 |     }
  109 | 
  110 |     test('Mobile (Pixel 7): Student completes online exam with offline/online autosave recovery and receipt', async ({
  111 |         page,
  112 |         context,
  113 |     }, testInfo) => {
  114 |         test.skip(testInfo.project.name !== 'mobile-chromium', 'Runs on mobile-chromium (Pixel 7) viewport');
  115 | 
  116 |         const studentEmail = process.env.E2E_STUDENT_EMAIL || 'e2e.student@school.test';
  117 |         await login(page, studentEmail, E2E_PASSWORD);
  118 | 
  119 |         // 1. Open /examinations/online and navigate to readiness for seeded active online exam
  120 |         const onlineResp = await page.goto('/examinations/online');
  121 |         expect(onlineResp?.status()).toBe(200);
  122 |         await expect(page.getByText('E2E Online Math Quiz').first()).toBeVisible({ timeout: 10_000 });
  123 | 
  124 |         const startLink = page.locator('a[href*="/readiness"]').first();
  125 |         await expect(startLink).toBeVisible();
  126 |         await startLink.click();
  127 |         await page.waitForURL(/\/examinations\/online\/\d+\/readiness/, { timeout: 15_000 });
  128 | 
  129 |         // 2. Verify readiness connection check passes, accept consent, and start exam
  130 |         await expect(page.getByText('Connection Passed')).toBeVisible({ timeout: 10_000 });
  131 |         await page.locator('button[role="checkbox"]').first().click();
  132 |         await page.locator('button[type="submit"]').click();
  133 |         await page.waitForURL(/\/examinations\/online\/attempts\/\d+/, { timeout: 15_000 });
  134 | 
  135 |         // 3. Answer Q1 while ONLINE and verify autosave succeeds
  136 |         const q1Option = page.locator('div.space-y-2\\.5 button[type="button"]').first();
  137 |         await expect(q1Option).toBeVisible({ timeout: 10_000 });
  138 |         const [q1SaveRes] = await Promise.all([
  139 |             page.waitForResponse(
  140 |                 (resp) => resp.url().includes('/autosave') && resp.request().method() === 'POST',
  141 |                 { timeout: 15_000 },
  142 |             ),
  143 |             q1Option.click(),
  144 |         ]);
  145 |         expect(q1SaveRes.status()).toBe(200);
  146 |         await expect(page.getByText('All changes saved')).toBeVisible({ timeout: 10_000 });
  147 | 
  148 |         // 4. Advance to Q2
  149 |         await page.getByRole('button', { name: 'Next' }).click();
  150 | 
  151 |         // 5. Switch browser context OFFLINE, answer Q2, and verify offline pending indicator
  152 |         await context.setOffline(true);
  153 |         const q2Option = page.locator('div.space-y-2\\.5 button[type="button"]').first();
  154 |         await expect(q2Option).toBeVisible({ timeout: 10_000 });
  155 |         await q2Option.click();
  156 |         await expect(page.getByText(/Offline — answers queued locally/)).toBeVisible({ timeout: 10_000 });
  157 | 
  158 |         // 6. Switch back ONLINE and verify automatic autosave recovery flushes Q2
  159 |         const recoveryPromise = page.waitForResponse(
  160 |             (resp) => resp.url().includes('/autosave') && resp.request().method() === 'POST' && resp.status() === 200,
  161 |             { timeout: 15_000 },
  162 |         );
  163 |         await context.setOffline(false);
  164 |         await recoveryPromise;
  165 |         await expect(page.getByText('All changes saved')).toBeVisible({ timeout: 10_000 });
  166 |         await expect(page.getByText(/Offline — answers queued locally/)).toHaveCount(0);
  167 | 
  168 |         // 7. Submit exam via ConfirmDialog and verify post-submit receipt
  169 |         await page.getByRole('button', { name: 'Submit Exam' }).first().click();
  170 |         const dialog = page.locator('[role="dialog"], [role="alertdialog"]').last();
  171 |         await expect(dialog).toBeVisible({ timeout: 5_000 });
  172 |         await dialog.getByRole('button', { name: 'Submit Exam' }).click();
  173 | 
  174 |         await expect(page.getByRole('heading', { name: 'Submission Receipt' })).toBeVisible({ timeout: 15_000 });
  175 |         await expect(page.getByText('2 / 2')).toBeVisible({ timeout: 10_000 });
  176 |     });
  177 | 
  178 |     test('Student Portal (/portal/student): tab navigation and mobile bottom tab bar across EN/AR', async ({
  179 |         page,
  180 |     }, testInfo) => {
  181 |         const studentEmail = process.env.E2E_STUDENT_EMAIL || 'e2e.student@school.test';
  182 |         await login(page, studentEmail, E2E_PASSWORD);
  183 | 
  184 |         const resp = await page.goto('/portal/student');
  185 |         expect(resp?.status()).toBe(200);
  186 |         await expect(page.locator('body')).not.toContainText('500 | Server Error');
  187 | 
  188 |         if (testInfo.project.name === 'mobile-chromium') {
  189 |             const bottomNav = page.locator('nav').last();
  190 |             await expect(bottomNav).toBeVisible({ timeout: 10_000 });
  191 |         }
  192 | 
  193 |         // Navigate across tabs via query params to verify each section renders cleanly
  194 |         for (const tab of ['learning', 'attendance', 'results', 'more']) {
```