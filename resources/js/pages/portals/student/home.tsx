import { Deferred, Head, Link } from '@inertiajs/react';
import {
    Award,
    BookOpen,
    CalendarClock,
    CheckCircle2,
    ClipboardCheck,
    ClipboardList,
    Clock,
    Download,
    ExternalLink,
    FileText,
    GraduationCap,
    IdCard,
    UserCheck,
} from 'lucide-react';
import { ExamCountdownBanner, type ExamTimetableItem } from '@/components/examinations/exam-countdown-banner';
import { PageHeader } from '@/components/shared/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Skeleton } from '@/components/ui/skeleton';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import type { TranslationKey } from '@/i18n/en';
import { useLocale } from '@/lib/i18n';
import type { StudentHomeworkItem, StudentProfile } from './types';
import { formatDateTime, pickLocale } from './types';

type ScheduleEntry = {
    id: number;
    period_name_en: string;
    period_name_ar: string;
    start_time: string | null;
    end_time: string | null;
    subject_name_en: string | null;
    subject_name_ar: string | null;
    entry_type: string;
};

type AttendanceRecord = {
    id: number;
    date: string;
    status: string;
    remarks: string | null;
};

type AttendanceSummary = {
    present: number;
    absent: number;
    late: number;
    excused: number;
    total: number;
    rate: number;
};

type OnlineExamItem = {
    id: number;
    code: string;
    title: string;
    subject_name_en: string;
    subject_name_ar: string;
    duration_minutes: number | null;
    window_start_at: string | null;
    window_end_at: string | null;
    status: string;
    readiness_url: string;
};

type RecentSubmission = {
    id: number;
    homework_id: number;
    homework_title: string;
    subject_name_en: string;
    subject_name_ar: string;
    status: string;
    submitted_at: string | null;
    earned_score: number | null;
    max_score: number | null;
};

type ShortcutItem = {
    key: string;
    href: string;
};

type RecentResourceItem = {
    id: number;
    title: string;
    type: string;
    subject_name_en: string;
    subject_name_ar: string;
    lesson_title: string;
    external_url: string | null;
    download_url: string | null;
    created_at: string | null;
};

type Props = {
    student: StudentProfile;
    today_schedule: ScheduleEntry[];
    today_attendance: AttendanceRecord | null;
    attendance_summary: AttendanceSummary;
    upcoming_homework: StudentHomeworkItem[];
    upcoming_online_exams: OnlineExamItem[];
    recent_submissions: RecentSubmission[];
    shortcuts: ShortcutItem[];
    server_time?: string;
    recent_resources?: RecentResourceItem[];
    exam_timetable?: ExamTimetableItem[];
};

const SHORTCUT_META: Record<string, { labelKey: TranslationKey; icon: typeof BookOpen }> = {
    subjects: { labelKey: 'navigation.student_subjects', icon: BookOpen },
    homework: { labelKey: 'navigation.student_homework', icon: ClipboardList },
    timetable: { labelKey: 'navigation.student_timetable', icon: CalendarClock },
    attendance: { labelKey: 'navigation.student_attendance', icon: UserCheck },
    online_exams: { labelKey: 'navigation.student_online_exams', icon: ClipboardCheck },
    exam_card: { labelKey: 'navigation.student_exam_card', icon: IdCard },
    results: { labelKey: 'navigation.student_results', icon: Award },
    teachers: { labelKey: 'navigation.student_teachers', icon: GraduationCap },
};

