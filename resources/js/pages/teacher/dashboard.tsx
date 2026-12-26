import { Head, Link } from '@inertiajs/react';
import {
    ArrowUpRight,
    BookOpen,
    Calendar,
    CheckCircle2,
    ClipboardCheck,
    Clock,
    FileCheck,
    FileText,
    GraduationCap,
    ListTodo,
    MessageSquare,
    Sparkles,
    Users,
} from 'lucide-react';
import { EmptyState } from '@/components/feedback/empty-state';
import { PageHeader } from '@/components/shared/page-header';
import { StatCard } from '@/components/shared/stat-card';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';
import type { TeacherDashboardProps } from './types';
import { priorityBadgeClass, statusBadgeClass } from './types';

export default function TeacherDashboard({
    teacher,
    summary,
    today_sessions,
    current_lesson,
    next_lesson,
    today_attendance_status,
    pending_homework,
    pending_quizzes,
    upcoming_exams,
    open_tasks,
    recent_notes,
    recent_referrals,
    quick_links,
}: TeacherDashboardProps) {
    const { t, formatDate } = useLocale();

    useBreadcrumbs([
        { title: t('teacher_portal.title'), href: '/teacher' },
        { title: t('teacher_portal.tab_dashboard'), href: '/teacher' },
    ]);

    const featuredLesson = current_lesson ?? next_lesson;
    const isCurrentLesson = current_lesson !== null;

    return (
        <div className="space-y-6">
            <Head title={t('teacher_portal.tab_dashboard')} />

            <PageHeader
                title={t('teacher_portal.welcome_back', { name: teacher.name })}
                description={t('teacher_portal.subtitle')}
                badge={
                    <div className="flex flex-wrap items-center gap-1.5">
                        {teacher.teacher_code && (
                            <Badge variant="outline" className="font-mono text-xs">
                                {teacher.teacher_code}
                            </Badge>
                        )}
                        {teacher.department_name && (
                            <Badge variant="secondary" className="text-xs">
                                {teacher.department_name}
                            </Badge>
                        )}
                        {teacher.branch_name && (
                            <Badge variant="outline" className="text-xs">
                                {teacher.branch_name}
                            </Badge>
                        )}
                    </div>
                }
                actions={
                    <div className="flex flex-wrap items-center gap-2">
                        <Button asChild variant="outline" size="sm">
                            <Link href="/teacher/calendar">
                                <Calendar className="me-1.5 size-4" />
                                {t('teacher_portal.nav_calendar')}
                            </Link>
                        </Button>
                        <Button asChild size="sm">
                            <Link href="/teacher/attendance">
                                <ClipboardCheck className="me-1.5 size-4" />
                                {t('teacher_portal.quick_link_attendance')}
                            </Link>
                        </Button>
                    </div>
                }
            />

            {/* Mini KPI Dashboard */}
            <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6">
                <StatCard
                    label={t('teacher_portal.kpi_today_sessions')}
                    value={summary.today_sessions_count}
                    icon={Clock}
                />
                <StatCard
                    label={t('teacher_portal.kpi_assigned_classes')}
                    value={summary.assigned_classes_count}
                    icon={GraduationCap}
                />
                <StatCard
                    label={t('teacher_portal.kpi_assigned_students')}
                    value={summary.assigned_students_count}
                    icon={Users}
                />
                <StatCard
                    label={t('teacher_portal.kpi_awaiting_grading')}
                    value={summary.homework_awaiting_grading_count + (summary.quizzes_awaiting_grading_count ?? 0)}
                    icon={FileCheck}
                />
                <StatCard
                    label={t('teacher_portal.kpi_upcoming_exams')}
                    value={summary.upcoming_exams_count}
                    icon={BookOpen}
                />
                <StatCard
                    label={t('teacher_portal.kpi_open_tasks')}
                    value={summary.open_tasks_count ?? 0}
                    icon={ListTodo}
                />
            </div>

            {/* Current / Next Lesson Highlight */}
            <Card className="border-primary/20 bg-gradient-to-r from-primary/5 via-background to-background">
                <CardHeader className="pb-3">
                    <div className="flex flex-wrap items-center justify-between gap-2">
                        <div className="flex items-center gap-2">
                            <Sparkles className="size-4 text-primary" />
                            <CardTitle className="text-base">
                                {isCurrentLesson
                                    ? t('teacher_portal.current_lesson_title')
                                    : t('teacher_portal.next_lesson_title')}
                            </CardTitle>
                        </div>
                        {featuredLesson && (
                            <Badge className={isCurrentLesson ? 'bg-emerald-100 text-emerald-800' : 'bg-blue-100 text-blue-700'}>
                                {isCurrentLesson
                                    ? t('teacher_portal.lesson_status_live')
                                    : t('teacher_portal.lesson_status_up_next')}
                            </Badge>
                        )}
                    </div>
                </CardHeader>
                <CardContent>
                    {featuredLesson ? (
                        <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                            <div className="space-y-1">
                                <p className="text-lg font-semibold">
                                    {featuredLesson.subject_name} — {featuredLesson.class_name}
                                </p>
                                <p className="text-sm text-muted-foreground">
                                    {featuredLesson.period_name}
                                    {featuredLesson.start_time && featuredLesson.end_time
                                        ? ` · ${featuredLesson.start_time.slice(0, 5)} – ${featuredLesson.end_time.slice(0, 5)}`
                                        : ''}
                                    {featuredLesson.classroom_name ? ` · ${featuredLesson.classroom_name}` : ''}
                                </p>
                            </div>
                            <div className="flex flex-wrap gap-2">
                                <Button asChild size="sm" variant="outline">
                                    <Link href="/teacher/schedule">{t('teacher_portal.view_full_schedule')}</Link>
                                </Button>
                                <Button asChild size="sm">
                                    <Link href="/attendance">{t('teacher_portal.open_attendance_register')}</Link>
                                </Button>
                            </div>
                        </div>
                    ) : (
                        <p className="text-sm text-muted-foreground">{t('teacher_portal.no_current_or_next_lesson')}</p>
                    )}
                </CardContent>
            </Card>

            {/* Main 2-column grid: Today's Schedule & Today's Attendance Status */}
            <div className="grid gap-6 lg:grid-cols-2">
                <Card>
                    <CardHeader className="flex flex-row items-center justify-between space-y-0">
                        <div>
                            <CardTitle className="text-base">{t('teacher_portal.today_sessions_title')}</CardTitle>
                            <CardDescription>{t('teacher_portal.today_sessions_desc')}</CardDescription>
                        </div>
                        <Button asChild variant="ghost" size="sm">
                            <Link href="/teacher/schedule">
                                {t('teacher_portal.view_all')}
                                <ArrowUpRight className="ms-1 size-4" />
                            </Link>
                        </Button>
                    </CardHeader>
                    <CardContent>
                        {today_sessions.length === 0 ? (
                            <EmptyState
                                title={t('teacher_portal.no_sessions_today')}
                                description={t('teacher_portal.no_sessions_today_desc')}
                                icon={Clock}
                            />
                        ) : (
                            <div className="space-y-2.5">
                                {today_sessions.map((session) => (
                                    <div
                                        key={session.id}
                                        className="flex items-center justify-between gap-3 rounded-lg border bg-card p-3"
                                    >
                                        <div className="min-w-0 space-y-0.5">
                                            <div className="flex flex-wrap items-center gap-2">
                                                <p className="font-medium">{session.subject_name}</p>
                                                {session.is_current && (
                                                    <Badge className="bg-emerald-100 text-emerald-800">
                                                        {t('teacher_portal.lesson_status_live')}
                                                    </Badge>
                                                )}
                                                {session.is_next && (
                                                    <Badge className="bg-blue-100 text-blue-700">
                                                        {t('teacher_portal.lesson_status_up_next')}
                                                    </Badge>
                                                )}
                                            </div>
                                            <p className="text-xs text-muted-foreground">
                                                {session.class_name} ({session.grade_level_name})
                                                {session.classroom_name ? ` · ${session.classroom_name}` : ''}
                                            </p>
                                        </div>
                                        <div className="shrink-0 text-end">
                                            <p className="text-xs font-medium">{session.period_name}</p>
                                            <p className="text-xs text-muted-foreground tabular-nums">
                                                {session.start_time?.slice(0, 5) ?? '—'} – {session.end_time?.slice(0, 5) ?? '—'}
                                            </p>
                                        </div>
                                    </div>
                                ))}
                            </div>
                        )}
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader className="flex flex-row items-center justify-between space-y-0">
                        <div>
                            <CardTitle className="text-base">{t('teacher_portal.today_attendance_title')}</CardTitle>
                            <CardDescription>{t('teacher_portal.today_attendance_desc')}</CardDescription>
                        </div>
                        <Button asChild variant="ghost" size="sm">
                            <Link href="/teacher/attendance">
                                {t('teacher_portal.view_all')}
                                <ArrowUpRight className="ms-1 size-4" />
                            </Link>
                        </Button>
                    </CardHeader>
                    <CardContent>
                        {today_attendance_status.length === 0 ? (
                            <EmptyState
                                title={t('teacher_portal.classes_empty_title')}
                                description={t('teacher_portal.classes_empty_desc')}
                                icon={ClipboardCheck}
                            />
                        ) : (
                            <div className="space-y-2.5">
                                {today_attendance_status.slice(0, 6).map((item) => (
                                    <div
                                        key={`${item.school_class_id}-${item.subject_id}`}
                                        className="flex items-center justify-between gap-3 rounded-lg border p-3"
                                    >
                                        <div className="min-w-0">
                                            <p className="truncate font-medium">
                                                {item.class_name} · {item.subject_name}
                                            </p>
                                            <p className="text-xs text-muted-foreground">
                                                {item.recorded_count} / {item.total_students} {t('teacher_portal.students_count')}
                                            </p>
                                        </div>
                                        <Badge className={statusBadgeClass(item.status)}>
                                            {t(`teacher_portal.attendance_status_${item.status}`)}
                                        </Badge>
                                    </div>
                                ))}
                            </div>
                        )}
                    </CardContent>
                </Card>
            </div>

            {/* Grading Queue: Pending Homework & Pending Quizzes */}
            <div className="grid gap-6 lg:grid-cols-2">
                <Card>
                    <CardHeader className="flex flex-row items-center justify-between space-y-0">
                        <div>
                            <CardTitle className="text-base">{t('teacher_portal.pending_homework_title')}</CardTitle>
                            <CardDescription>{t('teacher_portal.pending_homework_desc')}</CardDescription>
                        </div>
                        <Button asChild variant="ghost" size="sm">
                            <Link href="/teacher/homework">
                                {t('teacher_portal.view_all')}
                                <ArrowUpRight className="ms-1 size-4" />
                            </Link>
                        </Button>
                    </CardHeader>
                    <CardContent>
                        {pending_homework.length === 0 ? (
                            <EmptyState
                                title={t('teacher_portal.no_pending_homework')}
                                description={t('teacher_portal.no_pending_homework_desc')}
                                icon={CheckCircle2}
                            />
                        ) : (
                            <div className="space-y-2.5">
                                {pending_homework.map((hw) => (
                                    <div key={hw.id} className="flex items-center justify-between gap-3 rounded-lg border p-3">
                                        <div className="min-w-0">
                                            <p className="truncate font-medium">{hw.title}</p>
                                            <p className="text-xs text-muted-foreground">
                                                {hw.class_name} · {hw.subject_name}
                                                {hw.due_at ? ` · ${formatDate(hw.due_at)}` : ''}
                                            </p>
                                        </div>
                                        <Badge className="shrink-0 bg-amber-100 text-amber-800">
                                            {hw.awaiting_grading_count} {t('teacher_portal.awaiting_label')}
                                        </Badge>
                                    </div>
                                ))}
                            </div>
                        )}
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader className="flex flex-row items-center justify-between space-y-0">
                        <div>
                            <CardTitle className="text-base">{t('teacher_portal.pending_quizzes_title')}</CardTitle>
                            <CardDescription>{t('teacher_portal.pending_quizzes_desc')}</CardDescription>
                        </div>
                        <Button asChild variant="ghost" size="sm">
                            <Link href="/teacher/quizzes">
                                {t('teacher_portal.view_all')}
                                <ArrowUpRight className="ms-1 size-4" />
                            </Link>
                        </Button>
                    </CardHeader>
                    <CardContent>
                        {pending_quizzes.length === 0 ? (
                            <EmptyState
                                title={t('teacher_portal.no_pending_quizzes')}
                                description={t('teacher_portal.no_pending_quizzes_desc')}
                                icon={FileText}
                            />
                        ) : (
                            <div className="space-y-2.5">
                                {pending_quizzes.map((quiz) => (
                                    <div key={quiz.id} className="flex items-center justify-between gap-3 rounded-lg border p-3">
                                        <div className="min-w-0">
                                            <p className="truncate font-medium">{quiz.title}</p>
                                            <p className="text-xs text-muted-foreground">
                                                {quiz.due_at ? formatDate(quiz.due_at) : t('teacher_portal.no_due_date')}
                                            </p>
                                        </div>
                                        <div className="flex items-center gap-2">
                                            <Badge className={statusBadgeClass(quiz.status)}>{quiz.status}</Badge>
                                            {quiz.awaiting_grading_count > 0 && (
                                                <Badge className="bg-amber-100 text-amber-800">
                                                    {quiz.awaiting_grading_count}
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

            {/* Open Tasks, Upcoming Exams, Recent Notes & Referrals */}
            <div className="grid gap-6 lg:grid-cols-3">
                <Card>
                    <CardHeader className="flex flex-row items-center justify-between space-y-0">
                        <CardTitle className="text-base">{t('teacher_portal.open_tasks_title')}</CardTitle>
                        <Button asChild variant="ghost" size="sm">
                            <Link href="/teacher/calendar">{t('teacher_portal.view_all')}</Link>
                        </Button>
                    </CardHeader>
                    <CardContent>
                        {open_tasks.length === 0 ? (
                            <p className="text-sm text-muted-foreground">{t('teacher_portal.no_open_tasks')}</p>
                        ) : (
                            <div className="space-y-2">
                                {open_tasks.slice(0, 5).map((task) => (
                                    <div key={task.id} className="flex items-start justify-between gap-2 rounded-md border p-2.5">
                                        <div className="min-w-0">
                                            <p className="truncate text-sm font-medium">{task.title}</p>
                                            <p className="text-xs text-muted-foreground">
                                                {task.due_date ? formatDate(task.due_date) : t('teacher_portal.no_due_date')}
                                            </p>
                                        </div>
                                        <Badge className={priorityBadgeClass(task.priority)}>
                                            {t(`teacher_portal.priority_${task.priority}`)}
                                        </Badge>
                                    </div>
                                ))}
                            </div>
                        )}
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader className="flex flex-row items-center justify-between space-y-0">
                        <CardTitle className="text-base">{t('teacher_portal.upcoming_exams_title')}</CardTitle>
                        <Button asChild variant="ghost" size="sm">
                            <Link href="/teacher/examinations">{t('teacher_portal.view_all')}</Link>
                        </Button>
                    </CardHeader>
                    <CardContent>
                        {upcoming_exams.length === 0 ? (
                            <p className="text-sm text-muted-foreground">{t('teacher_portal.no_upcoming_exams')}</p>
                        ) : (
                            <div className="space-y-2">
                                {upcoming_exams.slice(0, 5).map((exam) => (
                                    <div key={`${exam.type}-${exam.id}`} className="flex items-start justify-between gap-2 rounded-md border p-2.5">
                                        <div className="min-w-0">
                                            <p className="truncate text-sm font-medium">{exam.title}</p>
                                            <p className="text-xs text-muted-foreground">
                                                {exam.subject_name}
                                                {exam.window_start_at ? ` · ${formatDate(exam.window_start_at)}` : ''}
                                            </p>
                                        </div>
                                        <Badge variant="outline">
                                            {t(`teacher_portal.exam_type_${exam.type}`)}
                                        </Badge>
                                    </div>
                                ))}
                            </div>
                        )}
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader className="flex flex-row items-center justify-between space-y-0">
                        <CardTitle className="text-base">{t('teacher_portal.recent_notes_referrals_title')}</CardTitle>
                        <Button asChild variant="ghost" size="sm">
                            <Link href="/teacher/notes">{t('teacher_portal.view_all')}</Link>
                        </Button>
                    </CardHeader>
                    <CardContent className="space-y-3">
                        {recent_notes.length === 0 && recent_referrals.length === 0 ? (
                            <p className="text-sm text-muted-foreground">{t('teacher_portal.no_records')}</p>
                        ) : (
                            <>
                                {recent_notes.slice(0, 3).map((note) => (
                                    <div key={`n-${note.id}`} className="flex items-start gap-2 rounded-md border p-2.5">
                                        <MessageSquare className="mt-0.5 size-4 shrink-0 text-muted-foreground" />
                                        <div className="min-w-0 flex-1">
                                            <p className="truncate text-sm font-medium">{note.student_name}</p>
                                            <p className="line-clamp-1 text-xs text-muted-foreground">{note.content}</p>
                                        </div>
                                    </div>
                                ))}
                                {recent_referrals.slice(0, 2).map((ref) => (
                                    <div key={`r-${ref.id}`} className="flex items-center justify-between gap-2 rounded-md border p-2.5">
                                        <div className="min-w-0">
                                            <p className="truncate text-sm font-medium">{ref.student_name}</p>
                                            <p className="text-xs text-muted-foreground">{ref.referral_number}</p>
                                        </div>
                                        <Badge className={statusBadgeClass(ref.status)}>
                                            {t(`teacher_portal.referral_status_${ref.status}`)}
                                        </Badge>
                                    </div>
                                ))}
                            </>
                        )}
                    </CardContent>
                </Card>
            </div>

            {/* Quick Workspace Links */}
            <Card>
                <CardHeader>
                    <CardTitle className="text-base">{t('teacher_portal.quick_links_title')}</CardTitle>
                    <CardDescription>{t('teacher_portal.quick_links_desc')}</CardDescription>
                </CardHeader>
                <CardContent>
                    <div className="grid gap-2.5 sm:grid-cols-2 lg:grid-cols-4">
                        {quick_links.map((link) => (
                            <Link
                                key={link.key}
                                href={link.href}
                                className="flex items-center justify-between rounded-lg border bg-card px-3.5 py-2.5 text-sm font-medium transition-colors hover:border-primary/40 hover:bg-primary/5"
                            >
                                <span>{t(`teacher_portal.quick_link_${link.key}`)}</span>
                                <ArrowUpRight className="size-4 text-muted-foreground" />
                            </Link>
                        ))}
                    </div>
                </CardContent>
            </Card>
        </div>
    );
}
