#!/usr/bin/env node
/**
 * Stage 13B Online Examination Engine — 200-Concurrent-Attempts Real HTTP Load Test (Addendum #8).
 *
 * - Uses an isolated database (`school_management_loadtest` on MySQL if `mysql.service` is active,
 *   otherwise an isolated SQLite WAL database in `storage/testing/load_test_online_exams.sqlite`).
 *   NEVER touches `school_management_dev`.
 * - Seeds 200 student accounts + 1 active online exam with an approved frozen paper.
 * - Spawns a local PHP HTTP server and fires 200 concurrent real HTTP clients (`fetch` worker pool):
 *     login -> start attempt -> 3 concurrent out-of-order autosaves (seq 3, seq 1, seq 2) -> submit
 * - Measures & prints: total attempts, p50/p95/p99 latency, HTTP error count, and lost-answer count
 *   (verifying DB `exam_attempt_answers` matches every student's final highest-sequence answer).
 */

import { execFileSync, spawn } from 'node:child_process';
import crypto from 'node:crypto';
import fs from 'node:fs';
import path from 'node:path';
import { performance } from 'node:perf_hooks';
import { fileURLToPath } from 'node:url';

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);
const ROOT_DIR = path.resolve(__dirname, '..');

const TOTAL_STUDENTS = Number.parseInt(process.env.LOAD_TEST_STUDENTS ?? '200', 10);
const CONCURRENCY = Number.parseInt(process.env.LOAD_TEST_CONCURRENCY ?? '200', 10);
const PORT = Number.parseInt(process.env.LOAD_TEST_PORT ?? '8199', 10);
const BASE_URL = `http://127.0.0.1:${PORT}`;
const PASSWORD = `${crypto.randomBytes(10).toString('hex')}Aa1!`;

function isMysqlActive() {
    if (process.env.LOAD_TEST_FORCE_SQLITE === '1') {
        return false;
    }
    try {
        const out = execFileSync('systemctl', ['is-active', 'mysql'], { encoding: 'utf8', stdio: ['ignore', 'pipe', 'ignore'] }).trim();
        return out === 'active';
    } catch {
        return false;
    }
}

function buildIsolatedDbEnv() {
    const useMysql = process.env.LOAD_TEST_USE_MYSQL === '1' || isMysqlActive();
    const env = {
        ...process.env,
        APP_ENV: 'local',
        APP_DEBUG: 'false',
        SESSION_DRIVER: 'file',
        CACHE_STORE: 'file',
        QUEUE_CONNECTION: 'sync',
        BCRYPT_ROUNDS: '4',
        LOAD_TEST_PASSWORD: PASSWORD,
        LOAD_TEST_STUDENTS: String(TOTAL_STUDENTS),
    };

    if (useMysql) {
        const dbName = process.env.LOAD_TEST_DB_NAME || 'school_management_loadtest';
        if (dbName === 'school_management_dev') {
            throw new Error('Refusing to run load test against school_management_dev.');
        }
        env.DB_CONNECTION = 'mysql';
        env.DB_DATABASE = dbName;
        return { env, driver: 'mysql', dbPath: dbName };
    }

    const testingDir = path.join(ROOT_DIR, 'storage', 'testing');
    fs.mkdirSync(testingDir, { recursive: true });
    const sqlitePath = path.join(testingDir, 'load_test_online_exams.sqlite');
    for (const suffix of ['', '-wal', '-shm']) {
        const f = `${sqlitePath}${suffix}`;
        if (fs.existsSync(f)) {
            fs.unlinkSync(f);
        }
    }
    fs.writeFileSync(sqlitePath, '');

    env.DB_CONNECTION = 'sqlite';
    env.DB_DATABASE = sqlitePath;
    return { env, driver: 'sqlite', dbPath: sqlitePath };
}

