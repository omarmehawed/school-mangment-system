import { Head, Link } from '@inertiajs/react';
import { Award, CalendarClock, CheckCircle2, Clock, FileCheck2, Play, RotateCcw, ShieldAlert } from 'lucide-react';
import { PageHeader } from '@/components/shared/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardFooter, CardHeader, CardTitle } from '@/components/ui/card';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';
import { statusBadgeClass } from '../types';

type StudentSummary = {
    id: number;
    student_number: string;
    name_en: string;
    name_ar: string;
};

type OnlineExamCard = {
    id: number;
    code: string;
    title: string;
    subject_name_en: string;
    subject_name_ar: string;
    grade_level_name_en: string;
    grade_level_name_ar: string;
    duration_minutes: number;
    extra_time_minutes: number;
    effective_duration_minutes: number;
    max_score: number;
    pass_mark: number;
    attempts_allowed: number;
    scoring_rule: string;
    window_start_at: string | null;
    window_end_at: string | null;
    status: string;
    instructions: string | null;
    attempts_used: number;
    attempts_remaining: number;
    active_attempt_id: number | null;
    latest_attempt_status: string | null;
    can_start: boolean;
    has_approved_paper: boolean;
};

type RecentAttemptRow = {
    id: number;
    exam_id: number;
    exam_code: string;
    exam_title: string;
    subject_name_en: string;
    subject_name_ar: string;
    attempt_number: number;
    status: string;
    started_at: string | null;
    deadline_at: string | null;
    submitted_at: string | null;
};

type Props = {
    student: StudentSummary | null;
    exams: OnlineExamCard[];
    recent_attempts: RecentAttemptRow[];
    server_time: string;
};

