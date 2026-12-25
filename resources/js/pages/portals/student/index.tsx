import { Head, router, useForm } from '@inertiajs/react';
import {
    Award,
    Bell,
    BookOpen,
    Calendar,
    CalendarCheck,
    Clock,
    Download,
    ExternalLink,
    FileText,
    GraduationCap,
    History,
    Home,
    MoreHorizontal,
    User,
} from 'lucide-react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import { PageHeader } from '@/components/shared/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Switch } from '@/components/ui/switch';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';
import { cn } from '@/lib/utils';

type StudentProfile = {
    id: number;
    student_number: string | null;
    full_name_en: string;
    full_name_ar: string;
    date_of_birth: string | null;
    gender: string | null;
    preferred_locale: string | null;
    academic_year_en: string | null;
    academic_year_ar: string | null;
    stage_name_en: string | null;
    stage_name_ar: string | null;
    grade_level_en: string | null;
    grade_level_ar: string | null;
    class_name_en: string | null;
    class_name_ar: string | null;
};

type HomeworkItem = {
    id: number;
    title: string;
    subject_name_en: string;
    subject_name_ar: string;
    due_at: string | null;
    max_score: number | null;
    submission_status: string;
    earned_score: number | null;
};

type LessonItem = {
    id: number;
    lesson_id: number;
    title: string;
    subject_name_en: string;
    subject_name_ar: string;
    published_at: string | null;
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

type TimetableItem = {
    id: number;
    period_name_en: string;
    period_name_ar: string;
    start_time: string | null;
    end_time: string | null;
    subject_name_en: string | null;
    subject_name_ar: string | null;
    entry_type: string;
};

type AttendanceCalendarDay = {
    date: string;
    status: 'present' | 'absent' | 'late' | 'excused' | null;
    record_id: number | null;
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

type AttendanceRecordItem = {
    id: number;
    date: string;
    status: string;
    remarks: string | null;
};

type TermResultItem = {
    id: number;
    academic_year_en: string;
    academic_year_ar: string;
    term_name_en: string;
    term_name_ar: string;
    percentage: number;
    grade_label: string | null;
    passed: boolean;
    class_rank: number | null;
};

type AnnualResultItem = {
    id: number;
    academic_year_en: string;
    academic_year_ar: string;
    percentage: number;
    grade_label: string | null;
    passed: boolean;
    academic_decision: string | null;
    class_rank: number | null;
};

type SubjectResultItem = {
    id: number;
    subject_name_en: string;
    subject_name_ar: string;
    term_name_en: string | null;
    term_name_ar: string | null;
    final_score: number;
    max_score: number;
    percentage: number;
    grade_label: string | null;
    passed: boolean;
};

type DocumentItem = {
    id: number;
    document_number: string;
    document_type: string;
    title_en: string;
    title_ar: string;
    academic_year_en: string;
    academic_year_ar: string;
    issued_at: string;
    download_url: string;
};

type AcademicHistoryYear = {
    academic_year_id: number;
    academic_year_en: string;
    academic_year_ar: string;
    grade_level_en: string;
    grade_level_ar: string;
    class_name_en: string | null;
    class_name_ar: string | null;
    enrollment_status: string;
    annual_result: {
        id: number;
        percentage: number;
        grade_label: string | null;
        passed: boolean;
        academic_decision: string | null;
        class_rank: number | null;
        status: string;
    } | null;
    promotion: {
        decision: string;
        is_override: boolean;
        to_grade_level_en: string | null;
        to_grade_level_ar: string | null;
    } | null;
};

type NotificationPreferences = {
    digest_enabled: boolean;
    attendance_alerts: boolean;
    homework_alerts: boolean;
    exam_alerts: boolean;
    result_alerts: boolean;
};

type NotificationItem = {
    id: string;
    type: string;
    data: Record<string, unknown>;
    read_at: string | null;
    created_at: string | null;
};

type StudentTab = 'home' | 'learning' | 'attendance' | 'results' | 'more';

type Props = {
    tab: StudentTab;
    month: string;
    student: StudentProfile;
    home: {
        upcoming_homework: HomeworkItem[];
        upcoming_exams: OnlineExamItem[];
        today_timetable: TimetableItem[];
        recent_attendance_summary: AttendanceSummary;
        newly_published_results: TermResultItem[];
    };
    learning: {
        lessons: LessonItem[];
        homework: HomeworkItem[];
    };
    attendance: {
        month: string;
        calendar_days: AttendanceCalendarDay[];
        summary: AttendanceSummary;
        records: AttendanceRecordItem[];
    };
    results: {
        term_results: TermResultItem[];
        annual_results: AnnualResultItem[];
        subject_results: SubjectResultItem[];
        documents: DocumentItem[];
        online_exams: OnlineExamItem[];
    };
    more: {
        academic_history: {
            student_id: number;
            student_code: string;
            student_name_en: string;
            student_name_ar: string;
            years: AcademicHistoryYear[];
        };
        profile: StudentProfile;
        preferences: NotificationPreferences;
        notifications: NotificationItem[];
    };
};

function dayStatusClass(status: AttendanceCalendarDay['status']): string {
    switch (status) {
        case 'present':
            return 'border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300';
        case 'absent':
            return 'border-rose-200 bg-rose-50 text-rose-800 dark:border-rose-900 dark:bg-rose-950/40 dark:text-rose-300';
        case 'late':
            return 'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-300';
        case 'excused':
            return 'border-sky-200 bg-sky-50 text-sky-800 dark:border-sky-900 dark:bg-sky-950/40 dark:text-sky-300';
        default:
            return 'border-border bg-muted/20 text-muted-foreground';
    }
}

export default function StudentPortalIndex({ tab, month, student, home, learning, attendance, results, more }: Props) {
    const { t, locale } = useLocale();
    const isAr = locale === 'ar';
    const [activeTab, setActiveTab] = useState<StudentTab>(tab);

    useBreadcrumbs([{ title: t('portals.student.title'), href: '/portal/student' }]);

    const prefsForm = useForm<NotificationPreferences>({
        digest_enabled: more.preferences.digest_enabled,
        attendance_alerts: more.preferences.attendance_alerts,
        homework_alerts: more.preferences.homework_alerts,
        exam_alerts: more.preferences.exam_alerts,
        result_alerts: more.preferences.result_alerts,
    });

    const handleTabChange = (nextTab: StudentTab) => {
        setActiveTab(nextTab);
        router.get('/portal/student', { tab: nextTab, month }, { preserveState: true, preserveScroll: true, replace: true });
    };

    const handleMonthChange = (nextMonth: string) => {
        router.get('/portal/student', { tab: 'attendance', month: nextMonth }, { preserveState: true, preserveScroll: true });
    };

    const handleSavePreferences = (e: FormEvent) => {
        e.preventDefault();
        prefsForm.post('/portal/student/preferences', { preserveScroll: true });
    };

    const studentName = isAr ? student.full_name_ar : student.full_name_en;
    const className = isAr ? student.class_name_ar : student.class_name_en;
    const gradeName = isAr ? student.grade_level_ar : student.grade_level_en;

    const tabs: Array<{ id: StudentTab; label: string; icon: typeof Home }> = [
        { id: 'home', label: t('portals.tabs.home'), icon: Home },
        { id: 'learning', label: t('portals.tabs.learning'), icon: BookOpen },
        { id: 'attendance', label: t('portals.tabs.attendance'), icon: CalendarCheck },
        { id: 'results', label: t('portals.tabs.results'), icon: Award },
        { id: 'more', label: t('portals.tabs.more'), icon: MoreHorizontal },
    ];

    return (
        <div className="pb-20 md:pb-6">
            <Head title={t('portals.student.title')} />
            <PageHeader
                title={studentName || t('portals.student.title')}
                description={[gradeName, className].filter(Boolean).join(' · ') || t('portals.student.subtitle')}
            />

            {/* Desktop Tab Bar */}
            <div className="mb-6 hidden flex-wrap gap-2 border-b pb-3 md:flex">
                {tabs.map((item) => {
                    const Icon = item.icon;
                    return (
                        <Button
                            key={item.id}
                            variant={activeTab === item.id ? 'default' : 'ghost'}
                            size="sm"
                            onClick={() => handleTabChange(item.id)}
                            className="gap-2"
                        >
                            <Icon className="size-4" />
                            {item.label}
                        </Button>
                    );
                })}
            </div>

            {/* HOME TAB */}
            {activeTab === 'home' && (
                <div className="space-y-6">
                    {/* Attendance Summary KPI Strip */}
                    <div className="grid grid-cols-2 gap-3 sm:grid-cols-4">
                        <Card>
                            <CardContent className="pt-4">
                                <p className="text-xs text-muted-foreground">{t('portals.attendance.rate')}</p>
                                <p className="mt-1 text-2xl font-bold">{home.recent_attendance_summary.rate}%</p>
                            </CardContent>
                        </Card>
                        <Card>
                            <CardContent className="pt-4">
                                <p className="text-xs text-muted-foreground">{t('portals.attendance.present')}</p>
                                <p className="mt-1 text-2xl font-bold text-emerald-600">{home.recent_attendance_summary.present}</p>
                            </CardContent>
                        </Card>
                        <Card>
                            <CardContent className="pt-4">
                                <p className="text-xs text-muted-foreground">{t('portals.attendance.absent')}</p>
                                <p className="mt-1 text-2xl font-bold text-rose-600">{home.recent_attendance_summary.absent}</p>
                            </CardContent>
                        </Card>
                        <Card>
                            <CardContent className="pt-4">
                                <p className="text-xs text-muted-foreground">{t('portals.attendance.late')}</p>
                                <p className="mt-1 text-2xl font-bold text-amber-600">{home.recent_attendance_summary.late}</p>
                            </CardContent>
                        </Card>
                    </div>

                    <div className="grid gap-4 lg:grid-cols-2">
                        {/* Homework Due */}
                        <Card>
                            <CardHeader>
                                <CardTitle className="flex items-center gap-2 text-base">
                                    <BookOpen className="size-4 text-primary" />
                                    {t('portals.home.homework_due')}
                                </CardTitle>
                            </CardHeader>
                            <CardContent className="space-y-3">
                                {home.upcoming_homework.length === 0 ? (
                                    <p className="text-sm text-muted-foreground">{t('portals.home.no_homework')}</p>
                                ) : (
                                    home.upcoming_homework.map((hw) => (
                                        <div key={hw.id} className="flex items-center justify-between gap-3 rounded-lg border p-3">
                                            <div className="min-w-0">
                                                <p className="truncate font-medium">{hw.title}</p>
                                                <p className="text-xs text-muted-foreground">
                                                    {isAr ? hw.subject_name_ar : hw.subject_name_en}
                                                    {hw.due_at ? ` · ${t('portals.learning.due')}: ${hw.due_at}` : ''}
                                                </p>
                                            </div>
                                            <Badge variant="secondary">{hw.submission_status}</Badge>
                                        </div>
                                    ))
                                )}
                            </CardContent>
                        </Card>

                        {/* Upcoming Online Exams */}
                        <Card>
                            <CardHeader>
                                <CardTitle className="flex items-center gap-2 text-base">
                                    <GraduationCap className="size-4 text-primary" />
                                    {t('portals.home.upcoming_exams')}
                                </CardTitle>
                            </CardHeader>
                            <CardContent className="space-y-3">
                                {home.upcoming_exams.length === 0 ? (
                                    <p className="text-sm text-muted-foreground">{t('portals.home.no_exams')}</p>
                                ) : (
                                    home.upcoming_exams.map((exam) => (
                                        <div key={exam.id} className="flex items-center justify-between gap-3 rounded-lg border p-3">
                                            <div className="min-w-0">
                                                <p className="truncate font-medium">{exam.title}</p>
                                                <p className="text-xs text-muted-foreground">
                                                    {isAr ? exam.subject_name_ar : exam.subject_name_en}
                                                </p>
                                            </div>
                                            <Button size="sm" asChild>
                                                <a href={exam.readiness_url}>
                                                    {t('portals.home.start_exam')}
                                                    <ExternalLink className="ms-1 size-3.5" />
                                                </a>
                                            </Button>
                                        </div>
                                    ))
                                )}
                            </CardContent>
                        </Card>

                        {/* Today's Timetable */}
                        <Card>
                            <CardHeader>
                                <CardTitle className="flex items-center gap-2 text-base">
                                    <Clock className="size-4 text-primary" />
                                    {t('portals.home.today_timetable')}
                                </CardTitle>
                            </CardHeader>
                            <CardContent className="space-y-2">
                                {home.today_timetable.length === 0 ? (
                                    <p className="text-sm text-muted-foreground">{t('portals.home.no_timetable')}</p>
                                ) : (
                                    home.today_timetable.map((slot) => (
                                        <div key={slot.id} className="flex items-center justify-between rounded-lg border px-3 py-2 text-sm">
                                            <div>
                                                <span className="font-medium">{isAr ? slot.period_name_ar : slot.period_name_en}</span>
                                                <span className="mx-2 text-muted-foreground">·</span>
                                                <span>{isAr ? slot.subject_name_ar : slot.subject_name_en}</span>
                                            </div>
                                            {slot.start_time && (
                                                <span className="text-xs text-muted-foreground">
                                                    {slot.start_time} - {slot.end_time}
                                                </span>
                                            )}
                                        </div>
                                    ))
                                )}
                            </CardContent>
                        </Card>

                        {/* Newly Published Results */}
                        <Card>
                            <CardHeader>
                                <CardTitle className="flex items-center gap-2 text-base">
                                    <Award className="size-4 text-primary" />
                                    {t('portals.home.newly_published_results')}
                                </CardTitle>
                            </CardHeader>
                            <CardContent className="space-y-2">
                                {home.newly_published_results.length === 0 ? (
                                    <p className="text-sm text-muted-foreground">{t('portals.home.no_results')}</p>
                                ) : (
                                    home.newly_published_results.map((res) => (
                                        <div key={res.id} className="flex items-center justify-between rounded-lg border p-3">
                                            <div>
                                                <p className="font-medium">{isAr ? res.term_name_ar : res.term_name_en}</p>
                                                <p className="text-xs text-muted-foreground">
                                                    {isAr ? res.academic_year_ar : res.academic_year_en}
                                                </p>
                                            </div>
                                            <div className="text-end">
                                                <p className="font-bold">{res.percentage}%</p>
                                                {res.grade_label && <Badge variant="outline">{res.grade_label}</Badge>}
                                            </div>
                                        </div>
                                    ))
                                )}
                            </CardContent>
                        </Card>
                    </div>
                </div>
            )}

            {/* LEARNING TAB */}
            {activeTab === 'learning' && (
                <div className="grid gap-6 lg:grid-cols-2">
                    <Card>
                        <CardHeader>
                            <CardTitle className="text-base">{t('portals.learning.lessons')}</CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-3">
                            {learning.lessons.length === 0 ? (
                                <p className="text-sm text-muted-foreground">{t('portals.learning.no_lessons')}</p>
                            ) : (
                                learning.lessons.map((lesson) => (
                                    <div key={lesson.id} className="rounded-lg border p-3">
                                        <p className="font-medium">{lesson.title}</p>
                                        <p className="text-xs text-muted-foreground">
                                            {isAr ? lesson.subject_name_ar : lesson.subject_name_en}
                                        </p>
                                    </div>
                                ))
                            )}
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <CardTitle className="text-base">{t('portals.learning.homework')}</CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-3">
                            {learning.homework.length === 0 ? (
                                <p className="text-sm text-muted-foreground">{t('portals.learning.no_homework')}</p>
                            ) : (
                                learning.homework.map((hw) => (
                                    <div key={hw.id} className="flex items-center justify-between gap-3 rounded-lg border p-3">
                                        <div className="min-w-0">
                                            <p className="truncate font-medium">{hw.title}</p>
                                            <p className="text-xs text-muted-foreground">
                                                {isAr ? hw.subject_name_ar : hw.subject_name_en}
                                                {hw.due_at ? ` · ${t('portals.learning.due')}: ${hw.due_at}` : ''}
                                            </p>
                                        </div>
                                        <div className="flex shrink-0 flex-col items-end gap-1">
                                            <Badge variant="secondary">{hw.submission_status}</Badge>
                                            {hw.earned_score !== null && (
                                                <span className="text-xs font-medium">
                                                    {t('portals.learning.score')}: {hw.earned_score}/{hw.max_score}
                                                </span>
                                            )}
                                        </div>
                                    </div>
                                ))
                            )}
                        </CardContent>
                    </Card>
                </div>
            )}

            {/* ATTENDANCE TAB */}
            {activeTab === 'attendance' && (
                <div className="space-y-6">
                    <div className="flex flex-wrap items-center justify-between gap-3">
                        <div className="flex items-center gap-2">
                            <Label htmlFor="student-attendance-month">{t('portals.attendance.month')}</Label>
                            <Input
                                id="student-attendance-month"
                                type="month"
                                value={attendance.month}
                                onChange={(e) => handleMonthChange(e.target.value)}
                                className="w-44"
                            />
                        </div>
                        <div className="flex flex-wrap gap-2 text-xs">
                            <Badge variant="outline">{t('portals.attendance.rate')}: {attendance.summary.rate}%</Badge>
                            <Badge variant="outline">{t('portals.attendance.present')}: {attendance.summary.present}</Badge>
                            <Badge variant="outline">{t('portals.attendance.absent')}: {attendance.summary.absent}</Badge>
                            <Badge variant="outline">{t('portals.attendance.late')}: {attendance.summary.late}</Badge>
                        </div>
                    </div>

                    <Card>
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2 text-base">
                                <Calendar className="size-4 text-primary" />
                                {t('portals.attendance.calendar')}
                            </CardTitle>
                        </CardHeader>
                        <CardContent>
                            <div className="grid grid-cols-7 gap-2">
                                {attendance.calendar_days.map((day) => (
                                    <div
                                        key={day.date}
                                        className={cn(
                                            'flex flex-col items-center justify-center rounded-md border p-2 text-center text-xs',
                                            dayStatusClass(day.status),
                                        )}
                                    >
                                        <span className="font-semibold">{day.date.slice(-2)}</span>
                                        {day.status && <span className="mt-0.5 truncate text-[10px] capitalize">{day.status}</span>}
                                    </div>
                                ))}
                            </div>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <CardTitle className="text-base">{t('portals.attendance.history')}</CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-2">
                            {attendance.records.length === 0 ? (
                                <p className="text-sm text-muted-foreground">{t('portals.attendance.no_records')}</p>
                            ) : (
                                attendance.records.map((rec) => (
                                    <div key={rec.id} className="flex items-center justify-between rounded-lg border px-3 py-2 text-sm">
                                        <span>{rec.date}</span>
                                        <div className="flex items-center gap-2">
                                            {rec.remarks && <span className="text-xs text-muted-foreground">{rec.remarks}</span>}
                                            <Badge variant="outline">{rec.status}</Badge>
                                        </div>
                                    </div>
                                ))
                            )}
                        </CardContent>
                    </Card>
                </div>
            )}

            {/* RESULTS TAB */}
            {activeTab === 'results' && (
                <div className="space-y-6">
                    {/* Downloadable Report Cards */}
                    <Card>
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2 text-base">
                                <FileText className="size-4 text-primary" />
                                {t('portals.results.report_cards')}
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-2">
                            {results.documents.length === 0 ? (
                                <p className="text-sm text-muted-foreground">{t('portals.results.no_documents')}</p>
                            ) : (
                                results.documents.map((doc) => (
                                    <div key={doc.id} className="flex items-center justify-between gap-3 rounded-lg border p-3">
                                        <div>
                                            <p className="font-medium">{isAr ? doc.title_ar : doc.title_en}</p>
                                            <p className="text-xs text-muted-foreground">
                                                {doc.document_number} · {isAr ? doc.academic_year_ar : doc.academic_year_en}
                                            </p>
                                        </div>
                                        <Button size="sm" variant="outline" asChild>
                                            <a href={doc.download_url}>
                                                <Download className="me-1.5 size-4" />
                                                {t('portals.results.download_pdf')}
                                            </a>
                                        </Button>
                                    </div>
                                ))
                            )}
                        </CardContent>
                    </Card>

                    {/* Term & Annual Results */}
                    <div className="grid gap-4 lg:grid-cols-2">
                        <Card>
                            <CardHeader>
                                <CardTitle className="text-base">{t('portals.results.term_results')}</CardTitle>
                            </CardHeader>
                            <CardContent className="space-y-2">
                                {results.term_results.length === 0 ? (
                                    <p className="text-sm text-muted-foreground">{t('portals.home.no_results')}</p>
                                ) : (
                                    results.term_results.map((res) => (
                                        <div key={res.id} className="flex items-center justify-between rounded-lg border p-3">
                                            <div>
                                                <p className="font-medium">{isAr ? res.term_name_ar : res.term_name_en}</p>
                                                <p className="text-xs text-muted-foreground">
                                                    {isAr ? res.academic_year_ar : res.academic_year_en}
                                                </p>
                                            </div>
                                            <div className="text-end">
                                                <p className="font-bold">{res.percentage}%</p>
                                                <Badge variant={res.passed ? 'default' : 'destructive'}>
                                                    {res.passed ? t('portals.results.passed') : t('portals.results.failed')}
                                                </Badge>
                                            </div>
                                        </div>
                                    ))
                                )}
                            </CardContent>
                        </Card>

                        <Card>
                            <CardHeader>
                                <CardTitle className="text-base">{t('portals.results.annual_results')}</CardTitle>
                            </CardHeader>
                            <CardContent className="space-y-2">
                                {results.annual_results.length === 0 ? (
                                    <p className="text-sm text-muted-foreground">{t('portals.home.no_results')}</p>
                                ) : (
                                    results.annual_results.map((res) => (
                                        <div key={res.id} className="flex items-center justify-between rounded-lg border p-3">
                                            <div>
                                                <p className="font-medium">{isAr ? res.academic_year_ar : res.academic_year_en}</p>
                                                {res.academic_decision && (
                                                    <p className="text-xs text-muted-foreground">{res.academic_decision}</p>
                                                )}
                                            </div>
                                            <div className="text-end">
                                                <p className="font-bold">{res.percentage}%</p>
                                                {res.grade_label && <Badge variant="outline">{res.grade_label}</Badge>}
                                            </div>
                                        </div>
                                    ))
                                )}
                            </CardContent>
                        </Card>
                    </div>

                    {/* Subject Results */}
                    <Card>
                        <CardHeader>
                            <CardTitle className="text-base">{t('portals.results.subject_results')}</CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-2">
                            {results.subject_results.length === 0 ? (
                                <p className="text-sm text-muted-foreground">{t('portals.results.no_subjects')}</p>
                            ) : (
                                results.subject_results.map((sub) => (
                                    <div key={sub.id} className="flex items-center justify-between rounded-lg border px-3 py-2 text-sm">
                                        <div>
                                            <p className="font-medium">{isAr ? sub.subject_name_ar : sub.subject_name_en}</p>
                                            {(sub.term_name_en || sub.term_name_ar) && (
                                                <p className="text-xs text-muted-foreground">
                                                    {isAr ? sub.term_name_ar : sub.term_name_en}
                                                </p>
                                            )}
                                        </div>
                                        <div className="flex items-center gap-3">
                                            <span>
                                                {sub.final_score}/{sub.max_score} ({sub.percentage}%)
                                            </span>
                                            {sub.grade_label && <Badge variant="secondary">{sub.grade_label}</Badge>}
                                        </div>
                                    </div>
                                ))
                            )}
                        </CardContent>
                    </Card>

                    {/* Online Exams Entry */}
                    {results.online_exams.length > 0 && (
                        <Card>
                            <CardHeader>
                                <CardTitle className="text-base">{t('portals.results.online_exams')}</CardTitle>
                            </CardHeader>
                            <CardContent className="space-y-2">
                                {results.online_exams.map((exam) => (
                                    <div key={exam.id} className="flex items-center justify-between rounded-lg border p-3">
                                        <div>
                                            <p className="font-medium">{exam.title}</p>
                                            <p className="text-xs text-muted-foreground">
                                                {isAr ? exam.subject_name_ar : exam.subject_name_en}
                                            </p>
                                        </div>
                                        <Button size="sm" asChild>
                                            <a href={exam.readiness_url}>
                                                {t('portals.home.start_exam')}
                                                <ExternalLink className="ms-1 size-3.5" />
                                            </a>
                                        </Button>
                                    </div>
                                ))}
                            </CardContent>
                        </Card>
                    )}
                </div>
            )}

            {/* MORE TAB */}
            {activeTab === 'more' && (
                <div className="grid gap-6 lg:grid-cols-2">
                    {/* Read-Only Profile */}
                    <Card>
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2 text-base">
                                <User className="size-4 text-primary" />
                                {t('portals.more.profile')}
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-2 text-sm">
                            <div className="flex justify-between border-b py-1.5">
                                <span className="text-muted-foreground">{t('portals.profile.student_number')}</span>
                                <span className="font-medium">{more.profile.student_number ?? '-'}</span>
                            </div>
                            <div className="flex justify-between border-b py-1.5">
                                <span className="text-muted-foreground">{t('portals.profile.academic_year')}</span>
                                <span className="font-medium">
                                    {(isAr ? more.profile.academic_year_ar : more.profile.academic_year_en) ?? '-'}
                                </span>
                            </div>
                            <div className="flex justify-between border-b py-1.5">
                                <span className="text-muted-foreground">{t('portals.profile.stage')}</span>
                                <span className="font-medium">
                                    {(isAr ? more.profile.stage_name_ar : more.profile.stage_name_en) ?? '-'}
                                </span>
                            </div>
                            <div className="flex justify-between border-b py-1.5">
                                <span className="text-muted-foreground">{t('portals.profile.grade')}</span>
                                <span className="font-medium">
                                    {(isAr ? more.profile.grade_level_ar : more.profile.grade_level_en) ?? '-'}
                                </span>
                            </div>
                            <div className="flex justify-between py-1.5">
                                <span className="text-muted-foreground">{t('portals.profile.class')}</span>
                                <span className="font-medium">
                                    {(isAr ? more.profile.class_name_ar : more.profile.class_name_en) ?? '-'}
                                </span>
                            </div>
                        </CardContent>
                    </Card>

                    {/* Notification Preferences */}
                    <Card>
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2 text-base">
                                <Bell className="size-4 text-primary" />
                                {t('portals.more.preferences')}
                            </CardTitle>
                        </CardHeader>
                        <CardContent>
                            <form onSubmit={handleSavePreferences} className="space-y-4">
                                {(
                                    [
                                        ['digest_enabled', 'portals.prefs.digest_enabled'],
                                        ['attendance_alerts', 'portals.prefs.attendance_alerts'],
                                        ['homework_alerts', 'portals.prefs.homework_alerts'],
                                        ['exam_alerts', 'portals.prefs.exam_alerts'],
                                        ['result_alerts', 'portals.prefs.result_alerts'],
                                    ] as const
                                ).map(([field, labelKey]) => (
                                    <div key={field} className="flex items-center justify-between gap-3">
                                        <Label htmlFor={`student-pref-${field}`}>{t(labelKey)}</Label>
                                        <Switch
                                            id={`student-pref-${field}`}
                                            checked={prefsForm.data[field]}
                                            onCheckedChange={(checked) => prefsForm.setData(field, checked)}
                                        />
                                    </div>
                                ))}
                                <Button type="submit" size="sm" disabled={prefsForm.processing}>
                                    {t('portals.prefs.save')}
                                </Button>
                            </form>
                        </CardContent>
                    </Card>

                    {/* Academic History */}
                    <Card>
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2 text-base">
                                <History className="size-4 text-primary" />
                                {t('portals.more.academic_history')}
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-3">
                            {more.academic_history.years.length === 0 ? (
                                <p className="text-sm text-muted-foreground">{t('portals.more.no_history')}</p>
                            ) : (
                                more.academic_history.years.map((yr) => (
                                    <div key={yr.academic_year_id} className="rounded-lg border p-3 text-sm">
                                        <div className="flex items-center justify-between">
                                            <p className="font-medium">{isAr ? yr.academic_year_ar : yr.academic_year_en}</p>
                                            <Badge variant="outline">{yr.enrollment_status}</Badge>
                                        </div>
                                        <p className="mt-1 text-xs text-muted-foreground">
                                            {isAr ? yr.grade_level_ar : yr.grade_level_en}
                                            {(isAr ? yr.class_name_ar : yr.class_name_en)
                                                ? ` · ${isAr ? yr.class_name_ar : yr.class_name_en}`
                                                : ''}
                                        </p>
                                        {yr.annual_result && (
                                            <p className="mt-1 text-xs font-medium">
                                                {yr.annual_result.percentage}% {yr.annual_result.grade_label ? `(${yr.annual_result.grade_label})` : ''}
                                            </p>
                                        )}
                                    </div>
                                ))
                            )}
                        </CardContent>
                    </Card>

                    {/* Notifications */}
                    <Card>
                        <CardHeader>
                            <CardTitle className="text-base">{t('portals.more.notifications')}</CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-2">
                            {more.notifications.length === 0 ? (
                                <p className="text-sm text-muted-foreground">{t('portals.more.no_notifications')}</p>
                            ) : (
                                more.notifications.map((n) => (
                                    <div key={n.id} className="rounded-lg border p-3 text-sm">
                                        <p className="font-medium">{String(n.data.title ?? n.type)}</p>
                                        {typeof n.data.message === 'string' && (
                                            <p className="text-xs text-muted-foreground">{n.data.message}</p>
                                        )}
                                    </div>
                                ))
                            )}
                        </CardContent>
                    </Card>
                </div>
            )}

            {/* Mobile Sticky Bottom Tab Bar */}
            <nav className="fixed inset-x-0 bottom-0 z-40 grid grid-cols-5 border-t bg-background/95 backdrop-blur md:hidden">
                {tabs.map((item) => {
                    const Icon = item.icon;
                    const isActive = activeTab === item.id;
                    return (
                        <button
                            key={item.id}
                            type="button"
                            onClick={() => handleTabChange(item.id)}
                            className={cn(
                                'flex flex-col items-center justify-center gap-1 py-2 text-[11px] font-medium transition-colors',
                                isActive ? 'text-primary' : 'text-muted-foreground',
                            )}
                        >
                            <Icon className="size-4" />
                            <span className="truncate">{item.label}</span>
                        </button>
                    );
                })}
            </nav>
        </div>
    );
}
