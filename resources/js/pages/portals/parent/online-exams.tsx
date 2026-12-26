import { Head } from '@inertiajs/react';
import { ClipboardCheck, Clock, Eye } from 'lucide-react';
import { EmptyState } from '@/components/feedback/empty-state';
import { PageHeader } from '@/components/shared/page-header';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';
import { ChildSwitcherBar } from './components/child-switcher-bar';
import type { ParentPortalBaseProps } from './types';
import { formatDateTime, pickLocale, withChildQuery } from './types';

type OnlineExamItem = {
    id: number;
    code: string;
    title: string;
    exam_type_en: string;
    exam_type_ar: string;
    subject_name_en: string;
    subject_name_ar: string;
    duration_minutes: number | null;
    max_score: number;
    pass_mark: number;
    window_start_at: string | null;
    window_end_at: string | null;
    status: string;
    attempt_status: string;
    submitted_at: string | null;
    score: number | null;
    is_published: boolean;
};

type Props = ParentPortalBaseProps & {
    online_exams: OnlineExamItem[];
};

export default function ParentOnlineExamsPage({
    children,
    selectedChild,
    selected_child_id,
    online_exams,
}: Props) {
    const { t, locale } = useLocale();
    const isAr = locale === 'ar';

    useBreadcrumbs([
        { title: t('portal.parent.title'), href: withChildQuery('/portal/parent', selected_child_id) },
        {
            title: t('portal.parent.online_exams_title'),
            href: withChildQuery('/portal/parent/online-exams', selected_child_id),
        },
    ]);

    const statusBadgeVariant = (status: string): 'default' | 'secondary' | 'outline' => {
        if (status === 'in_progress' || status === 'ready') return 'default';
        if (status === 'completed') return 'secondary';
        return 'outline';
    };

    const attemptBadgeVariant = (status: string): 'default' | 'secondary' | 'outline' => {
        if (status === 'submitted' || status === 'graded') return 'default';
        if (status === 'in_progress') return 'secondary';
        return 'outline';
    };

    return (
        <div className="space-y-6">
            <Head title={t('portal.parent.online_exams_title')} />

            <PageHeader
                title={t('portal.parent.online_exams_title')}
                description={t('portal.parent.online_exams_subtitle')}
                badge={
                    <Badge variant="outline" className="gap-1">
                        <Eye className="size-3" />
                        {t('portal.parent.read_only_badge')}
                    </Badge>
                }
            />

            <ChildSwitcherBar childrenList={children} selectedChild={selectedChild} />

            {online_exams.length === 0 ? (
                <EmptyState
                    icon={ClipboardCheck}
                    title={t('portal.parent.no_online_exams_title')}
                    description={t('portal.parent.no_online_exams_desc')}
                />
            ) : (
                <div className="grid gap-4 md:grid-cols-2">
                    {online_exams.map((exam) => {
                        const subjectName = pickLocale(isAr, exam.subject_name_en, exam.subject_name_ar);
                        const examType = pickLocale(isAr, exam.exam_type_en, exam.exam_type_ar);

                        return (
                            <Card key={exam.id}>
                                <CardHeader className="pb-2">
                                    <div className="flex items-start justify-between gap-2">
                                        <div className="min-w-0">
                                            <CardTitle className="truncate text-base">{exam.title}</CardTitle>
                                            <p className="mt-0.5 text-xs text-muted-foreground">
                                                {[subjectName, examType].filter(Boolean).join(' • ')}
                                            </p>
                                        </div>
                                        <Badge variant={statusBadgeVariant(exam.status)} className="shrink-0">
                                            {exam.status}
                                        </Badge>
                                    </div>
                                </CardHeader>
                                <CardContent className="space-y-3 text-sm">
                                    <div className="grid gap-2 rounded-lg border bg-muted/20 p-3 text-xs sm:grid-cols-2">
                                        <div>
                                            <p className="text-muted-foreground">{t('portal.parent.exam_window')}</p>
                                            <p className="mt-0.5 font-medium">
                                                {formatDateTime(exam.window_start_at, locale)}
                                                {exam.window_end_at
                                                    ? ` — ${formatDateTime(exam.window_end_at, locale)}`
                                                    : ''}
                                            </p>
                                        </div>
                                        <div>
                                            <p className="text-muted-foreground">{t('portal.parent.duration_label')}</p>
                                            <p className="mt-0.5 inline-flex items-center gap-1 font-medium">
                                                <Clock className="size-3.5" />
                                                {exam.duration_minutes
                                                    ? `${exam.duration_minutes} ${t('portal.parent.minutes_unit')}`
                                                    : '—'}
                                            </p>
                                        </div>
                                    </div>

                                    <div className="flex flex-wrap items-center justify-between gap-2 pt-1">
                                        <div className="flex items-center gap-2">
                                            <span className="text-xs text-muted-foreground">
                                                {t('portal.parent.attempt_status')}:
                                            </span>
                                            <Badge variant={attemptBadgeVariant(exam.attempt_status)}>
                                                {exam.attempt_status}
                                            </Badge>
                                        </div>

                                        {exam.is_published && exam.score !== null ? (
                                            <Badge variant="default" className="font-mono">
                                                {t('portal.parent.score_label')}: {exam.score} / {exam.max_score}
                                            </Badge>
                                        ) : (
                                            <span className="text-xs text-muted-foreground">
                                                {t('portal.parent.score_pending_publication')}
                                            </span>
                                        )}
                                    </div>
                                </CardContent>
                            </Card>
                        );
                    })}
                </div>
            )}
        </div>
    );
}