function formatDateTime(iso: string | null): string {
    if (!iso) {
        return '—';
    }
    const date = new Date(iso);
    if (Number.isNaN(date.getTime())) {
        return iso.slice(0, 16).replace('T', ' ');
    }
    return date.toLocaleString(undefined, {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
}

function attemptStatusClass(status: string): string {
    switch (status) {
        case 'in_progress':
            return 'bg-sky-100 text-sky-800 dark:bg-sky-950/60 dark:text-sky-300';
        case 'submitted':
        case 'graded':
            return 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300';
        case 'auto_submitted':
            return 'bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300';
        case 'invalidated':
            return 'bg-rose-100 text-rose-800 dark:bg-rose-950/60 dark:text-rose-300';
        default:
            return 'bg-muted text-muted-foreground';
    }
}

export default function OnlineExamsIndexPage({ student, exams, recent_attempts }: Props) {
    const { t, locale, formatNumber } = useLocale();
    const isAr = locale === 'ar';

    useBreadcrumbs([{ title: t('examinations.online.title'), href: '/examinations/online' }]);

    return (
        <div className="space-y-6">
            <Head title={t('examinations.online.title')} />

            <PageHeader
                title={t('examinations.online.title')}
                description={t('examinations.online.subtitle')}
                actions={
                    student ? (
                        <Badge variant="outline" className="px-3 py-1 text-xs">
                            {isAr ? student.name_ar || student.name_en : student.name_en}
                            {student.student_number ? ` · ${student.student_number}` : ''}
                        </Badge>
                    ) : undefined
                }
            />

            {!student ? (
                <Card>
                    <CardContent className="flex flex-col items-center gap-3 py-12 text-center">
                        <ShieldAlert className="h-10 w-10 text-muted-foreground" />
                        <p className="text-sm text-muted-foreground">{t('examinations.online.no_student_profile')}</p>
                    </CardContent>
                </Card>
            ) : (
                <>
                    {/* Eligible Online Exams */}
                    <section className="space-y-4">
                        <div className="flex items-center justify-between">
                            <h2 className="text-lg font-semibold">{t('examinations.online.eligible_exams')}</h2>
                            <Badge variant="secondary">{formatNumber(exams.length)}</Badge>
                        </div>

                        {exams.length === 0 ? (
                            <Card>
                                <CardContent className="py-10 text-center text-sm text-muted-foreground">
                                    {t('examinations.online.no_exams')}
                                </CardContent>
                            </Card>
                        ) : (
                            <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                                {exams.map((exam) => {
                                    const subjectLabel = isAr
                                        ? exam.subject_name_ar || exam.subject_name_en
                                        : exam.subject_name_en;
                                    const gradeLabel = isAr
                                        ? exam.grade_level_name_ar || exam.grade_level_name_en
                                        : exam.grade_level_name_en;

                                    return (
                                        <Card key={exam.id} className="flex flex-col justify-between">
                                            <CardHeader className="pb-3">
                                                <div className="flex items-start justify-between gap-2">
                                                    <div className="space-y-1">
                                                        <CardTitle className="text-base leading-snug">{exam.title}</CardTitle>
                                                        <CardDescription className="text-xs">
                                                            {exam.code} · {subjectLabel}
                                                            {gradeLabel ? ` · ${gradeLabel}` : ''}
                                                        </CardDescription>
                                                    </div>
                                                    <span
                                                        className={`inline-flex shrink-0 rounded-full px-2 py-0.5 text-xs font-medium ${statusBadgeClass(exam.status)}`}
                                                    >
                                                        {t(`examinations.status.${exam.status}` as Parameters<typeof t>[0])}
                                                    </span>
                                                </div>
                                            </CardHeader>

                                            <CardContent className="space-y-3 text-sm">
                                                <div className="grid grid-cols-2 gap-2 rounded-lg bg-muted/40 p-3 text-xs">
                                                    <div className="space-y-0.5">
                                                        <div className="flex items-center gap-1 text-muted-foreground">
                                                            <Clock className="h-3.5 w-3.5" />
                                                            <span>{t('examinations.online.duration')}</span>
                                                        </div>
                                                        <div className="font-semibold">
                                                            {formatNumber(exam.effective_duration_minutes)}{' '}
                                                            {t('examinations.online.minutes_unit')}
                                                        </div>
                                                        {exam.extra_time_minutes > 0 && (
                                                            <Badge
                                                                variant="secondary"
                                                                className="mt-1 bg-amber-100 text-[10px] text-amber-800 dark:bg-amber-950/60 dark:text-amber-300"
                                                            >
                                                                +{formatNumber(exam.extra_time_minutes)}{' '}
                                                                {t('examinations.online.minutes_unit')}{' '}
                                                                {t('examinations.online.extra_time_badge')}
                                                            </Badge>
                                                        )}
                                                    </div>

                                                    <div className="space-y-0.5">
                                                        <div className="flex items-center gap-1 text-muted-foreground">
                                                            <Award className="h-3.5 w-3.5" />
                                                            <span>{t('examinations.online.attempts_remaining')}</span>
                                                        </div>
                                                        <div className="font-semibold">
                                                            {formatNumber(exam.attempts_remaining)} /{' '}
                                                            {formatNumber(exam.attempts_allowed)}
                                                        </div>
                                                        <div className="text-[11px] text-muted-foreground">
                                                            {t('examinations.online.max_score')}: {formatNumber(exam.max_score)}
                                                        </div>
                                                    </div>
                                                </div>

                                                <div className="space-y-1 text-xs text-muted-foreground">
                                                    <div className="flex items-center gap-1.5 font-medium text-foreground">
                                                        <CalendarClock className="h-3.5 w-3.5 text-muted-foreground" />
                                                        <span>{t('examinations.online.window')}</span>
                                                    </div>
                                                    <div>
                                                        {formatDateTime(exam.window_start_at)} → {formatDateTime(exam.window_end_at)}
                                                    </div>
                                                </div>

                                                {!exam.has_approved_paper && (
                                                    <div className="rounded-md border border-amber-200 bg-amber-50 px-2.5 py-1.5 text-xs text-amber-800 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-300">
                                                        {t('examinations.online.paper_not_ready')}
                                                    </div>
                                                )}
                                            </CardContent>

                                            <CardFooter className="border-t pt-3">
                                                {exam.active_attempt_id !== null ? (
                                                    <Button className="w-full" asChild>
                                                        <Link href={`/examinations/online/attempts/${exam.active_attempt_id}`}>
                                                            <RotateCcw className="me-1.5 h-4 w-4" />
                                                            {t('examinations.online.resume_exam')}
                                                        </Link>
                                                    </Button>
                                                ) : exam.can_start && exam.has_approved_paper ? (
                                                    <Button className="w-full" asChild>
                                                        <Link href={`/examinations/online/${exam.id}/readiness`}>
                                                            <Play className="me-1.5 h-4 w-4" />
                                                            {t('examinations.online.start_exam')}
                                                        </Link>
                                                    </Button>
                                                ) : (
                                                    <Button variant="outline" className="w-full" asChild>
                                                        <Link href={`/examinations/online/${exam.id}/readiness`}>
                                                            <FileCheck2 className="me-1.5 h-4 w-4" />
                                                            {t('examinations.online.check_readiness')}
                                                        </Link>
                                                    </Button>
                                                )}
                                            </CardFooter>
                                        </Card>
                                    );
                                })}
                            </div>
                        )}
                    </section>

                    {/* Recent Attempts Table */}
                    <section className="space-y-3">
                        <h2 className="text-lg font-semibold">{t('examinations.online.recent_attempts')}</h2>
                        <Card>
                            <CardContent className="p-0">
                                <div className="overflow-x-auto">
                                    <table className="w-full text-sm">
                                        <thead className="border-b bg-muted/40 text-xs text-muted-foreground">
                                            <tr>
                                                <th className="px-4 py-3 text-start">{t('examinations.cols.exam')}</th>
                                                <th className="px-4 py-3 text-start">{t('examinations.online.attempt_col')}</th>
                                                <th className="px-4 py-3 text-start">{t('examinations.cols.status')}</th>
                                                <th className="px-4 py-3 text-start">{t('examinations.online.started_at')}</th>
                                                <th className="px-4 py-3 text-start">{t('examinations.online.submitted_at')}</th>
                                                <th className="px-4 py-3 text-end">{t('examinations.cols.actions')}</th>
                                            </tr>
                                        </thead>
                                        <tbody className="divide-y">
                                            {recent_attempts.length === 0 ? (
                                                <tr>
                                                    <td colSpan={6} className="px-4 py-8 text-center text-muted-foreground">
                                                        {t('examinations.online.no_attempts')}
                                                    </td>
                                                </tr>
                                            ) : (
                                                recent_attempts.map((attempt) => (
                                                    <tr key={attempt.id} className="hover:bg-muted/20">
                                                        <td className="px-4 py-3">
                                                            <div className="font-medium">{attempt.exam_title}</div>
                                                            <div className="text-xs text-muted-foreground">
                                                                {attempt.exam_code} ·{' '}
                                                                {isAr
                                                                    ? attempt.subject_name_ar || attempt.subject_name_en
                                                                    : attempt.subject_name_en}
                                                            </div>
                                                        </td>
                                                        <td className="px-4 py-3 font-medium">
                                                            #{formatNumber(attempt.attempt_number)}
                                                        </td>
                                                        <td className="px-4 py-3">
                                                            <span
                                                                className={`inline-flex rounded-full px-2 py-0.5 text-xs font-medium ${attemptStatusClass(attempt.status)}`}
                                                            >
                                                                {t(
                                                                    `examinations.attempt_status.${attempt.status}` as Parameters<
                                                                        typeof t
                                                                    >[0],
                                                                )}
                                                            </span>
                                                        </td>
                                                        <td className="px-4 py-3 text-xs text-muted-foreground">
                                                            {formatDateTime(attempt.started_at)}
                                                        </td>
                                                        <td className="px-4 py-3 text-xs text-muted-foreground">
                                                            {formatDateTime(attempt.submitted_at)}
                                                        </td>
                                                        <td className="px-4 py-3 text-end">
                                                            <Button variant="outline" size="sm" asChild>
                                                                <Link href={`/examinations/online/attempts/${attempt.id}`}>
                                                                    {attempt.status === 'in_progress' ? (
                                                                        <>
                                                                            <RotateCcw className="me-1 h-3.5 w-3.5" />
                                                                            {t('examinations.online.resume_exam')}
                                                                        </>
                                                                    ) : (
                                                                        <>
                                                                            <CheckCircle2 className="me-1 h-3.5 w-3.5" />
                                                                            {t('examinations.online.view_receipt')}
                                                                        </>
                                                                    )}
                                                                </Link>
                                                            </Button>
                                                        </td>
                                                    </tr>
                                                ))
                                            )}
                                        </tbody>
                                    </table>
                                </div>
                            </CardContent>
                        </Card>
                    </section>
                </>
            )}
        </div>
    );
}
