import { Head, Link, router } from '@inertiajs/react';
import { ArrowUpRight, FileQuestion, Search, UserCheck } from 'lucide-react';
import { useState } from 'react';
import { EmptyState } from '@/components/feedback/empty-state';
import { PageHeader } from '@/components/shared/page-header';
import { StatCard } from '@/components/shared/stat-card';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useInstantSearch } from '@/hooks/use-instant-search';
import { useLocale } from '@/lib/i18n';
import { PaginationBar } from '@/components/shared/pagination-bar';
import type { TeacherQuestionBankProps } from './types';
import { statusBadgeClass } from './types';

export default function TeacherQuestionBank({ filters, questions, summary, options }: TeacherQuestionBankProps) {
    const { t } = useLocale();

    useBreadcrumbs([
        { title: t('teacher_portal.title'), href: '/teacher' },
        { title: t('teacher_portal.quick_link_question_bank'), href: '/teacher/question-bank' },
    ]);

    const [search, setSearch] = useState(filters.search);
    const [subjectId, setSubjectId] = useState(filters.subject_id ? String(filters.subject_id) : '');
    const [typeFilter, setTypeFilter] = useState(filters.type ?? '');
    const [difficulty, setDifficulty] = useState(filters.difficulty ?? '');

    useInstantSearch('/teacher/question-bank', {
        search: search || undefined,
        subject_id: subjectId || undefined,
        type: typeFilter || undefined,
        difficulty: difficulty || undefined,
    });

    const handlePageChange = (page: number) => {
        router.get(
            '/teacher/question-bank',
            {
                search: search || undefined,
                subject_id: subjectId || undefined,
                type: typeFilter || undefined,
                difficulty: difficulty || undefined,
                page,
            },
            { preserveState: true, preserveScroll: true },
        );
    };

    const questionTypes = options.question_types ?? [];
    const questionDifficulties = options.question_difficulties ?? ['easy', 'medium', 'hard'];

    return (
        <div className="space-y-6">
            <Head title={t('teacher_portal.quick_link_question_bank')} />

            <PageHeader
                title={t('teacher_portal.question_bank_title')}
                description={t('teacher_portal.question_bank_desc')}
                actions={
                    <Button asChild size="sm">
                        <Link href="/examinations">
                            {t('teacher_portal.open_question_bank_module')}
                            <ArrowUpRight className="ms-1.5 size-4" />
                        </Link>
                    </Button>
                }
            />

            <div className="grid gap-3 sm:grid-cols-2">
                <StatCard label={t('teacher_portal.kpi_total_questions')} value={summary.total_questions} icon={FileQuestion} />
                <StatCard label={t('teacher_portal.kpi_own_questions')} value={summary.own_questions_count} icon={UserCheck} />
            </div>

            <Card>
                <CardContent className="space-y-4 pt-6">
                    <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                        <div className="relative">
                            <Search className="pointer-events-none absolute top-1/2 start-3 size-4 -translate-y-1/2 text-muted-foreground" />
                            <Input
                                value={search}
                                onChange={(e) => setSearch(e.target.value)}
                                placeholder={t('teacher_portal.search_questions_placeholder')}
                                className="ps-9"
                            />
                        </div>

                        <Select value={subjectId || 'all'} onValueChange={(v) => setSubjectId(v === 'all' ? '' : v)}>
                            <SelectTrigger>
                                <SelectValue placeholder={t('teacher_portal.filter_all_subjects')} />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="all">{t('teacher_portal.filter_all_subjects')}</SelectItem>
                                {options.subjects.map((sub) => (
                                    <SelectItem key={sub.id} value={String(sub.id)}>
                                        {sub.name}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>

                        <Select value={typeFilter || 'all'} onValueChange={(v) => setTypeFilter(v === 'all' ? '' : v)}>
                            <SelectTrigger>
                                <SelectValue placeholder={t('teacher_portal.filter_all_types')} />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="all">{t('teacher_portal.filter_all_types')}</SelectItem>
                                {questionTypes.map((qt) => (
                                    <SelectItem key={qt} value={qt}>
                                        {qt}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>

                        <Select value={difficulty || 'all'} onValueChange={(v) => setDifficulty(v === 'all' ? '' : v)}>
                            <SelectTrigger>
                                <SelectValue placeholder={t('teacher_portal.filter_all_difficulties')} />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="all">{t('teacher_portal.filter_all_difficulties')}</SelectItem>
                                {questionDifficulties.map((d) => (
                                    <SelectItem key={d} value={d}>
                                        {t(`teacher_portal.difficulty_${d}`)}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                    </div>

                    {questions.data.length === 0 ? (
                        <EmptyState
                            title={t('teacher_portal.questions_empty_title')}
                            description={t('teacher_portal.questions_empty_desc')}
                            icon={FileQuestion}
                        />
                    ) : (
                        <>
                            <div className="overflow-x-auto rounded-md border">
                                <Table>
                                    <TableHeader>
                                        <TableRow>
                                            <TableHead className="text-start">{t('teacher_portal.col_question')}</TableHead>
                                            <TableHead className="text-start">{t('teacher_portal.col_subject')}</TableHead>
                                            <TableHead className="text-start">{t('teacher_portal.col_type')}</TableHead>
                                            <TableHead className="text-start">{t('teacher_portal.col_difficulty')}</TableHead>
                                            <TableHead className="text-start">{t('teacher_portal.col_points')}</TableHead>
                                            <TableHead className="text-end">{t('teacher_portal.col_actions')}</TableHead>
                                        </TableRow>
                                    </TableHeader>
                                    <TableBody>
                                        {questions.data.map((q) => (
                                            <TableRow key={q.id}>
                                                <TableCell className="max-w-md">
                                                    <p className="line-clamp-2 text-sm font-medium">{q.text}</p>
                                                    {(q.unit_title || q.lesson_title) && (
                                                        <p className="text-xs text-muted-foreground">
                                                            {[q.unit_title, q.lesson_title].filter(Boolean).join(' · ')}
                                                        </p>
                                                    )}
                                                </TableCell>
                                                <TableCell>{q.subject_name || '—'}</TableCell>
                                                <TableCell>
                                                    <Badge variant="outline">{q.type}</Badge>
                                                </TableCell>
                                                <TableCell>
                                                    <Badge className={statusBadgeClass(q.difficulty)}>
                                                        {t(`teacher_portal.difficulty_${q.difficulty}`)}
                                                    </Badge>
                                                </TableCell>
                                                <TableCell className="tabular-nums">{q.default_points ?? '—'}</TableCell>
                                                <TableCell className="text-end">
                                                    <Button asChild size="sm" variant="outline">
                                                        <Link href="/examinations">{t('teacher_portal.open_question_bank_module')}</Link>
                                                    </Button>
                                                </TableCell>
                                            </TableRow>
                                        ))}
                                    </TableBody>
                                </Table>
                            </div>

                            <PaginationBar
                                currentPage={questions.current_page}
                                lastPage={questions.last_page}
                                total={questions.total}
                                onPageChange={handlePageChange}
                            />
                        </>
                    )}
                </CardContent>
            </Card>
        </div>
    );
}
