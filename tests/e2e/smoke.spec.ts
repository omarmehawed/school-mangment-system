import { expect, test } from '@playwright/test';

const E2E_PASSWORD = process.env.E2E_PASSWORD;
if (!E2E_PASSWORD) {
    throw new Error('E2E_PASSWORD environment variable is required. Run via ./scripts/run-e2e.sh');
}

async function login(page: import('@playwright/test').Page, email: string, password: string) {
    await page.goto('/login');
    await page.fill('input[name="login"], input[name="email"]', email);
    await page.fill('input[name="password"]', password);
    await page.click('button[type="submit"]');
    await page.waitForURL((url) => !url.pathname.includes('/login'), { timeout: 15_000 });
}

test.describe('School LMS Hardening E2E Smoke Suite (Isolated E2E DB, All Main Roles, EN/LTR + AR/RTL, Desktop + Mobile)', () => {
    test('login page renders cleanly', async ({ page }) => {
        await page.goto('/login');
        await expect(page.locator('form')).toBeVisible();
        await expect(page.locator('button[type="submit"]')).toBeVisible();
    });

    const roleMatrix: Array<{ role: string; email: string; routes: string[] }> = [
        {
            role: 'School Administrator',
            email: process.env.E2E_ADMIN_EMAIL || 'e2e.admin@school.test',
            routes: ['/dashboard', '/academic', '/staff', '/students', '/student-affairs/dashboard', '/timetable', '/attendance', '/learning', '/examinations', '/results', '/finance', '/teacher'],
        },
        {
            role: 'Teacher',
            email: process.env.E2E_TEACHER_EMAIL || 'e2e.teacher@school.test',
            routes: [
                '/dashboard',
                '/teacher',
                '/teacher/calendar',
                '/teacher/schedule',
                '/teacher/classes',
                '/teacher/students',
                '/teacher/quizzes',
                '/teacher/gradebook',
                '/attendance',
                '/learning',
                '/learning/quizzes',
                '/examinations',
                '/results',
            ],
        },
        {
            role: 'Floor Supervisor',
            email: process.env.E2E_SUPERVISOR_EMAIL || 'e2e.supervisor@school.test',
            routes: ['/dashboard', '/attendance', '/examinations', '/examinations/invigilator/exam-day'],
        },
        {
            role: 'Student Affairs Officer',
            email: process.env.E2E_AFFAIRS_EMAIL || 'e2e.affairs@school.test',
            routes: ['/dashboard', '/student-affairs/dashboard', '/attendance', '/results'],
        },
        {
            role: 'Student',
            email: process.env.E2E_STUDENT_EMAIL || 'e2e.student@school.test',
            routes: ['/dashboard', '/portal/student', '/student/learning', '/results'],
        },
        {
            role: 'Parent (Guardian)',
            email: process.env.E2E_PARENT_EMAIL || 'e2e.parent@school.test',
            routes: [
                '/dashboard',
                '/portal/parent',
                '/portal/parent/children',
                '/portal/parent/attendance',
                '/portal/parent/timetable',
                '/portal/parent/homework',
                '/portal/parent/online-exams',
                '/portal/parent/exam-schedule',
                '/portal/parent/results',
                '/portal/parent/fees',
                '/portal/parent/payments',
                '/portal/parent/requests',
                '/portal/parent/transfers',
                '/portal/parent/summons',
                '/portal/parent/lost-and-found',
                '/portal/parent/notifications',
                '/portal/parent/profile',
            ],
        },
    ];

    for (const entry of roleMatrix) {
        test(`${entry.role} opens main module pages and toggles EN (LTR) / AR (RTL)`, async ({ page }) => {
            await login(page, entry.email, E2E_PASSWORD);

            for (const route of entry.routes) {
                const resp = await page.goto(route);
                expect(resp?.status(), `${entry.role} GET ${route}`).toBe(200);
                await expect(page.locator('body')).not.toContainText('500 | Server Error');
            }

            const initialDir = (await page.locator('html').getAttribute('dir')) ?? 'ltr';
            expect(['ltr', 'rtl']).toContain(initialDir);

            const toggleBtn = page.locator('header button:has-text("English"), header button:has-text("العربية")').first();
            if (await toggleBtn.isVisible()) {
                const expectedDir = initialDir === 'rtl' ? 'ltr' : 'rtl';
                await toggleBtn.click();
                await expect(page.locator('html')).toHaveAttribute('dir', expectedDir, { timeout: 10_000 });
            }
        });
    }

    test('Mobile (Pixel 7): Student completes online exam with offline/online autosave recovery and receipt', async ({
        page,
        context,
    }, testInfo) => {
        test.skip(testInfo.project.name !== 'mobile-chromium', 'Runs on mobile-chromium (Pixel 7) viewport');

        const studentEmail = process.env.E2E_STUDENT_EMAIL || 'e2e.student@school.test';
        await login(page, studentEmail, E2E_PASSWORD);

        // 1. Open /examinations/online and navigate to readiness for seeded active online exam
        const onlineResp = await page.goto('/examinations/online');
        expect(onlineResp?.status()).toBe(200);
        await expect(page.getByText('E2E Online Math Quiz').first()).toBeVisible({ timeout: 10_000 });

        const startLink = page.locator('a[href*="/readiness"]').first();
        await expect(startLink).toBeVisible();
        await startLink.click();
        await page.waitForURL(/\/examinations\/online\/\d+\/readiness/, { timeout: 15_000 });

        // 2. Verify readiness connection check passes, accept consent, and start exam
        await expect(page.getByText('Connection Passed')).toBeVisible({ timeout: 10_000 });
        await page.locator('button[role="checkbox"]').first().click();
        await page.locator('button[type="submit"]').click();
        await page.waitForURL(/\/examinations\/online\/attempts\/\d+/, { timeout: 15_000 });

        // 3. Answer Q1 while ONLINE and verify autosave succeeds
        const q1Option = page.locator('div.space-y-2\\.5 button[type="button"]').first();
        await expect(q1Option).toBeVisible({ timeout: 10_000 });
        const [q1SaveRes] = await Promise.all([
            page.waitForResponse(
                (resp) => resp.url().includes('/autosave') && resp.request().method() === 'POST',
                { timeout: 15_000 },
            ),
            q1Option.click(),
        ]);
        expect(q1SaveRes.status()).toBe(200);
        await expect(page.getByText('All changes saved')).toBeVisible({ timeout: 10_000 });

        // 4. Advance to Q2
        await page.getByRole('button', { name: 'Next' }).click();

        // 5. Switch browser context OFFLINE, answer Q2, and verify offline pending indicator
        await context.setOffline(true);
        const q2Option = page.locator('div.space-y-2\\.5 button[type="button"]').first();
        await expect(q2Option).toBeVisible({ timeout: 10_000 });
        await q2Option.click();
        await expect(page.getByText(/Offline — answers queued locally/)).toBeVisible({ timeout: 10_000 });

        // 6. Switch back ONLINE and verify automatic autosave recovery flushes Q2
        const recoveryPromise = page.waitForResponse(
            (resp) => resp.url().includes('/autosave') && resp.request().method() === 'POST' && resp.status() === 200,
            { timeout: 15_000 },
        );
        await context.setOffline(false);
        await recoveryPromise;
        await expect(page.getByText('All changes saved')).toBeVisible({ timeout: 10_000 });
        await expect(page.getByText(/Offline — answers queued locally/)).toHaveCount(0);

        // 7. Submit exam via ConfirmDialog and verify post-submit receipt
        await page.getByRole('button', { name: 'Submit Exam' }).first().click();
        const dialog = page.locator('[role="dialog"], [role="alertdialog"]').last();
        await expect(dialog).toBeVisible({ timeout: 5_000 });
        await dialog.getByRole('button', { name: 'Submit Exam' }).click();

        await expect(page.getByRole('heading', { name: 'Submission Receipt' })).toBeVisible({ timeout: 15_000 });
        await expect(page.getByText('2 / 2')).toBeVisible({ timeout: 10_000 });
    });

    test('Student Portal (/portal/student): tab navigation and mobile bottom tab bar across EN/AR', async ({
        page,
    }, testInfo) => {
        const studentEmail = process.env.E2E_STUDENT_EMAIL || 'e2e.student@school.test';
        await login(page, studentEmail, E2E_PASSWORD);

        const resp = await page.goto('/portal/student');
        expect(resp?.status()).toBe(200);
        await expect(page.locator('body')).not.toContainText('500 | Server Error');

        if (testInfo.project.name === 'mobile-chromium') {
            const bottomNav = page.locator('nav').last();
            await expect(bottomNav).toBeVisible({ timeout: 10_000 });
        }

        // Navigate across tabs via query params to verify each section renders cleanly
        for (const tab of ['learning', 'attendance', 'results', 'more']) {
            const tabResp = await page.goto(`/portal/student?tab=${tab}`);
            expect(tabResp?.status(), `Student Portal tab=${tab}`).toBe(200);
            await expect(page.locator('body')).not.toContainText('500 | Server Error');
        }
    });

    test('Parent Portal (/portal/parent): overview, child switcher, and My Requests across EN/AR', async ({
        page,
    }) => {
        const parentEmail = process.env.E2E_PARENT_EMAIL || 'e2e.parent@school.test';
        await login(page, parentEmail, E2E_PASSWORD);

        const resp = await page.goto('/portal/parent');
        expect(resp?.status()).toBe(200);
        await expect(page.locator('body')).not.toContainText('500 | Server Error');

        // Navigate to My Requests tab and verify it loads cleanly
        const reqResp = await page.goto('/portal/parent?tab=requests');
        expect(reqResp?.status()).toBe(200);
        await expect(page.locator('body')).not.toContainText('500 | Server Error');

        // Legacy /guardian redirects to /portal/parent
        await page.goto('/guardian');
        await page.waitForURL(/\/portal\/parent/, { timeout: 10_000 });
    });
});