function seedLoadTestDatabase(env) {
    if (env.DB_DATABASE === 'school_management_dev') {
        throw new Error('Refusing to run load test against school_management_dev.');
    }
    const migrateCmd = env.DB_CONNECTION === 'mysql' ? 'migrate:fresh' : 'migrate';
    console.log(`[load-test] Migrating isolated ${env.DB_CONNECTION} database (${env.DB_DATABASE})...`);
    execFileSync('php', ['artisan', migrateCmd, '--force', '--no-interaction'], {
        cwd: ROOT_DIR,
        env,
        stdio: 'inherit',
    });

    console.log(`[load-test] Seeding ${TOTAL_STUDENTS} students + 1 active online exam...`);
    const phpSeedScript = `
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$kernel = $app->make(Illuminate\\Contracts\\Console\\Kernel::class);
$kernel->bootstrap();

if (config('database.default') === 'sqlite') {
    Illuminate\\Support\\Facades\\DB::statement('PRAGMA journal_mode=WAL;');
    Illuminate\\Support\\Facades\\DB::statement('PRAGMA synchronous=NORMAL;');
}

(new Database\\Seeders\\RolesAndPermissionsSeeder)->run();

$password = getenv('LOAD_TEST_PASSWORD');
$count = (int) getenv('LOAD_TEST_STUDENTS');
$hashedPassword = Illuminate\\Support\\Facades\\Hash::make($password);

$school = App\\Modules\\SchoolSetup\\Models\\SchoolProfile::query()->create([
    'name_en' => 'Load Test Academy',
    'name_ar' => 'أكاديمية اختبار الضغط',
    'code' => 'LT-SCH',
]);
$branch = App\\Modules\\SchoolSetup\\Models\\Branch::query()->create([
    'school_profile_id' => $school->id,
    'name_en' => 'Main Branch',
    'name_ar' => 'الفرع الرئيسي',
    'code' => 'LT-MAIN',
    'status' => 'active',
    'is_default' => true,
]);
$year = App\\Modules\\SchoolSetup\\Models\\AcademicYear::query()->create([
    'school_profile_id' => $school->id,
    'name_en' => '2026-2027',
    'name_ar' => '2026-2027',
    'code' => 'LT-AY26',
    'start_date' => '2026-09-01',
    'end_date' => '2027-06-30',
    'is_current' => true,
]);
$stage = App\\Modules\\Academic\\Models\\EducationalStage::query()->create([
    'name_en' => 'Primary',
    'name_ar' => 'الابتدائية',
    'code' => 'LT-PRIM',
    'display_order' => 1,
    'status' => 'active',
]);
$grade = App\\Modules\\Academic\\Models\\GradeLevel::query()->create([
    'educational_stage_id' => $stage->id,
    'name_en' => 'Grade 6',
    'name_ar' => 'الصف السادس',
    'code' => 'LT-G6',
    'display_order' => 1,
    'status' => 'active',
]);
$dept = App\\Modules\\Academic\\Models\\AcademicDepartment::query()->create([
    'name_en' => 'Mathematics',
    'name_ar' => 'الرياضيات',
    'code' => 'LT-MATHD',
    'status' => 'active',
]);
$subject = App\\Modules\\Academic\\Models\\Subject::query()->create([
    'academic_department_id' => $dept->id,
    'name_en' => 'Mathematics',
    'name_ar' => 'الرياضيات',
    'code' => 'LT-MATH',
    'status' => 'active',
]);
$class = App\\Modules\\Academic\\Models\\SchoolClass::query()->create([
    'branch_id' => $branch->id,
    'academic_year_id' => $year->id,
    'grade_level_id' => $grade->id,
    'name_en' => 'Class 6A',
    'name_ar' => 'فصل 6أ',
    'section_name' => 'A',
    'code' => 'LT-6A',
    'capacity' => 300,
    'status' => 'active',
]);

$admin = App\\Models\\User::query()->create([
    'name' => 'Load Admin',
    'username' => 'lt_admin',
    'email' => 'lt.admin@school.test',
    'password' => $hashedPassword,
    'email_verified_at' => now(),
    'password_changed_at' => now(),
    'must_change_password' => false,
]);
$admin->assignRole(App\\Modules\\Auth\\Models\\Role::SCHOOL_ADMINISTRATOR);

$examType = App\\Modules\\Examinations\\Models\\ExamType::query()->create([
    'code' => 'LT-ONL',
    'name_en' => 'Online Load Test',
    'name_ar' => 'اختبار ضغط إلكتروني',
    'allows_online' => true,
    'allows_paper' => false,
    'needs_committees' => false,
    'needs_invigilators' => false,
    'retake_allowed' => false,
    'auto_grading_allowed' => true,
    'is_active' => true,
]);

$q1 = App\\Modules\\Learning\\Models\\Question::query()->create([
    'subject_id' => $subject->id,
    'type' => App\\Modules\\Learning\\Enums\\QuestionType::Mcq,
    'difficulty' => App\\Modules\\Examinations\\Enums\\QuestionDifficulty::Easy,
    'text' => 'Load Test Q1: 10 + 10 = ?',
    'default_points' => 10,
    'status' => 'active',
    'created_by' => $admin->id,
]);
$opt1 = App\\Modules\\Learning\\Models\\QuestionOption::query()->create(['question_id' => $q1->id, 'text' => '15', 'is_correct' => false, 'display_order' => 1]);
$opt2 = App\\Modules\\Learning\\Models\\QuestionOption::query()->create(['question_id' => $q1->id, 'text' => '18', 'is_correct' => false, 'display_order' => 2]);
$opt3 = App\\Modules\\Learning\\Models\\QuestionOption::query()->create(['question_id' => $q1->id, 'text' => '20', 'is_correct' => true, 'display_order' => 3]);

$exam = App\\Modules\\Examinations\\Models\\Exam::query()->create([
    'code' => 'LT-EXM-1',
    'exam_type_id' => $examType->id,
    'branch_id' => $branch->id,
    'academic_year_id' => $year->id,
    'subject_id' => $subject->id,
    'grade_level_id' => $grade->id,
    'title' => '200-Concurrent Online Exam Load Test',
    'max_score' => 10,
    'pass_mark' => 5,
    'duration_minutes' => 60,
    'attempts_allowed' => 1,
    'scoring_rule' => App\\Modules\\Examinations\\Enums\\ExamScoringRule::Best,
    'window_start_at' => now()->subHour(),
    'window_end_at' => now()->addHours(4),
    'delivery_mode' => App\\Modules\\Examinations\\Enums\\ExamDeliveryMode::Online,
    'status' => App\\Modules\\Examinations\\Enums\\ExamLifecycleStatus::InProgress,
    'created_by' => $admin->id,
]);
$exam->targetClasses()->sync([$class->id]);

$paperSvc = app(App\\Modules\\Examinations\\Services\\ExamPaperSnapshotService::class);
$draft = $paperSvc->saveDraftVersion(
    exam: $exam,
    sectionsLayout: [['title' => 'Main', 'items' => [['question_id' => $q1->id, 'points' => 10]]]],
    normalizeToMaxScore: true,
    actor: $admin,
);
$paperSvc->approveVersion($draft, $admin);

$studentRoleId = Illuminate\\Support\\Facades\\DB::table('roles')->where('name', 'Student')->value('id');
$now = now()->toDateTimeString();
$students = [];

Illuminate\\Support\\Facades\\DB::transaction(function () use ($count, $hashedPassword, $studentRoleId, $now, $year, $branch, $grade, $class, &$students) {
    for ($i = 1; $i <= $count; $i++) {
        $email = "lt.student{$i}@school.test";
        $userId = Illuminate\\Support\\Facades\\DB::table('users')->insertGetId([
            'name' => "Load Student {$i}",
            'username' => "lt_stu_{$i}",
            'email' => $email,
            'password' => $hashedPassword,
            'email_verified_at' => $now,
            'password_changed_at' => $now,
            'must_change_password' => false,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        Illuminate\\Support\\Facades\\DB::table('model_has_roles')->insert([
            'role_id' => $studentRoleId,
            'model_type' => App\\Models\\User::class,
            'model_id' => $userId,
        ]);
        $studentId = Illuminate\\Support\\Facades\\DB::table('students')->insertGetId([
            'user_id' => $userId,
            'student_number' => sprintf('LT-STU-%04d', $i),
            'first_name' => "Student{$i}",
            'father_full_name' => 'Load Test',
            'gender' => 'male',
            'status' => 'active',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        Illuminate\\Support\\Facades\\DB::table('student_enrollments')->insert([
            'enrollment_number' => sprintf('LT-ENR-%04d', $i),
            'student_id' => $studentId,
            'academic_year_id' => $year->id,
            'branch_id' => $branch->id,
            'grade_level_id' => $grade->id,
            'school_class_id' => $class->id,
            'start_date' => '2026-09-01',
            'enrollment_date' => '2026-09-01',
            'enrollment_status' => 'active',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $students[] = ['index' => $i, 'email' => $email, 'student_id' => $studentId];
    }
});

echo json_encode([
    'exam_id' => $exam->id,
    'question_id' => $q1->id,
    'options' => [$opt1->id, $opt2->id, $opt3->id],
    'students' => $students,
]);
`;

    const raw = execFileSync('php', ['-r', phpSeedScript], {
        cwd: ROOT_DIR,
        env,
        encoding: 'utf8',
        maxBuffer: 20 * 1024 * 1024,
    });

    const jsonStart = raw.lastIndexOf('{"exam_id"');
    if (jsonStart === -1) {
        throw new Error(`Unexpected seed output: ${raw}`);
    }
    return JSON.parse(raw.slice(jsonStart));
}

