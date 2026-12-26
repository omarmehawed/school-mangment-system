import { Head, Link, router } from '@inertiajs/react';
import { AlertTriangle, Award, CheckCircle2, FileText, GraduationCap, MessageSquareWarning, Search } from 'lucide-react';
import { useEffect, useState } from 'react';
import { PageHeader } from '@/components/shared/page-header';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';
import { AppealsTab } from './components/appeals-tab';
import { CalculationsTab } from './components/calculations-tab';
import { DocumentsTab } from './components/documents-tab';
import { ReadinessTab } from './components/readiness-tab';
import { ReportsTab } from './components/reports-tab';
import { ScoresTab } from './components/scores-tab';
import type {
    AnnualResultRow,
    AssessmentScoreRow,
    BatchPdfJobRow,
    GradeAppealRow,
    IssuedDocumentRow,
    Paginated,
    ReadinessRow,
    ReportCardTemplateRow,
    ResultsFilters,
    ResultsKpis,
    ResultsLookups,
    SubjectResultRow,
    TermResultRow,
} from './types';

type Props = {
    activeTab: string;
    can_manage_promotion?: boolean;
    filters: ResultsFilters;
    kpis: ResultsKpis;
    readinessMatrix: ReadinessRow[];
    scores: Paginated<AssessmentScoreRow>;
    subjectResults: Paginated<SubjectResultRow>;
    termResults: TermResultRow[];
    annualResults: AnnualResultRow[];
    documents: Paginated<IssuedDocumentRow>;
    appeals: Paginated<GradeAppealRow>;
    templates: ReportCardTemplateRow[];
    batchPdfJobs: BatchPdfJobRow[];
    lookups: ResultsLookups;
};

const SELECT_CLASS =
    'flex h-9 rounded-md border border-input bg-background px-2.5 py-1 text-xs shadow-xs focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring';

