import { Head, router } from '@inertiajs/react';
import { ClipboardList } from 'lucide-react';
import { PageHeader } from '@/components/shared/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import type { TranslationKey } from '@/i18n/en';
import { useLocale } from '@/lib/i18n';
import type { StudentHomeworkItem, StudentProfile } from './types';
import { formatDateTime, pickLocale } from './types';

type SubjectProgress = {
    subject_id: number;
    subject_name_en: string;
    subject_name_ar: string;
    total: number;
    submitted: number;
    todo: number;
    closed: number;
    progress_percent: number;
};

type Props = {
    student: StudentProfile;
    filter: 'all' | 'todo' | 'submitted' | 'closed' | string;
    counts: {
        all: number;
        todo: number;
        submitted: number;
        closed: number;
    };
    homework: StudentHomeworkItem[];
    by_subject: SubjectProgress[];
};

export default function StudentHomeworkPage({ filter, counts, homework, by_subject }: Props) {
    const { t, locale } = useLocale();
    const isAr = locale === 'ar';

    useBreadcrumbs([
        { title: t('student_portal.title'), href: '/portal/student' },
        { title: t('student_portal.homework_title'), href: '/portal/student/homework' },
    ]);

    const applyFilter = (next: string) => {
        router.get('/portal/student/homework', next === 'all' ? {} : { status: next }, {
            preserveState: true,
            preserveScroll: true,
        });
    };

    const deadlineLabelKey = (status: string): TranslationKey => {
        switch (status) {
            case 'due_soon':
                return 'student_portal.deadline_due_soon';
            case 'overdue':
                return 'student_portal.deadline_overdue';
            case 'closed':
                return 'student_portal.deadline_closed';
            default:
                return 'student_portal.deadline_open';
        }
    };

    const submissionLabelKey = (status: string): TranslationKey => {
        switch (status) {
            case 'draft':
                return 'student_portal.sub_draft';
            case 'submitted':
                return 'student_portal.sub_submitted';
            case 'graded':
                return 'student_portal.sub_graded';
            case 'returned':
                return 'student_portal.sub_returned';
            default:
                return 'student_portal.sub_not_submitted';
        }
    };

    const filterPills: Array<{ key: 'all' | 'todo' | 'submitted' | 'closed'; labelKey: TranslationKey; count: number }> = [
        { key: 'all', labelKey: 'student_portal.filter_all', count: counts.all },
        { key: 'todo', labelKey: 'student_portal.filter_todo', count: counts.todo },
        { key: 'submitted', labelKey: 'student_portal.filter_submitted', count: counts.submitted },
        { key: 'closed', labelKey: 'student_portal.filter_closed', count: counts.closed },
    ];

    // Group filtered homework by subject
    const groupedHomework = homework.reduce<Record<number, { name: string; items: StudentHomeworkItem[] }>>(
        (acc, item) => {
            if (!acc[item.subject_id]) {
                acc[item.subject_id] = {
                    name: pickLocale(isAr, item.subject_name_en, item.subject_name_ar),
                    items: [],
                };
            }
            acc[item.subject_id].items.push(item);
            return acc;
        },
        {},
    );

    return (
        <div className="space-y-6">
            <Head title={t('student_portal.homework_title')} />

            <PageHeader
                title={t('student_portal.homework_title')}
                description={t('student_portal.homework_subtitle')}
            />

            {/* Filter Pills */}
            <div className="flex flex-wrap items-center gap-2">
                {filterPills.map((pill) => (
                    <Button
                        key={pill.key}
                        type="button"
                        size="sm"
                        variant={filter === pill.key ? 'default' : 'outline'}
                        onClick={() => applyFilter(pill.key)}
                        className="gap-2"
                    >
                        <span>{t(pill.labelKey)}</span>
                        <Badge variant={filter === pill.key ? 'secondary' : 'outline'} className="px-1.5 py-0 text-xs">
                            {pill.count}
                        </Badge>
                    </Button>
                ))}
            </div>

            {/* Subject Completion Progress Bars */}
            {by_subject.length > 0 && (
                <Card>
                    <CardHeader className="pb-3">
                        <CardTitle className="text-base">{t('student_portal.subject_progress')}</CardTitle>
                    </CardHeader>
                    <CardContent className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        {by_subject.map((subj) => (
                            <div key={subj.subject_id} className="space-y-1.5 rounded-lg border p-3">
                                <div className="flex items-center justify-between gap-2 text-sm">
                                    <span className="truncate font-medium">
                                        {pickLocale(isAr, subj.subject_name_en, subj.subject_name_ar)}
                                    </span>
                                    <span className="shrink-0 text-xs font-semibold text-primary">
                                        {subj.submitted}/{subj.total} ({subj.progress_percent}%)
                                    </span>
                                </div>
                                <div className="h-2 w-full overflow-hidden rounded-full bg-muted">
                                    <div
                                        className="h-full rounded-full bg-primary"
                                        style={{ width: `${Math.min(100, Math.max(0, subj.progress_percent))}%` }}
                                    />
                                </div>
                            </div>
                        ))}
                    </CardContent>
                </Card>
            )}

            {/* Grouped Homework List */}
            {Object.keys(groupedHomework).length === 0 ? (
                <Card>
                    <CardContent className="py-12 text-center text-sm text-muted-foreground">
                        {t('student_portal.no_homework_matching')}
                    </CardContent>
                </Card>
            ) : (
                <div className="space-y-4">
                    {Object.entries(groupedHomework).map(([subjectId, group]) => (
                        <Card key={subjectId}>
                            <CardHeader className="pb-3">
                                <CardTitle className="flex items-center gap-2 text-base">
                                    <ClipboardList className="size-4 text-primary" />
                                    {group.name}
                                </CardTitle>
                            </CardHeader>
                            <CardContent className="space-y-3">
                                {group.items.map((hw) => (
                                    <div
                                        key={hw.id}
                                        className="flex flex-col gap-3 rounded-lg border p-4 sm:flex-row sm:items-start sm:justify-between"
                                    >
                                        <div className="min-w-0 space-y-1">
                                            <h4 className="font-semibold">{hw.title}</h4>
                                            {hw.instructions && (
                                                <p className="line-clamp-2 text-sm text-muted-foreground">
                                                    {hw.instructions}
                                                </p>
                                            )}
                                            <p className="text-xs text-muted-foreground">
                                                {t('student_portal.due_label')}:{' '}
                                                {hw.due_at
                                                    ? formatDateTime(hw.due_at, locale)
                                                    : t('student_portal.no_due_date')}
                                            </p>
                                            {hw.feedback && (
                                                <p className="text-xs text-muted-foreground">
                                                    <span className="font-medium">{t('student_portal.feedback_label')}:</span>{' '}
                                                    {hw.feedback}
                                                </p>
                                            )}
                                        </div>

                                        <div className="flex shrink-0 flex-wrap items-center gap-2">
                                            <Badge
                                                variant={
                                                    hw.deadline_status === 'overdue'
                                                        ? 'destructive'
                                                        : hw.deadline_status === 'due_soon'
                                                          ? 'secondary'
                                                          : 'outline'
                                                }
                                            >
                                                {t('student_portal.deadline_status')}: {t(deadlineLabelKey(hw.deadline_status))}
                                            </Badge>
                                            <Badge
                                                variant={
                                                    hw.submission_status === 'graded' ||
                                                    hw.submission_status === 'submitted'
                                                        ? 'default'
                                                        : 'secondary'
                                                }
                                            >
                                                {t('student_portal.submission_status')}:{' '}
                                                {t(submissionLabelKey(hw.submission_status))}
                                            </Badge>
                                            {hw.earned_score !== null && (
                                                <Badge variant="default">
                                                    {t('student_portal.score_label')}: {hw.earned_score}
                                                    {hw.max_score ? `/${hw.max_score}` : ''}
                                                </Badge>
                                            )}
                                        </div>
                                    </div>
                                ))}
                            </CardContent>
                        </Card>
                    ))}
                </div>
            )}
        </div>
    );
}
