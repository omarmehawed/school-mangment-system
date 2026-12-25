import { Link } from '@inertiajs/react';
import {
    BookOpen,
    CalendarClock,
    ClipboardCheck,
    ExternalLink,
    FileSpreadsheet,
    GraduationCap,
    Inbox,
    School,
    Send,
    Users,
} from 'lucide-react';
import { EmptyState } from '@/components/feedback/empty-state';
import { StatCard } from '@/components/shared/stat-card';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { useLocale } from '@/lib/i18n';
import type { QuickLinkItem, ScheduleEntry, UpcomingExamItem, WorkspaceSummary } from '../types';
import { statusBadgeClass } from '../types';

type DashboardTabProps = {
    summary: WorkspaceSummary;
    todaySessions: ScheduleEntry[];
    upcomingExams: UpcomingExamItem[];
    quickLinks: QuickLinkItem[];
};

export function DashboardTab({ summary, todaySessions, upcomingExams, quickLinks }: DashboardTabProps) {
    const { t } = useLocale();

    return (
        <div className="space-y-6">
            <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                <StatCard
                    label={t('teacher_portal.kpi_today_sessions')}
                    value={summary.today_sessions_count}
                    icon={CalendarClock}
                />
                <StatCard
                    label={t('teacher_portal.kpi_assigned_classes')}
                    value={summary.assigned_classes_count}
                    icon={School}
                />
                <StatCard
                    label={t('teacher_portal.kpi_assigned_subjects')}
                    value={summary.assigned_subjects_count}
                    icon={BookOpen}
                />
                <StatCard
                    label={t('teacher_portal.kpi_assigned_students')}
                    value={summary.assigned_students_count}
                    icon={Users}
                />
                <StatCard
                    label={t('teacher_portal.kpi_homework_grading')}
                    value={summary.homework_awaiting_grading_count}
                    icon={ClipboardCheck}
                />
                <StatCard
                    label={t('teacher_portal.kpi_upcoming_exams')}
                    value={summary.upcoming_exams_count}
                    icon={GraduationCap}
                />
                <StatCard
                    label={t('teacher_portal.kpi_pending_grades')}
                    value={summary.pending_grade_entries_count}
                    icon={FileSpreadsheet}
                />
                <StatCard
                    label={t('teacher_portal.kpi_open_requests')}
                    value={summary.open_requests_count}
                    description={`${t('teacher_portal.kpi_open_referrals')}: ${summary.open_referrals_count}`}
                    icon={Inbox}
                />
            </div>

            <Card>
                <CardHeader>
                    <CardTitle>{t('teacher_portal.quick_links_title')}</CardTitle>
                    <CardDescription>{t('teacher_portal.quick_links_desc')}</CardDescription>
                </CardHeader>
                <CardContent>
                    <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        {quickLinks.map((item) => (
                            <Link
                                key={item.key}
                                href={item.href}
                                className="flex items-center justify-between rounded-lg border p-3 text-sm font-medium transition-colors hover:bg-muted/50"
                            >
                                <span>{t(`teacher_portal.quick_link_${item.key}`)}</span>
                                <ExternalLink className="size-4 text-muted-foreground" />
                            </Link>
                        ))}
                    </div>
                </CardContent>
            </Card>

            <div className="grid gap-6 lg:grid-cols-2">
                <Card>
                    <CardHeader>
                        <CardTitle>{t('teacher_portal.today_sessions_title')}</CardTitle>
                        <CardDescription>{t('teacher_portal.today_sessions_desc')}</CardDescription>
                    </CardHeader>
                    <CardContent>
                        {todaySessions.length === 0 ? (
                            <EmptyState
                                title={t('teacher_portal.no_sessions_today')}
                                description={t('teacher_portal.no_sessions_today_desc')}
                                icon={CalendarClock}
                            />
                        ) : (
                            <div className="space-y-3">
                                {todaySessions.map((session) => (
                                    <div
                                        key={session.id}
                                        className="flex flex-col gap-2 rounded-lg border p-3 sm:flex-row sm:items-center sm:justify-between"
                                    >
                                        <div className="space-y-0.5">
                                            <p className="font-medium">{session.subject_name}</p>
                                            <p className="text-xs text-muted-foreground">
                                                {session.class_name}
                                                {session.grade_level_name ? ` · ${session.grade_level_name}` : ''}
                                                {session.classroom_name ? ` · ${session.classroom_name}` : ''}
                                            </p>
                                        </div>
                                        <div className="flex items-center gap-2">
                                            <Badge variant="outline">{session.period_name}</Badge>
                                            {session.start_time && session.end_time && (
                                                <span className="text-xs text-muted-foreground tabular-nums">
                                                    {session.start_time.slice(0, 5)} – {session.end_time.slice(0, 5)}
                                                </span>
                                            )}
                                        </div>
                                    </div>
                                ))}
                            </div>
                        )}
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>{t('teacher_portal.upcoming_exams_title')}</CardTitle>
                        <CardDescription>{t('teacher_portal.upcoming_exams_desc')}</CardDescription>
                    </CardHeader>
                    <CardContent>
                        {upcomingExams.length === 0 ? (
                            <EmptyState
                                title={t('teacher_portal.no_upcoming_exams')}
                                description={t('teacher_portal.no_upcoming_exams_desc')}
                                icon={Send}
                            />
                        ) : (
                            <div className="space-y-3">
                                {upcomingExams.map((exam, idx) => (
                                    <div
                                        key={`${exam.type}-${exam.id}-${idx}`}
                                        className="flex flex-col gap-2 rounded-lg border p-3 sm:flex-row sm:items-center sm:justify-between"
                                    >
                                        <div className="space-y-0.5">
                                            <div className="flex flex-wrap items-center gap-2">
                                                <p className="font-medium">{exam.title}</p>
                                                <Badge variant="secondary">
                                                    {t(`teacher_portal.exam_type_${exam.type}`)}
                                                </Badge>
                                            </div>
                                            <p className="text-xs text-muted-foreground">
                                                {exam.code}
                                                {exam.subject_name ? ` · ${exam.subject_name}` : ''}
                                                {exam.window_start_at
                                                    ? ` · ${new Date(exam.window_start_at).toLocaleString()}`
                                                    : ''}
                                            </p>
                                        </div>
                                        <Badge variant="outline" className={statusBadgeClass(exam.status)}>
                                            {exam.status}
                                        </Badge>
                                    </div>
                                ))}
                            </div>
                        )}
                    </CardContent>
                </Card>
            </div>
        </div>
    );
}