export default function StudentHomePage({
    student,
    today_schedule,
    today_attendance,
    attendance_summary,
    upcoming_homework,
    upcoming_online_exams,
    recent_submissions,
    shortcuts,
    server_time,
    recent_resources = [],
    exam_timetable = [],
}: Props) {
    const { t, locale } = useLocale();
    const isAr = locale === 'ar';

    useBreadcrumbs([{ title: t('student_portal.title'), href: '/portal/student' }]);

    const studentName = pickLocale(isAr, student.full_name_en, student.full_name_ar);
    const gradeLabel = pickLocale(isAr, student.grade_level_en, student.grade_level_ar);
    const classLabel = pickLocale(isAr, student.class_name_en, student.class_name_ar);
    const yearLabel = pickLocale(isAr, student.academic_year_en, student.academic_year_ar);

    const attendanceStatusKey = (status: string): TranslationKey => {
        switch (status) {
            case 'present':
                return 'student_portal.status_present';
            case 'absent':
                return 'student_portal.status_absent';
            case 'late':
                return 'student_portal.status_late';
            default:
                return 'student_portal.status_excused';
        }
    };

    const attendanceBadgeVariant = (status: string): 'default' | 'destructive' | 'secondary' | 'outline' => {
        if (status === 'present') return 'default';
        if (status === 'absent') return 'destructive';
        return 'secondary';
    };

    return (
        <div className="space-y-6">
            <Head title={t('student_portal.home_title')} />

            <PageHeader
                title={t('student_portal.home_title')}
                description={t('student_portal.home_subtitle')}
            />

            {/* Clean Student Banner */}
            <Card className="border-primary/20 bg-primary/5">
                <CardContent className="flex flex-col gap-4 p-5 sm:flex-row sm:items-center sm:justify-between">
                    <div className="space-y-1">
                        <h2 className="text-xl font-semibold tracking-tight">{studentName}</h2>
                        <div className="flex flex-wrap items-center gap-2 text-sm text-muted-foreground">
                            {student.student_number && (
                                <Badge variant="outline">
                                    {t('student_portal.student_number')}: {student.student_number}
                                </Badge>
                            )}
                            {(gradeLabel || classLabel) && (
                                <Badge variant="secondary">
                                    {[gradeLabel, classLabel].filter(Boolean).join(' • ')}
                                </Badge>
                            )}
                            {yearLabel && (
                                <Badge variant="outline">
                                    {t('student_portal.academic_year')}: {yearLabel}
                                </Badge>
                            )}
                        </div>
                    </div>

                    <div className="flex items-center gap-4 rounded-lg border bg-background px-4 py-3">
                        <div>
                            <p className="text-xs text-muted-foreground">{t('student_portal.today_attendance')}</p>
                            {today_attendance ? (
                                <Badge variant={attendanceBadgeVariant(today_attendance.status)} className="mt-1">
                                    {t(attendanceStatusKey(today_attendance.status))}
                                </Badge>
                            ) : (
                                <p className="mt-1 text-xs font-medium text-muted-foreground">
                                    {t('student_portal.attendance_not_recorded')}
                                </p>
                            )}
                        </div>
                        <div className="h-8 w-px bg-border" />
                        <div>
                            <p className="text-xs text-muted-foreground">{t('student_portal.monthly_attendance_rate')}</p>
                            <p className="mt-0.5 text-lg font-bold text-primary">{attendance_summary.rate}%</p>
                        </div>
                    </div>
                </CardContent>
            </Card>

            {/* Quick Shortcuts */}
            <div className="grid grid-cols-2 gap-3 sm:grid-cols-4 lg:grid-cols-8">
                {shortcuts.map((sc) => {
                    const meta = SHORTCUT_META[sc.key];
                    if (!meta) return null;
                    const Icon = meta.icon;
                    return (
                        <Link
                            key={sc.key}
                            href={sc.href}
                            className="flex flex-col items-center justify-center gap-2 rounded-xl border bg-card p-3 text-center transition hover:border-primary/40 hover:bg-accent/50"
                        >
                            <div className="flex size-9 items-center justify-center rounded-lg bg-primary/10 text-primary">
                                <Icon className="size-4" />
                            </div>
                            <span className="text-xs font-medium leading-tight">{t(meta.labelKey)}</span>
                        </Link>
                    );
                })}
            </div>

            {/* Main Grid */}
            <div className="grid gap-6 lg:grid-cols-2">
                {/* Today's Schedule */}
                <Card>
                    <CardHeader className="flex flex-row items-center justify-between space-y-0 pb-3">
                        <CardTitle className="flex items-center gap-2 text-base">
                            <CalendarClock className="size-4 text-primary" />
                            {t('student_portal.today_schedule')}
                        </CardTitle>
                        <Button variant="ghost" size="sm" asChild>
                            <Link href="/portal/student/timetable">{t('student_portal.view_all')}</Link>
                        </Button>
                    </CardHeader>
                    <CardContent>
                        {today_schedule.length === 0 ? (
                            <p className="py-6 text-center text-sm text-muted-foreground">
                                {t('student_portal.no_classes_today')}
                            </p>
                        ) : (
                            <div className="space-y-2.5">
                                {today_schedule.map((entry) => (
                                    <div
                                        key={entry.id}
                                        className="flex items-center justify-between gap-3 rounded-lg border p-3"
                                    >
                                        <div className="min-w-0">
                                            <p className="truncate font-medium">
                                                {pickLocale(isAr, entry.subject_name_en, entry.subject_name_ar) ||
                                                    pickLocale(isAr, entry.period_name_en, entry.period_name_ar)}
                                            </p>
                                            <p className="text-xs text-muted-foreground">
                                                {pickLocale(isAr, entry.period_name_en, entry.period_name_ar)}
                                            </p>
                                        </div>
                                        {(entry.start_time || entry.end_time) && (
                                            <Badge variant="outline" className="shrink-0 font-mono text-xs">
                                                <Clock className="me-1 size-3" />
                                                {entry.start_time ?? ''}
                                                {entry.end_time ? ` - ${entry.end_time}` : ''}
                                            </Badge>
                                        )}
                                    </div>
                                ))}
                            </div>
                        )}
                    </CardContent>
                </Card>

                {/* Upcoming Homework */}
                <Card>
                    <CardHeader className="flex flex-row items-center justify-between space-y-0 pb-3">
                        <CardTitle className="flex items-center gap-2 text-base">
                            <ClipboardList className="size-4 text-primary" />
                            {t('student_portal.upcoming_homework')}
                        </CardTitle>
                        <Button variant="ghost" size="sm" asChild>
                            <Link href="/portal/student/homework">{t('student_portal.view_all')}</Link>
                        </Button>
                    </CardHeader>
                    <CardContent>
                        {upcoming_homework.length === 0 ? (
                            <p className="py-6 text-center text-sm text-muted-foreground">
                                {t('student_portal.no_upcoming_homework')}
                            </p>
                        ) : (
                            <div className="space-y-2.5">
                                {upcoming_homework.map((hw) => (
                                    <div
                                        key={hw.id}
                                        className="flex items-start justify-between gap-3 rounded-lg border p-3"
                                    >
                                        <div className="min-w-0">
                                            <p className="truncate font-medium">{hw.title}</p>
                                            <p className="text-xs text-muted-foreground">
                                                {pickLocale(isAr, hw.subject_name_en, hw.subject_name_ar)}
                                            </p>
                                        </div>
                                        <div className="shrink-0 text-end">
                                            <Badge
                                                variant={hw.deadline_status === 'overdue' ? 'destructive' : 'secondary'}
                                            >
                                                {hw.due_at
                                                    ? formatDateTime(hw.due_at, locale)
                                                    : t('student_portal.no_due_date')}
                                            </Badge>
                                        </div>
                                    </div>
                                ))}
                            </div>
                        )}
                    </CardContent>
                </Card>

                {/* Upcoming Online Exams */}
                <Card>
                    <CardHeader className="flex flex-row items-center justify-between space-y-0 pb-3">
                        <CardTitle className="flex items-center gap-2 text-base">
                            <ClipboardCheck className="size-4 text-primary" />
                            {t('student_portal.upcoming_online_exams')}
                        </CardTitle>
                        <Button variant="ghost" size="sm" asChild>
                            <Link href="/examinations/online">{t('student_portal.view_all')}</Link>
                        </Button>
                    </CardHeader>
                    <CardContent>
                        {upcoming_online_exams.length === 0 ? (
                            <p className="py-6 text-center text-sm text-muted-foreground">
                                {t('student_portal.no_upcoming_exams')}
                            </p>
                        ) : (
                            <div className="space-y-2.5">
                                {upcoming_online_exams.map((exam) => (
                                    <div
                                        key={exam.id}
                                        className="flex items-center justify-between gap-3 rounded-lg border p-3"
                                    >
                                        <div className="min-w-0">
                                            <p className="truncate font-medium">{exam.title}</p>
                                            <p className="text-xs text-muted-foreground">
                                                {pickLocale(isAr, exam.subject_name_en, exam.subject_name_ar)}
                                                {exam.duration_minutes
                                                    ? ` • ${exam.duration_minutes} ${t('student_portal.minutes_short')}`
                                                    : ''}
                                            </p>
                                        </div>
                                        <Button size="sm" variant="outline" asChild>
                                            <Link href={exam.readiness_url}>{t('student_portal.open_exam')}</Link>
                                        </Button>
                                    </div>
                                ))}
                            </div>
                        )}
                    </CardContent>
                </Card>

                {/* Recent Submissions */}
                <Card>
                    <CardHeader className="flex flex-row items-center justify-between space-y-0 pb-3">
                        <CardTitle className="flex items-center gap-2 text-base">
                            <CheckCircle2 className="size-4 text-primary" />
                            {t('student_portal.recent_submissions')}
                        </CardTitle>
                        <Button variant="ghost" size="sm" asChild>
                            <Link href="/portal/student/homework?status=submitted">{t('student_portal.view_all')}</Link>
                        </Button>
                    </CardHeader>
                    <CardContent>
                        {recent_submissions.length === 0 ? (
                            <p className="py-6 text-center text-sm text-muted-foreground">
                                {t('student_portal.no_recent_submissions')}
                            </p>
                        ) : (
                            <div className="space-y-2.5">
                                {recent_submissions.map((sub) => (
                                    <div
                                        key={sub.id}
                                        className="flex items-center justify-between gap-3 rounded-lg border p-3"
                                    >
                                        <div className="min-w-0">
                                            <p className="truncate font-medium">{sub.homework_title}</p>
                                            <p className="text-xs text-muted-foreground">
                                                {pickLocale(isAr, sub.subject_name_en, sub.subject_name_ar)}
                                                {sub.submitted_at ? ` • ${formatDateTime(sub.submitted_at, locale)}` : ''}
                                            </p>
                                        </div>
                                        <div className="shrink-0">
                                            {sub.earned_score !== null ? (
                                                <Badge variant="default">
                                                    {sub.earned_score}
                                                    {sub.max_score ? ` / ${sub.max_score}` : ''}
                                                </Badge>
                                            ) : (
                                                <Badge variant="secondary">
                                                    {t('student_portal.sub_submitted')}
                                                </Badge>
                                            )}
                                        </div>
                                    </div>
                                ))}
                            </div>
                        )}
                    </CardContent>
                </Card>
            </div>
            {/* SP-1 & SP-2: Deferred Exam Countdown & Recent Published Learning Resources */}
            {server_time && (
                <Deferred data="exam_timetable" fallback={<Skeleton className="h-24 w-full rounded-xl" />}>
                    {exam_timetable.length > 0 && (
                        <ExamCountdownBanner entries={exam_timetable} serverTime={server_time} />
                    )}
                </Deferred>
            )}

            <Deferred data="recent_resources" fallback={<Skeleton className="h-36 w-full rounded-xl" />}>
                {recent_resources.length > 0 && (
                    <Card data-test="student-recent-resources">
                        <CardHeader className="pb-3">
                            <CardTitle className="flex items-center gap-2 text-base">
                                <FileText className="size-4 text-primary" />
                                {isAr ? 'أحدث المصادر التعليمية المنشورة' : 'Recent Learning Resources'}
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="grid gap-2.5 sm:grid-cols-2">
                            {recent_resources.map((res) => (
                                <div
                                    key={res.id}
                                    className="flex items-center justify-between gap-3 rounded-lg border p-3"
                                >
                                    <div className="min-w-0">
                                        <p className="truncate text-sm font-medium">{res.title}</p>
                                        <p className="truncate text-xs text-muted-foreground">
                                            {pickLocale(isAr, res.subject_name_en, res.subject_name_ar)}
                                            {res.lesson_title ? ` • ${res.lesson_title}` : ''}
                                        </p>
                                    </div>
                                    <div className="shrink-0">
                                        {res.download_url ? (
                                            <Button variant="outline" size="sm" asChild>
                                                <a href={res.download_url}>
                                                    <Download className="me-1 size-3.5" />
                                                    {isAr ? 'تحميل' : 'Download'}
                                                </a>
                                            </Button>
                                        ) : res.external_url ? (
                                            <Button variant="outline" size="sm" asChild>
                                                <a href={res.external_url} target="_blank" rel="noreferrer">
                                                    <ExternalLink className="me-1 size-3.5" />
                                                    {isAr ? 'فتح' : 'Open'}
                                                </a>
                                            </Button>
                                        ) : null}
                                    </div>
                                </div>
                            ))}
                        </CardContent>
                    </Card>
                )}
            </Deferred>
        </div>
    );
}