function parseSetCookies(headers, jar) {
    const setCookies = typeof headers.getSetCookie === 'function' ? headers.getSetCookie() : [];
    for (const cookieStr of setCookies) {
        const [pair] = cookieStr.split(';');
        const eqIdx = pair.indexOf('=');
        if (eqIdx > 0) {
            const name = pair.slice(0, eqIdx).trim();
            const val = pair.slice(eqIdx + 1).trim();
            jar.set(name, val);
        }
    }
}

function cookieHeader(jar) {
    return Array.from(jar.entries())
        .map(([k, v]) => `${k}=${v}`)
        .join('; ');
}

function xsrfToken(jar) {
    const raw = jar.get('XSRF-TOKEN') || '';
    return decodeURIComponent(raw);
}

async function timedFetch(url, options, latencies) {
    const t0 = performance.now();
    const res = await fetch(url, options);
    const dt = performance.now() - t0;
    latencies.push(dt);
    return res;
}

async function runStudentFlow(student, seedData, latencies) {
    const jar = new Map();
    const errors = [];

    // 1. GET /login to acquire session + XSRF-TOKEN
    const loginGet = await timedFetch(`${BASE_URL}/login`, { redirect: 'manual' }, latencies);
    parseSetCookies(loginGet.headers, jar);
    await loginGet.text();
    if (loginGet.status >= 400) {
        errors.push(`GET /login -> ${loginGet.status}`);
        return { attemptId: null, errors };
    }

    // 2. POST /login
    const loginPost = await timedFetch(
        `${BASE_URL}/login`,
        {
            method: 'POST',
            redirect: 'manual',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                Cookie: cookieHeader(jar),
                'X-XSRF-TOKEN': xsrfToken(jar),
            },
            body: JSON.stringify({ email: student.email, password: PASSWORD }),
        },
        latencies,
    );
    parseSetCookies(loginPost.headers, jar);
    await loginPost.text();
    if (loginPost.status >= 400) {
        errors.push(`POST /login (${student.email}) -> ${loginPost.status}`);
        return { attemptId: null, errors };
    }

    // 3. POST /examinations/online/{exam}/start
    const startRes = await timedFetch(
        `${BASE_URL}/examinations/online/${seedData.exam_id}/start`,
        {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                Cookie: cookieHeader(jar),
                'X-XSRF-TOKEN': xsrfToken(jar),
            },
            body: '{}',
        },
        latencies,
    );
    parseSetCookies(startRes.headers, jar);
    const startBody = await startRes.text();
    if (startRes.status >= 400) {
        errors.push(`POST start -> ${startRes.status}: ${startBody.slice(0, 120)}`);
        return { attemptId: null, errors };
    }
    const { attempt_id: attemptId } = JSON.parse(startBody);

    // 4. Fire 3 CONCURRENT out-of-order autosaves (seq 3, seq 1, seq 2)
    // Highest sequence (seq 3) uses seedData.options[2]; stale seq 1 & 2 use options[0] & options[1]
    const autosavePayloads = [
        { seq: 3, optionId: seedData.options[2] },
        { seq: 1, optionId: seedData.options[0] },
        { seq: 2, optionId: seedData.options[1] },
    ];

    const autosaveResults = await Promise.all(
        autosavePayloads.map(async ({ seq, optionId }) => {
            const res = await timedFetch(
                `${BASE_URL}/examinations/online/attempts/${attemptId}/autosave`,
                {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        Cookie: cookieHeader(jar),
                        'X-XSRF-TOKEN': xsrfToken(jar),
                    },
                    body: JSON.stringify({
                        question_id: seedData.question_id,
                        answer_payload: { selected_option_id: optionId },
                        sequence_number: seq,
                    }),
                },
                latencies,
            );
            const body = await res.text();
            if (res.status >= 400) {
                errors.push(`POST autosave seq=${seq} -> ${res.status}: ${body.slice(0, 120)}`);
            }
            return res.status;
        }),
    );

    if (autosaveResults.some((s) => s >= 400)) {
        return { attemptId, errors };
    }

    // 5. POST /examinations/online/attempts/{attempt}/submit
    const submitRes = await timedFetch(
        `${BASE_URL}/examinations/online/attempts/${attemptId}/submit`,
        {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                Cookie: cookieHeader(jar),
                'X-XSRF-TOKEN': xsrfToken(jar),
            },
            body: '{}',
        },
        latencies,
    );
    const submitBody = await submitRes.text();
    if (submitRes.status >= 400) {
        errors.push(`POST submit -> ${submitRes.status}: ${submitBody.slice(0, 120)}`);
    }

    return { attemptId, errors };
}

