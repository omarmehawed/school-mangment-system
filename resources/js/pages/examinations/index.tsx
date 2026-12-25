import { Head, Link, router } from '@inertiajs/react';
import {
    AlertTriangle,
    BookOpen,
    Building2,
    Calendar,
    ClipboardCheck,
    ClipboardList,
    Plus,
    Search,
    UserCheck,
} from 'lucide-react';
import { useEffect, useState } from 'react';
import { PageHeader } from '@/components/shared/page-header';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';
import { CommitteesTab } from './components/committees-tab';
import { GradingTab } from './components/grading-tab';
import { IncidentsTab } from './components/incidents-tab';
import { OverviewTab } from './components/overview-tab';
import { QuestionBankTab } from './components/question-bank-tab';
import { ReportsTab } from './components/reports-tab';
import { TypesPeriodsTab } from './components/types-periods-tab';
import type {
    CommitteeRow,
    ExamFilters,
    ExamLookups,
    ExamPeriodRow,
    ExamPermissions,
    ExamRow,
    ExamTypeRow,
    IncidentRow,
    Paginated,
    QuestionRow,
} from './types';

type Props = {
    activeTab: string;
    filters: ExamFilters;
    stats: {
        total_exams: number;
        scheduled_exams: number;
        pending_grading_exams: number;
        open_incidents: number;
        question_bank_count: number;
        committees_count: number;
    };
    exams: Paginated<ExamRow>;
    examTypes: Paginated<ExamTypeRow>;
    examPeriods: Paginated<ExamPeriodRow>;
    questions: Paginated<QuestionRow>;
    committees: Paginated<CommitteeRow>;
    incidents: Paginated<IncidentRow>;
    reportRows: Paginated<Record<string, unknown>>;
    lookups: ExamLookups;
    permissions: ExamPermissions;
};

const SELECT_CLASS =
    'flex h-9 rounded-md border border-input bg-background px-2.5 py-1 text-xs shadow-xs focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring';