export default function ResultsHubPage({
    activeTab,
    can_manage_promotion = false,
    filters,
    kpis,
    readinessMatrix,
    scores,
    subjectResults,
    termResults,
    annualResults,
    documents,
    appeals,
    templates,
    batchPdfJobs,
    lookups,
}: Props) {
    const { t, locale, formatNumber } = useLocale();
    const isAr = locale === 'ar';

    useBreadcrumbs([{ title: t('results.title'), href: '/results' }]);

    const [searchTerm, setSearchTerm] = useState(filters.search ?? '');

    const navigateWithFilters = (patch: Partial<ResultsFilters>) => {
        const merged: Record<string, string> = {};
        const next = { ...filters, tab: activeTab, ...patch };
        for (const [k, v] of Object.entries(next)) {
            if (v !== null && v !== undefined && String(v).trim() !== '') {
                merged[k] = String(v);
            }
        }
        router.get('/results', merged, { preserveState: true, replace: true });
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
        { id: 'readiness', label: t('results.tabs.readiness') },
        { id: 'scores', label: t('results.tabs.scores') },
        { id: 'calculations', label: t('results.tabs.calculations') },
        { id: 'documents', label: t('results.tabs.documents') },
        { id: 'appeals', label: t('results.tabs.appeals') },
        { id: 'reports', label: t('results.tabs.reports') },
    ];

    return (
        <div className="space-y-6">
            <Head title={t('results.title')} />

            <PageHeader
                title={t('results.title')}
                description={t('results.subtitle')}
                actions={
                    can_manage_promotion ? (
                        <Button asChild>
                            <Link href="/results/promotion-wizard">
                                <GraduationCap className="me-1.5 h-4 w-4" />
                                {t('results.promotion_wizard')}
                            </Link>
                        </Button>
                    ) : undefined
                }
            />

            <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
                <Card>
                    <CardContent className="flex items-center justify-between p-4">
                        <div>
                            <div className="text-xs text-muted-foreground">{t('results.kpi.calculated')}</div>
                            <div className="mt-1 text-2xl font-bold">{formatNumber(kpis.calculated_results)}</div>
                        </div>
                        <Award className="h-5 w-5 text-muted-foreground" />
                    </CardContent>
                </Card>
                <Card>
                    <CardContent className="flex items-center justify-between p-4">
                        <div>
                            <div className="text-xs text-muted-foreground">{t('results.kpi.published')}</div>
                            <div className="mt-1 text-2xl font-bold">{formatNumber(kpis.published_results)}</div>
                        </div>
                        <CheckCircle2 className="h-5 w-5 text-emerald-600" />
                    </CardContent>
                </Card>
                <Card>
                    <CardContent className="flex items-center justify-between p-4">
                        <div>
                            <div className="text-xs text-muted-foreground">{t('results.kpi.dirty')}</div>
                            <div className="mt-1 text-2xl font-bold">{formatNumber(kpis.dirty_results)}</div>
                        </div>
                        <AlertTriangle className="h-5 w-5 text-amber-600" />
                    </CardContent>
                </Card>
                <Card>
                    <CardContent className="flex items-center justify-between p-4">
                        <div>
                            <div className="text-xs text-muted-foreground">{t('results.kpi.documents')}</div>
                            <div className="mt-1 text-2xl font-bold">{formatNumber(kpis.issued_documents)}</div>
                        </div>
                        <FileText className="h-5 w-5 text-muted-foreground" />
                    </CardContent>
                </Card>
                <Card>
                    <CardContent className="flex items-center justify-between p-4">
                        <div>
                            <div className="text-xs text-muted-foreground">{t('results.kpi.open_appeals')}</div>
                            <div className="mt-1 text-2xl font-bold">{formatNumber(kpis.open_appeals)}</div>
                        </div>
                        <MessageSquareWarning className="h-5 w-5 text-rose-600" />
                    </CardContent>
                </Card>
            </div>

            <div className="flex flex-wrap items-center gap-2">
                <div className="relative min-w-[220px] flex-1">
                    <Search className="pointer-events-none absolute start-2.5 top-2.5 h-4 w-4 text-muted-foreground" />
                    <Input
                        className="h-9 ps-8 text-xs"
                        placeholder={t('results.search_placeholder')}
                        value={searchTerm}
                        onChange={(e) => setSearchTerm(e.target.value)}
                    />
                </div>
                <select
                    className={SELECT_CLASS}
                    value={filters.academic_year_id ?? ''}
                    onChange={(e) =>
                        navigateWithFilters({ academic_year_id: e.target.value ? Number(e.target.value) : null })
                    }
                >
                    <option value="">{t('results.filter.all_years')}</option>
                    {lookups.academicYears.map((y) => (
                        <option key={y.id} value={y.id}>
                            {isAr ? y.name_ar : y.name_en}
                        </option>
                    ))}
                </select>
                <select
                    className={SELECT_CLASS}
                    value={filters.academic_term_id ?? ''}
                    onChange={(e) =>
                        navigateWithFilters({ academic_term_id: e.target.value ? Number(e.target.value) : null })
                    }
                >
                    <option value="">{t('results.filter.all_terms')}</option>
                    {lookups.academicTerms.map((term) => (
                        <option key={term.id} value={term.id}>
                            {isAr ? term.name_ar : term.name_en}
                        </option>
                    ))}
                </select>
                <select
                    className={SELECT_CLASS}
                    value={filters.school_class_id ?? ''}
                    onChange={(e) =>
                        navigateWithFilters({ school_class_id: e.target.value ? Number(e.target.value) : null })
                    }
                >
                    <option value="">{t('results.filter.all_classes')}</option>
                    {lookups.classes.map((c) => (
                        <option key={c.id} value={c.id}>
                            {isAr ? c.name_ar : c.name_en}
                        </option>
                    ))}
                </select>
                <select
                    className={SELECT_CLASS}
                    value={filters.subject_id ?? ''}
                    onChange={(e) =>
                        navigateWithFilters({ subject_id: e.target.value ? Number(e.target.value) : null })
                    }
                >
                    <option value="">{t('results.filter.all_subjects')}</option>
                    {lookups.subjects.map((s) => (
                        <option key={s.id} value={s.id}>
                            {isAr ? s.name_ar : s.name_en}
                        </option>
                    ))}
                </select>
            </div>

            <div className="flex flex-wrap gap-1 border-b">
                {tabs.map((tab) => (
                    <button
                        key={tab.id}
                        type="button"
                        onClick={() => navigateWithFilters({ tab: tab.id })}
                        className={`border-b-2 px-3 py-2 text-sm font-medium transition-colors ${
                            activeTab === tab.id
                                ? 'border-primary text-primary'
                                : 'border-transparent text-muted-foreground hover:text-foreground'
                        }`}
                    >
                        {tab.label}
                    </button>
                ))}
            </div>

            {activeTab === 'readiness' && <ReadinessTab rows={readinessMatrix} />}
            {activeTab === 'scores' && <ScoresTab scores={scores} lookups={lookups} filters={filters} />}
            {activeTab === 'calculations' && (
                <CalculationsTab
                    subjectResults={subjectResults}
                    termResults={termResults}
                    annualResults={annualResults}
                    lookups={lookups}
                    filters={filters}
                />
            )}
            {activeTab === 'documents' && (
                <DocumentsTab
                    documents={documents}
                    templates={templates}
                    batchPdfJobs={batchPdfJobs}
                    lookups={lookups}
                    filters={filters}
                />
            )}
            {activeTab === 'appeals' && <AppealsTab appeals={appeals} />}
            {activeTab === 'reports' && <ReportsTab filters={filters} />}
        </div>
    );
}