function verifyZeroLostAnswers(env, seedData) {
    const phpVerifyScript = `
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$kernel = $app->make(Illuminate\\Contracts\\Console\\Kernel::class);
$kernel->bootstrap();

$examId = ${seedData.exam_id};
$questionId = ${seedData.question_id};
$expectedOptionId = ${seedData.options[2]};
$expectedStudents = ${TOTAL_STUDENTS};

$attempts = App\\Modules\\Examinations\\Models\\ExamAttempt::query()
    ->where('exam_id', $examId)
    ->get();

$answers = App\\Modules\\Examinations\\Models\\ExamAttemptAnswer::query()
    ->whereIn('exam_attempt_id', $attempts->pluck('id'))
    ->where('question_id', $questionId)
    ->get()
    ->keyBy('exam_attempt_id');

$lost = 0;
$submittedCount = 0;
foreach ($attempts as $attempt) {
    if (in_array($attempt->status->value, ['submitted', 'graded', 'auto_submitted'], true)) {
        $submittedCount++;
    }
    $ans = $answers->get($attempt->id);
    if ($ans === null || (int) $ans->sequence_number !== 3 || (int) ($ans->answer_payload['selected_option_id'] ?? 0) !== $expectedOptionId) {
        $lost++;
    }
}
$lost += max(0, $expectedStudents - $attempts->count());

echo json_encode([
    'total_attempts' => $attempts->count(),
    'submitted_attempts' => $submittedCount,
    'total_answers' => $answers->count(),
    'lost_answers' => $lost,
]);
`;
    const raw = execFileSync('php', ['-r', phpVerifyScript], {
        cwd: ROOT_DIR,
        env,
        encoding: 'utf8',
    });
    const jsonStart = raw.lastIndexOf('{"total_attempts"');
    return JSON.parse(raw.slice(jsonStart));
}