export default function ExaminationsHubPage({
    activeTab,
    filters,
    stats,
    exams,
    examTypes,
    examPeriods,
    questions,
    committees,
    incidents,
    reportRows,
    lookups,
    permissions,
}: Props) {
    const { t, locale, formatNumber } = useLocale();
    const isAr = locale === 'ar';

    useBreadcrumbs([{ title: t('examinations.title'), href: '/examinations' }]);

    const [searchTerm, setSearchTerm] = useState(filters.search ?? '');
    const [createExamOpen, setCreateExamOpen] = useState(false);

    const navigateWithFilters = (patch: Partial<ExamFilters>) => {
        const merged: Record<string, string> = {};
        const next = { ...filters, ...patch };
        for (const [k, v] of Object.entries(next)) {
            if (v !== null && v !== undefined && String(v).trim() !== '') {
                merged[k] = String(v);
            }
        }
        router.get('/examinations', merged, { preserveState: true, replace: true });
    };

    useEffect(() => {
        const timer = setTimeout(() => {
            if (searchTerm !== (filters.search ?? '')) {
                navigateWithFilters({ search: searchTerm });
            }
        }, 350);
        return () => clearTimeout(timer);
    }, [searchTerm]);

    const tabs = [
        { id: 'overview', label: t('examinations.tabs.overview') },
        { id: 'types_periods', label: t('examinations.tabs.types_periods') },
        ...(permissions.can_view_bank ? [{ id: 'question_bank', label: t('examinations.tabs.question_bank') }] : []),
        { id: 'committees', label: t('examinations.tabs.committees') },
        { id: 'grading', label: t('examinations.tabs.grading') },
        { id: 'incidents', label: t('examinations.tabs.incidents') },
        ...(permissions.can_view_reports ? [{ id: 'reports', label: t('examinations.tabs.reports') }] : []),
    ];

    return (
        <div className="space-y-6">
            <Head title={t('examinations.title')} />

            <PageHeader
                title={t('examinations.title')}
                description={t('examinations.subtitle')}
                actions={
                    <div className="flex flex-wrap items-center gap-2">
                        {permissions.can_invigilate && (
                            <Button variant="outline" size="sm" asChild>
                                <Link href="/examinations/invigilator/exam-day">
                                    <UserCheck className="me-1.5 h-4 w-4" />
                                    {t('examinations.invigilator_day_btn')}
                                </Link>
                            </Button>
                        )}
                        {permissions.can_create && (
                            <Button size="sm" onClick={() => setCreateExamOpen(true)}>
                                <Plus className="me-1.5 h-4 w-4" />
                                {t('examinations.new_exam')}
                            </Button>
                        )}
                    </div>
                }
            />

            {/* Mini Dashboard */}
            <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6">
                <Card>
                    <CardContent className="flex items-center justify-between pt-4">
                        <div>
                            <p className="text-xs text-muted-foreground">{t('examinations.kpi.total_exams')}</p>
                            <p className="text-2xl font-bold">{formatNumber(stats.total_exams)}</p>
                        </div>
                        <ClipboardList className="h-6 w-6 text-primary/70" />
                    </CardContent>
                </Card>
                <Card>
                    <CardContent className="flex items-center justify-between pt-4">
                        <div>
                            <p className="text-xs text-muted-foreground">{t('examinations.kpi.scheduled_exams')}</p>
                            <p className="text-2xl font-bold text-sky-600">{formatNumber(stats.scheduled_exams)}</p>
                        </div>
                        <Calendar className="h-6 w-6 text-sky-500/70" />
                    </CardContent>
                </Card>
                <Card>
                    <CardContent className="flex items-center justify-between pt-4">
                        <div>
                            <p className="text-xs text-muted-foreground">{t('examinations.kpi.pending_grading')}</p>
                            <p className="text-2xl font-bold text-amber-600">{formatNumber(stats.pending_grading_exams)}</p>
                        </div>
                        <ClipboardCheck className="h-6 w-6 text-amber-500/70" />
                    </CardContent>
                </Card>
                <Card>
                    <CardContent className="flex items-center justify-between pt-4">
                        <div>
                            <p className="text-xs text-muted-foreground">{t('examinations.kpi.open_incidents')}</p>
                            <p className="text-2xl font-bold text-rose-600">{formatNumber(stats.open_incidents)}</p>
                        </div>
                        <AlertTriangle className="h-6 w-6 text-rose-500/70" />
                    </CardContent>
                </Card>
                <Card>
                    <CardContent className="flex items-center justify-between pt-4">
                        <div>
                            <p className="text-xs text-muted-foreground">{t('examinations.kpi.question_bank')}</p>
                            <p className="text-2xl font-bold">{formatNumber(stats.question_bank_count)}</p>
                        </div>
                        <BookOpen className="h-6 w-6 text-primary/70" />
                    </CardContent>
                </Card>
                <Card>
                    <CardContent className="flex items-center justify-between pt-4">
                        <div>
                            <p className="text-xs text-muted-foreground">{t('examinations.kpi.committees')}</p>
                            <p className="text-2xl font-bold">{formatNumber(stats.committees_count)}</p>
                        </div>
                        <Building2 className="h-6 w-6 text-primary/70" />
                    </CardContent>
                </Card>
            </div>

            {/* Tabs */}
            <div className="flex flex-wrap gap-1 border-b pb-2">
                {tabs.map((tab) => (
                    <Button
                        key={tab.id}
                        type="button"
                        size="sm"
                        variant={activeTab === tab.id ? 'default' : 'ghost'}
                        onClick={() => navigateWithFilters({ tab: tab.id })}
                    >
                        {tab.label}
                    </Button>
                ))}
            </div>

            {/* Live Search & Filters */}
            <div className="flex flex-wrap items-center gap-2">
                <div className="relative min-w-56 flex-1">
                    <Search className="pointer-events-none absolute top-2.5 start-2.5 h-4 w-4 text-muted-foreground" />
                    <Input
                        className="h-9 ps-8 text-sm"
                        placeholder={t('examinations.filters.search_placeholder')}
                        value={searchTerm}
                        onChange={(e) => setSearchTerm(e.target.value)}
                    />
                </div>

                <select
                    className={SELECT_CLASS}
                    value={filters.branch_id ?? ''}
                    onChange={(e) => navigateWithFilters({ branch_id: e.target.value || null })}
                >
                    <option value="">{t('examinations.filters.branch')}</option>
                    {lookups.branches.map((b) => (
                        <option key={b.id} value={b.id}>
                            {isAr ? b.name_ar || b.name_en : b.name_en}
                        </option>
                    ))}
                </select>

                <select
                    className={SELECT_CLASS}
                    value={filters.subject_id ?? ''}
                    onChange={(e) => navigateWithFilters({ subject_id: e.target.value || null })}
                >
                    <option value="">{t('examinations.filters.subject')}</option>
                    {lookups.subjects.map((s) => (
                        <option key={s.id} value={s.id}>
                            {isAr ? s.name_ar || s.name_en : s.name_en}
                        </option>
                    ))}
                </select>

                {(activeTab === 'overview' || activeTab === 'grading' || activeTab === 'reports') && (
                    <>
                        <select
                            className={SELECT_CLASS}
                            value={filters.exam_period_id ?? ''}
                            onChange={(e) => navigateWithFilters({ exam_period_id: e.target.value || null })}
                        >
                            <option value="">{t('examinations.filters.period')}</option>
                            {lookups.exam_periods_all.map((p) => (
                                <option key={p.id} value={p.id}>
                                    {isAr ? p.name_ar || p.name_en : p.name_en}
                                </option>
                            ))}
                        </select>

                        <select
                            className={SELECT_CLASS}
                            value={filters.grade_level_id ?? ''}
                            onChange={(e) => navigateWithFilters({ grade_level_id: e.target.value || null })}
                        >
                            <option value="">{t('examinations.filters.grade')}</option>
                            {lookups.grade_levels.map((g) => (
                                <option key={g.id} value={g.id}>
                                    {isAr ? g.name_ar || g.name_en : g.name_en}
                                </option>
                            ))}
                        </select>

                        <select
                            className={SELECT_CLASS}
                            value={filters.status ?? ''}
                            onChange={(e) => navigateWithFilters({ status: e.target.value || null })}
                        >
                            <option value="">{t('examinations.filters.status')}</option>
                            {(['draft', 'scheduled', 'ready', 'in_progress', 'completed', 'cancelled', 'archived'] as const).map((st) => (
                                <option key={st} value={st}>
                                    {t(`examinations.status.${st}`)}
                                </option>
                            ))}
                        </select>
                    </>
                )}

                {activeTab === 'question_bank' && (
                    <>
                        <select
                            className={SELECT_CLASS}
                            value={filters.question_type ?? ''}
                            onChange={(e) => navigateWithFilters({ question_type: e.target.value || null })}
                        >
                            <option value="">{t('examinations.filters.question_type')}</option>
                            {(['mcq', 'true_false', 'short_answer', 'essay', 'matching', 'fill_in_blank', 'numerical'] as const).map((qt) => (
                                <option key={qt} value={qt}>
                                    {t(`examinations.qtype.${qt}`)}
                                </option>
                            ))}
                        </select>
                        <select
                            className={SELECT_CLASS}
                            value={filters.difficulty ?? ''}
                            onChange={(e) => navigateWithFilters({ difficulty: e.target.value || null })}
                        >
                            <option value="">{t('examinations.filters.difficulty')}</option>
                            {(['easy', 'medium', 'hard'] as const).map((d) => (
                                <option key={d} value={d}>
                                    {t(`examinations.difficulty.${d}`)}
                                </option>
                            ))}
                        </select>
                        <select
                            className={SELECT_CLASS}
                            value={filters.tag_id ?? ''}
                            onChange={(e) => navigateWithFilters({ tag_id: e.target.value || null })}
                        >
                            <option value="">{t('examinations.filters.tag')}</option>
                            {lookups.question_tags.map((tg) => (
                                <option key={tg.id} value={tg.id}>
                                    {tg.name}
                                </option>
                            ))}
                        </select>
                    </>
                )}

                <Button
                    type="button"
                    variant="ghost"
                    size="sm"
                    onClick={() => {
                        setSearchTerm('');
                        router.get('/examinations', { tab: activeTab }, { preserveState: true, replace: true });
                    }}
                >
                    {t('examinations.filters.clear')}
                </Button>
            </div>

            {/* Active Tab Body */}
            {activeTab === 'overview' && (
                <OverviewTab
                    exams={exams}
                    lookups={lookups}
                    permissions={permissions}
                    createOpen={createExamOpen}
                    setCreateOpen={setCreateExamOpen}
                />
            )}

            {activeTab === 'types_periods' && (
                <TypesPeriodsTab
                    examTypes={examTypes}
                    examPeriods={examPeriods}
                    lookups={lookups}
                    permissions={permissions}
                />
            )}

            {activeTab === 'question_bank' && (
                <QuestionBankTab questions={questions} lookups={lookups} permissions={permissions} />
            )}

            {activeTab === 'committees' && (
                <CommitteesTab
                    committees={committees}
                    exams={exams.data}
                    lookups={lookups}
                    permissions={permissions}
                />
            )}

            {activeTab === 'grading' && <GradingTab exams={exams} permissions={permissions} />}

            {activeTab === 'incidents' && (
                <IncidentsTab
                    incidents={incidents}
                    exams={exams.data}
                    committees={committees.data}
                    permissions={permissions}
                />
            )}

            {activeTab === 'reports' && (
                <ReportsTab
                    reportRows={reportRows}
                    reportTypes={lookups.report_types}
                    filters={filters}
                    permissions={permissions}
                    onSelectReportType={(report_type) => navigateWithFilters({ tab: 'reports', report_type })}
                />
            )}
        </div>
    );
}
