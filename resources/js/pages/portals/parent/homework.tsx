import { Head, router } from '@inertiajs/react';
import { BookOpen, ClipboardList, Clock } from 'lucide-react';
import { EmptyState } from '@/components/feedback/empty-state';
import { PageHeader } from '@/components/shared/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';
import { ChildSwitcherBar } from './components/child-switcher-bar';
import type { ParentHomeworkItem, ParentPortalBaseProps } from './types';
import { formatDateTime, pickLocale, withChildQuery } from './types';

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

type Props = ParentPortalBaseProps & {
    filter: 'all' | 'todo' | 'submitted' | 'closed' | string;
    counts: {
        all: number;
        todo: number;
        submitted: number;
        closed: number;
    };
    homework: ParentHomeworkItem[];
    by_subject: SubjectProgress[];
};

export default function ParentHomeworkPage({
    children,
    selectedChild,
    selected_child_id,
    filter,
    counts,
    homework,
}: Props) {
    const { t, locale } = useLocale();
    const isAr = locale === 'ar';

    useBreadcrumbs([
        { title: t('portal.parent.title'), href: withChildQuery('/portal/parent', selected_child_id) },
        {
            title: t('portal.parent.homework_title'),
            href: withChildQuery('/portal/parent/homework', selected_child_id),
        },
    ]);

    const applyFilter = (nextStatus: string) => {
        const query: Record<string, string | number> = {};
        if (selected_child_id) {
            query.child_id = selected_child_id;
        }
        if (nextStatus !== 'all') {
            query.status = nextStatus;
        }
        router.get('/portal/parent/homework', query, { preserveState: true, preserveScroll: true });
    };

    const deadlineLabel = (status: string): string => {
        switch (status) {
            case 'due_soon':
                return t('portal.parent.deadline_due_soon');
            case 'overdue':
                return t('portal.parent.deadline_overdue');
            case 'closed':
                return t('portal.parent.deadline_closed');
            default:
                return t('portal.parent.deadline_open');
        }
    };

    const deadlineVariant = (status: string): 'default' | 'destructive' | 'secondary' | 'outline' => {
        if (status === 'overdue') return 'destructive';
        if (status === 'due_soon') return 'secondary';
        if (status === 'closed') return 'outline';
        return 'default';
    };

    const submissionLabel = (status: string): string => {
        switch (status) {
            case 'draft':
                return t('portal.parent.sub_draft');
            case 'submitted':
                return t('portal.parent.sub_submitted');
            case 'graded':
                return t('portal.parent.sub_graded');
            case 'returned':
                return t('portal.parent.sub_returned');
            default:
                return t('portal.parent.sub_not_submitted');
        }
    };

    const filterPills = [
        { key: 'all', label: t('portal.parent.filter_all'), count: counts.all },
        { key: 'todo', label: t('portal.parent.filter_todo'), count: counts.todo },
        { key: 'submitted', label: t('portal.parent.filter_submitted'), count: counts.submitted },
        { key: 'closed', label: t('portal.parent.filter_closed'), count: counts.closed },
    ];

    const grouped = homework.reduce<Record<number, { name: string; items: ParentHomeworkItem[] }>>((acc, item) => {
        if (!acc[item.subject_id]) {
            acc[item.subject_id] = {
                name: pickLocale(isAr, item.subject_name_en, item.subject_name_ar),
                items: [],
            };
        }
        acc[item.subject_id].items.push(item);
        return acc;
    }, {});

    const subjectGroups = Object.entries(grouped);

    return (
        <div className="space-y-6">
            <Head title={t('portal.parent.homework_title')} />

            <PageHeader
                title={t('portal.parent.homework_title')}
                description={t('portal.parent.homework_subtitle')}
            />

            <ChildSwitcherBar
                childrenList={children}
                selectedChild={selectedChild}
                extraParams={{ status: filter !== 'all' ? filter : undefined }}
            />

            {/* Filter Pills */}
            <div className="flex flex-wrap gap-2">
                {filterPills.map((pill) => (
                    <Button
                        key={pill.key}
                        type="button"
                        size="sm"
                        variant={filter === pill.key ? 'default' : 'outline'}
                        onClick={() => applyFilter(pill.key)}
                    >
                        {pill.label}
                        <Badge variant="secondary" className="ms-1.5 px-1.5 text-[11px]">
                            {pill.count}
                        </Badge>
                    </Button>
                ))}
            </div>

            {subjectGroups.length === 0 ? (
                <EmptyState
                    icon={ClipboardList}
                    title={t('portal.parent.no_homework_title')}
                    description={t('portal.parent.no_homework_desc')}
                />
            ) : (
                <div className="space-y-5">
                    {subjectGroups.map(([subjectId, group]) => (
                        <Card key={subjectId}>
                            <CardHeader className="pb-3">
                                <CardTitle className="flex items-center gap-2 text-base">
                                    <BookOpen className="size-4 text-primary" />
                                    {group.name}
                                    <Badge variant="secondary" className="ms-1 text-xs">
                                        {group.items.length}
                                    </Badge>
                                </CardTitle>
                            </CardHeader>
                            <CardContent className="space-y-3">
                                {group.items.map((item) => (
                                    <div
                                        key={item.id}
                                        className="flex flex-col gap-3 rounded-lg border p-3.5 sm:flex-row sm:items-start sm:justify-between"
                                    >
                                        <div className="min-w-0 space-y-1">
                                            <p className="font-semibold">{item.title}</p>
                                            {item.instructions && (
                                                <p className="line-clamp-2 text-xs text-muted-foreground">
                                                    {item.instructions}
                                                </p>
                                            )}
                                            <div className="flex flex-wrap items-center gap-2 pt-1 text-xs text-muted-foreground">
                                                {item.due_at && (
                                                    <span className="inline-flex items-center gap-1">
                                                        <Clock className="size-3.5" />
                                                        {t('portal.parent.due_date')}:{' '}
                                                        {formatDateTime(item.due_at, locale)}
                                                    </span>
                                                )}
                                            </div>
                                            {item.feedback && (
                                                <p className="rounded bg-muted/40 px-2.5 py-1.5 text-xs text-muted-foreground">
                                                    {t('portal.parent.teacher_feedback')}: {item.feedback}
                                                </p>
                                            )}
                                        </div>

                                        <div className="flex shrink-0 flex-wrap items-center gap-2">
                                            <Badge variant={deadlineVariant(item.deadline_status)}>
                                                {deadlineLabel(item.deadline_status)}
                                            </Badge>
                                            <Badge variant="outline">{submissionLabel(item.submission_status)}</Badge>
                                            {item.earned_score !== null && (
                                                <Badge variant="secondary" className="font-mono">
                                                    {item.earned_score}
                                                    {item.max_score ? ` / ${item.max_score}` : ''}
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