function percentile(sorted, p) {
    if (sorted.length === 0) return 0;
    const idx = Math.min(sorted.length - 1, Math.ceil((p / 100) * sorted.length) - 1);
    return sorted[Math.max(0, idx)];
}

async function waitForServer(url, timeoutMs = 15_000) {
    const deadline = Date.now() + timeoutMs;
    while (Date.now() < deadline) {
        try {
            const res = await fetch(`${url}/login`);
            if (res.status === 200) {
                return;
            }
        } catch {
            // server starting
        }
        await new Promise((r) => setTimeout(r, 250));
    }
    throw new Error(`Timed out waiting for Laravel server at ${url}`);
}

async function main() {
    const { env, driver } = buildIsolatedDbEnv();
    const seedData = seedLoadTestDatabase(env);

    // For SQLite without custom busy_timeout in config/database.php, 1 PHP server worker avoids SQLITE_BUSY
    // while still serving all 200 real concurrent HTTP clients; for MySQL, spawn 16 workers.
    const workers = process.env.LOAD_TEST_WORKERS ?? (driver === 'mysql' ? '16' : '1');
    console.log(`[load-test] Starting Laravel HTTP server on ${BASE_URL} (driver=${driver}, workers=${workers})...`);

    const serverEnv = { ...env, PHP_CLI_SERVER_WORKERS: workers };
    const serverProc = spawn('php', ['artisan', 'serve', '--host=127.0.0.1', `--port=${PORT}`], {
        cwd: ROOT_DIR,
        env: serverEnv,
        detached: true,
        stdio: 'ignore',
    });

    const cleanup = () => {
        if (serverProc.pid) {
            try {
                process.kill(-serverProc.pid, 'SIGTERM');
            } catch {
                // already exited
            }
        }
    };
    process.on('exit', cleanup);
    process.on('SIGINT', () => {
        cleanup();
        process.exit(130);
    });

    try {
        await waitForServer(BASE_URL);
        console.log(`[load-test] Firing ${TOTAL_STUDENTS} concurrent HTTP clients (concurrency=${CONCURRENCY})...`);

        const latencies = [];
        const allErrors = [];
        const startedAt = performance.now();

        let cursor = 0;
        const workerPool = Array.from({ length: Math.min(CONCURRENCY, seedData.students.length) }, async () => {
            while (true) {
                const idx = cursor++;
                if (idx >= seedData.students.length) break;
                const student = seedData.students[idx];
                try {
                    const { errors } = await runStudentFlow(student, seedData, latencies);
                    if (errors.length > 0) {
                        allErrors.push(...errors);
                    }
                } catch (err) {
                    allErrors.push(`Client ${student.email} exception: ${err instanceof Error ? err.message : String(err)}`);
                }
            }
        });

        await Promise.all(workerPool);
        const totalDurationMs = performance.now() - startedAt;

        const sorted = [...latencies].sort((a, b) => a - b);
        const p50 = percentile(sorted, 50);
        const p95 = percentile(sorted, 95);
        const p99 = percentile(sorted, 99);

        const verification = verifyZeroLostAnswers(env, seedData);

        console.log('\n=== Stage 13B Online Exam Load Test Results ===');
        console.log(`Driver:             ${driver}`);
        console.log(`Concurrent Clients: ${TOTAL_STUDENTS} (pool=${CONCURRENCY})`);
        console.log(`Total Duration:     ${(totalDurationMs / 1000).toFixed(2)}s`);
        console.log(`Total HTTP Reqs:    ${latencies.length}`);
        console.log(`Total Attempts:     ${verification.total_attempts} (submitted/graded: ${verification.submitted_attempts})`);
        console.log(`Latency p50:        ${p50.toFixed(1)} ms`);
        console.log(`Latency p95:        ${p95.toFixed(1)} ms`);
        console.log(`Latency p99:        ${p99.toFixed(1)} ms`);
        console.log(`HTTP Error Count:   ${allErrors.length}`);
        console.log(`Lost-Answer Count:  ${verification.lost_answers}`);
        console.log('===============================================\n');

        if (allErrors.length > 0) {
            console.error('Sample HTTP errors:', allErrors.slice(0, 10));
        }

        if (allErrors.length > 0 || verification.lost_answers > 0 || verification.total_attempts !== TOTAL_STUDENTS) {
            process.exitCode = 1;
        }
    } finally {
        cleanup();
    }
    process.exit(process.exitCode ?? 0);
}

main().catch((err) => {
    console.error('[load-test] Fatal error:', err);
    process.exit(1);
});
