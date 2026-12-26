import { Head } from '@inertiajs/react';
import { Award, Download, FileText, Scale } from 'lucide-react';
import { useState } from 'react';
import { PageHeader } from '@/components/shared/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';
import { ChildSwitcherBar } from './components/child-switcher-bar';
import type { ParentPortalBaseProps } from './types';
import { formatDateTime, formatShortDate, pickLocale, withChildQuery } from './types';

type ExamResultItem = {
    id: number;
    exam_id: number;
    exam_title: string;
    exam_type_en: string;
    exam_type_ar: string;
    subject_name_en: string;
    subject_name_ar: string;
    score: number;
    max_score: number;
    percentage: number;
    passed: boolean;
    graded_at: string | null;
};

type TermResult = {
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

type AnnualResult = {
    id: number;
    academic_year_en: string;
    academic_year_ar: string;
    percentage: number;
    grade_label: string | null;
    passed: boolean;
    academic_decision: string | null;
    class_rank: number | null;
};

type SubjectResult = {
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

type ReportDocument = {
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

type GradeAppealItem = {
    id: number;
    subject_result_id: number;
    subject_name_en: string;
    subject_name_ar: string;
    reason: string;
    status: string;
    decision_note: string | null;
    created_at: string | null;
};

type Props = ParentPortalBaseProps & {
    quiz_results: ExamResultItem[];
    examination_results: ExamResultItem[];
    academic_results: {
        term_results: TermResult[];
        annual_results: AnnualResult[];
        subject_results: SubjectResult[];
    };
    documents: ReportDocument[];
    appeals: GradeAppealItem[];
};

export default function ParentResultsPage({
    children,
    selectedChild,
    selected_child_id,
    quiz_results,
    examination_results,
    academic_results,
    documents,
    appeals,
}: Props) {
    const { t, locale } = useLocale();
    const isAr = locale === 'ar';
    const [activeTab, setActiveTab] = useState<'quizzes' | 'examinations' | 'academic' | 'documents' | 'appeals'>(
        'quizzes',
    );

    useBreadcrumbs([
        { title: t('portal.parent.title'), href: withChildQuery('/portal/parent', selected_child_id) },
        {
            title: t('portal.parent.results_title'),
            href: withChildQuery('/portal/parent/results', selected_child_id),
        },
    ]);

    const renderExamScoreList = (items: ExamResultItem[]) => {
        if (items.length === 0) {
            return (
                <Card>
                    <CardContent className="py-10 text-center text-sm text-muted-foreground">
                        {t('portal.parent.no_results_yet')}
                    </CardContent>
                </Card>
            );
        }

        return (
            <div className="grid gap-3 sm:grid-cols-2">
                {items.map((item) => (
                    <Card key={item.id}>
                        <CardContent className="flex items-start justify-between gap-3 p-4">
                            <div className="min-w-0 space-y-1">
                                <p className="truncate font-semibold">{item.exam_title}</p>
                                <p className="text-xs text-muted-foreground">
                                    {pickLocale(isAr, item.subject_name_en, item.subject_name_ar)} •{' '}
                                    {pickLocale(isAr, item.exam_type_en, item.exam_type_ar)}
                                </p>
                                {item.graded_at && (
                                    <p className="text-[11px] text-muted-foreground">
                                        {formatShortDate(item.graded_at, locale)}
                                    </p>
                                )}
                            </div>
                            <div className="flex shrink-0 flex-col items-end gap-1">
                                <span className="font-mono text-base font-bold">
                                    {item.score} / {item.max_score}
                                </span>
                                <Badge variant={item.passed ? 'default' : 'destructive'}>
                                    {item.percentage}%
                                </Badge>
                            </div>
                        </CardContent>
                    </Card>
                ))}
            </div>
        );
    };

    const tabs = [
        { key: 'quizzes', label: t('portal.parent.tab_quiz_results'), count: quiz_results.length },
        { key: 'examinations', label: t('portal.parent.tab_exam_results'), count: examination_results.length },
        {
            key: 'academic',
            label: t('portal.parent.tab_academic_results'),
            count:
                academic_results.term_results.length +
                academic_results.annual_results.length +
                academic_results.subject_results.length,
        },
        { key: 'documents', label: t('portal.parent.tab_report_cards'), count: documents.length },
        { key: 'appeals', label: t('portal.parent.tab_appeals'), count: appeals.length },
    ] as const;

    return (
        <div className="space-y-6">
            <Head title={t('portal.parent.results_title')} />

            <PageHeader
                title={t('portal.parent.results_title')}
                description={t('portal.parent.results_subtitle')}
            />

            <ChildSwitcherBar childrenList={children} selectedChild={selectedChild} />

            {/* Tabs */}
            <div className="flex flex-wrap gap-2">
                {tabs.map((tab) => (
                    <Button
                        key={tab.key}
                        type="button"
                        size="sm"
                        variant={activeTab === tab.key ? 'default' : 'outline'}
                        onClick={() => setActiveTab(tab.key)}
                    >
                        {tab.label}
                        <Badge variant="secondary" className="ms-1.5 px-1.5 text-[11px]">
                            {tab.count}
                        </Badge>
                    </Button>
                ))}
            </div>

            {activeTab === 'quizzes' && renderExamScoreList(quiz_results)}
            {activeTab === 'examinations' && renderExamScoreList(examination_results)}

            {activeTab === 'academic' && (
                <div className="space-y-5">
                    {/* Term Results */}
                    <Card>
                        <CardHeader className="pb-3">
                            <CardTitle className="flex items-center gap-2 text-base">
                                <Award className="size-4 text-primary" />
                                {t('portal.parent.term_results_section')}
                            </CardTitle>
                        </CardHeader>
                        <CardContent>
                            {academic_results.term_results.length === 0 ? (
                                <p className="py-6 text-center text-sm text-muted-foreground">
                                    {t('portal.parent.no_results_yet')}
                                </p>
                            ) : (
                                <div className="grid gap-3 sm:grid-cols-2">
                                    {academic_results.term_results.map((tr) => (
                                        <div
                                            key={tr.id}
                                            className="flex items-center justify-between gap-3 rounded-lg border p-3.5"
                                        >
                                            <div>
                                                <p className="font-semibold">
                                                    {pickLocale(isAr, tr.term_name_en, tr.term_name_ar)}
                                                </p>
                                                <p className="text-xs text-muted-foreground">
                                                    {pickLocale(isAr, tr.academic_year_en, tr.academic_year_ar)}
                                                    {tr.class_rank !== null
                                                        ? ` • ${t('portal.parent.rank_label')} #${tr.class_rank}`
                                                        : ''}
                                                </p>
                                            </div>
                                            <div className="flex items-center gap-2">
                                                <span className="text-lg font-bold text-primary">
                                                    {tr.percentage}%
                                                </span>
                                                {tr.grade_label && <Badge variant="outline">{tr.grade_label}</Badge>}
                                                <Badge variant={tr.passed ? 'default' : 'destructive'}>
                                                    {tr.passed
                                                        ? t('portal.parent.status_passed')
                                                        : t('portal.parent.status_failed')}
                                                </Badge>
                                            </div>
                                        </div>
                                    ))}
                                </div>
                            )}
                        </CardContent>
                    </Card>

                    {/* Annual Results */}
                    {academic_results.annual_results.length > 0 && (
                        <Card>
                            <CardHeader className="pb-3">
                                <CardTitle className="text-base">{t('portal.parent.annual_results_section')}</CardTitle>
                            </CardHeader>
                            <CardContent className="grid gap-3 sm:grid-cols-2">
                                {academic_results.annual_results.map((ar) => (
                                    <div
                                        key={ar.id}
                                        className="flex items-center justify-between gap-3 rounded-lg border p-3.5"
                                    >
                                        <div>
                                            <p className="font-semibold">
                                                {pickLocale(isAr, ar.academic_year_en, ar.academic_year_ar)}
                                            </p>
                                            {ar.academic_decision && (
                                                <p className="text-xs text-muted-foreground">{ar.academic_decision}</p>
                                            )}
                                        </div>
                                        <div className="flex items-center gap-2">
                                            <span className="text-lg font-bold text-primary">{ar.percentage}%</span>
                                            {ar.grade_label && <Badge variant="outline">{ar.grade_label}</Badge>}
                                        </div>
                                    </div>
                                ))}
                            </CardContent>
                        </Card>
                    )}

                    {/* Subject Results */}
                    <Card>
                        <CardHeader className="pb-3">
                            <CardTitle className="text-base">{t('portal.parent.subject_results_section')}</CardTitle>
                        </CardHeader>
                        <CardContent>
                            {academic_results.subject_results.length === 0 ? (
                                <p className="py-6 text-center text-sm text-muted-foreground">
                                    {t('portal.parent.no_results_yet')}
                                </p>
                            ) : (
                                <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                                    {academic_results.subject_results.map((sr) => (
                                        <div
                                            key={sr.id}
                                            className="flex items-center justify-between gap-2 rounded-lg border p-3"
                                        >
                                            <div className="min-w-0">
                                                <p className="truncate font-medium">
                                                    {pickLocale(isAr, sr.subject_name_en, sr.subject_name_ar)}
                                                </p>
                                                {(sr.term_name_en || sr.term_name_ar) && (
                                                    <p className="text-xs text-muted-foreground">
                                                        {pickLocale(isAr, sr.term_name_en, sr.term_name_ar)}
                                                    </p>
                                                )}
                                            </div>
                                            <div className="text-end">
                                                <p className="font-mono text-sm font-semibold">
                                                    {sr.final_score} / {sr.max_score}
                                                </p>
                                                <Badge variant={sr.passed ? 'secondary' : 'destructive'}>
                                                    {sr.percentage}%
                                                </Badge>
                                            </div>
                                        </div>
                                    ))}
                                </div>
                            )}
                        </CardContent>
                    </Card>
                </div>
            )}

            {activeTab === 'documents' && (
                <Card>
                    <CardHeader className="pb-3">
                        <CardTitle className="flex items-center gap-2 text-base">
                            <FileText className="size-4 text-primary" />
                            {t('portal.parent.tab_report_cards')}
                        </CardTitle>
                    </CardHeader>
                    <CardContent>
                        {documents.length === 0 ? (
                            <p className="py-8 text-center text-sm text-muted-foreground">
                                {t('portal.parent.no_documents')}
                            </p>
                        ) : (
                            <div className="space-y-2.5">
                                {documents.map((doc) => (
                                    <div
                                        key={doc.id}
                                        className="flex flex-wrap items-center justify-between gap-3 rounded-lg border p-3.5"
                                    >
                                        <div className="min-w-0">
                                            <p className="truncate font-semibold">
                                                {pickLocale(isAr, doc.title_en, doc.title_ar)}
                                            </p>
                                            <p className="text-xs text-muted-foreground">
                                                {doc.document_number} •{' '}
                                                {pickLocale(isAr, doc.academic_year_en, doc.academic_year_ar)} •{' '}
                                                {formatShortDate(doc.issued_at, locale)}
                                            </p>
                                        </div>
                                        <Button variant="outline" size="sm" asChild>
                                            <a href={doc.download_url}>
                                                <Download className="me-1.5 size-4" />
                                                {t('portal.parent.download_pdf')}
                                            </a>
                                        </Button>
                                    </div>
                                ))}
                            </div>
                        )}
                    </CardContent>
                </Card>
            )}

            {activeTab === 'appeals' && (
                <Card>
                    <CardHeader className="pb-3">
                        <CardTitle className="flex items-center gap-2 text-base">
                            <Scale className="size-4 text-primary" />
                            {t('portal.parent.tab_appeals')}
                        </CardTitle>
                    </CardHeader>
                    <CardContent>
                        {appeals.length === 0 ? (
                            <p className="py-8 text-center text-sm text-muted-foreground">
                                {t('portal.parent.no_appeals')}
                            </p>
                        ) : (
                            <div className="space-y-3">
                                {appeals.map((appeal) => (
                                    <div key={appeal.id} className="space-y-1.5 rounded-lg border p-3.5">
                                        <div className="flex flex-wrap items-center justify-between gap-2">
                                            <p className="font-semibold">
                                                {pickLocale(isAr, appeal.subject_name_en, appeal.subject_name_ar)}
                                            </p>
                                            <Badge variant="secondary">{appeal.status}</Badge>
                                        </div>
                                        <p className="text-sm text-muted-foreground">{appeal.reason}</p>
                                        {appeal.decision_note && (
                                            <p className="rounded bg-muted/40 px-2.5 py-1.5 text-xs text-muted-foreground">
                                                {t('portal.parent.decision_note')}: {appeal.decision_note}
                                            </p>
                                        )}
                                        {appeal.created_at && (
                                            <p className="text-[11px] text-muted-foreground">
                                                {formatDateTime(appeal.created_at, locale)}
                                            </p>
                                        )}
                                    </div>
                                ))}
                            </div>
                        )}
                    </CardContent>
                </Card>
            )}
        </div>
    );
}
