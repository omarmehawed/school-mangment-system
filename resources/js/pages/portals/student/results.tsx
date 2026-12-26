import { Head } from '@inertiajs/react';
import { Award, Download, FileText } from 'lucide-react';
import { useState } from 'react';
import { PageHeader } from '@/components/shared/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';
import type { StudentProfile } from './types';
import { formatShortDate, pickLocale } from './types';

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

type Props = {
    student: StudentProfile;
    quiz_results: ExamResultItem[];
    examination_results: ExamResultItem[];
    academic_results: {
        term_results: TermResult[];
        annual_results: AnnualResult[];
        subject_results: SubjectResult[];
    };
    documents: ReportDocument[];
};

export default function StudentResultsPage({
    quiz_results,
    examination_results,
    academic_results,
    documents,
}: Props) {
    const { t, locale } = useLocale();
    const isAr = locale === 'ar';
    const [activeTab, setActiveTab] = useState<'quizzes' | 'examinations' | 'academic'>('quizzes');

    useBreadcrumbs([
        { title: t('student_portal.title'), href: '/portal/student' },
        { title: t('student_portal.results_title'), href: '/portal/student/results' },
    ]);

    const renderExamScoreList = (items: ExamResultItem[], emptyText: string) => {
        if (items.length === 0) {
            return (
                <Card>
                    <CardContent className="py-12 text-center text-sm text-muted-foreground">{emptyText}</CardContent>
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
                                    {pickLocale(isAr, item.subject_name_en, item.subject_name_ar)}
                                    {item.graded_at ? ` • ${formatShortDate(item.graded_at, locale)}` : ''}
                                </p>
                            </div>
                            <div className="shrink-0 text-end">
                                <p className="text-base font-bold">
                                    {item.score} / {item.max_score}
                                </p>
                                <Badge variant={item.passed ? 'default' : 'destructive'} className="mt-1">
                                    {item.percentage}% • {item.passed ? t('student_portal.passed') : t('student_portal.failed')}
                                </Badge>
                            </div>
                        </CardContent>
                    </Card>
                ))}
            </div>
        );
    };

    const hasAcademic =
        academic_results.term_results.length > 0 ||
        academic_results.annual_results.length > 0 ||
        academic_results.subject_results.length > 0 ||
        documents.length > 0;

    return (
        <div className="space-y-6">
            <Head title={t('student_portal.results_title')} />

            <PageHeader
                title={t('student_portal.results_title')}
                description={t('student_portal.results_subtitle')}
            />

            {/* 3 Clearly Separated Tabs */}
            <div className="flex flex-wrap items-center gap-2 border-b pb-3">
                <Button
                    type="button"
                    size="sm"
                    variant={activeTab === 'quizzes' ? 'default' : 'outline'}
                    onClick={() => setActiveTab('quizzes')}
                    className="gap-2"
                >
                    <span>{t('student_portal.tab_quizzes')}</span>
                    <Badge variant={activeTab === 'quizzes' ? 'secondary' : 'outline'} className="px-1.5 py-0 text-xs">
                        {quiz_results.length}
                    </Badge>
                </Button>
                <Button
                    type="button"
                    size="sm"
                    variant={activeTab === 'examinations' ? 'default' : 'outline'}
                    onClick={() => setActiveTab('examinations')}
                    className="gap-2"
                >
                    <span>{t('student_portal.tab_examinations')}</span>
                    <Badge
                        variant={activeTab === 'examinations' ? 'secondary' : 'outline'}
                        className="px-1.5 py-0 text-xs"
                    >
                        {examination_results.length}
                    </Badge>
                </Button>
                <Button
                    type="button"
                    size="sm"
                    variant={activeTab === 'academic' ? 'default' : 'outline'}
                    onClick={() => setActiveTab('academic')}
                    className="gap-2"
                >
                    <span>{t('student_portal.tab_academic')}</span>
                    <Badge
                        variant={activeTab === 'academic' ? 'secondary' : 'outline'}
                        className="px-1.5 py-0 text-xs"
                    >
                        {academic_results.term_results.length + academic_results.subject_results.length}
                    </Badge>
                </Button>
            </div>

            {activeTab === 'quizzes' && renderExamScoreList(quiz_results, t('student_portal.no_quiz_results'))}

            {activeTab === 'examinations' &&
                renderExamScoreList(examination_results, t('student_portal.no_exam_results'))}

            {activeTab === 'academic' &&
                (!hasAcademic ? (
                    <Card>
                        <CardContent className="py-12 text-center text-sm text-muted-foreground">
                            {t('student_portal.no_academic_results')}
                        </CardContent>
                    </Card>
                ) : (
                    <div className="space-y-6">
                        {/* Term Standing */}
                        {academic_results.term_results.length > 0 && (
                            <Card>
                                <CardHeader className="pb-3">
                                    <CardTitle className="flex items-center gap-2 text-base">
                                        <Award className="size-4 text-primary" />
                                        {t('student_portal.term_standing')}
                                    </CardTitle>
                                </CardHeader>
                                <CardContent className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                                    {academic_results.term_results.map((term) => (
                                        <div key={term.id} className="space-y-2 rounded-lg border p-4">
                                            <div className="flex items-start justify-between gap-2">
                                                <div>
                                                    <p className="font-semibold">
                                                        {pickLocale(isAr, term.term_name_en, term.term_name_ar)}
                                                    </p>
                                                    <p className="text-xs text-muted-foreground">
                                                        {pickLocale(isAr, term.academic_year_en, term.academic_year_ar)}
                                                    </p>
                                                </div>
                                                <Badge variant={term.passed ? 'default' : 'destructive'}>
                                                    {term.percentage}%
                                                </Badge>
                                            </div>
                                            <div className="flex flex-wrap items-center gap-2 text-xs text-muted-foreground">
                                                {term.grade_label && (
                                                    <span>
                                                        {t('student_portal.grade_label')}: {term.grade_label}
                                                    </span>
                                                )}
                                                {term.class_rank !== null && (
                                                    <span>
                                                        • {t('student_portal.rank_label')}: #{term.class_rank}
                                                    </span>
                                                )}
                                            </div>
                                        </div>
                                    ))}
                                </CardContent>
                            </Card>
                        )}

                        {/* Subject Grades */}
                        {academic_results.subject_results.length > 0 && (
                            <Card>
                                <CardHeader className="pb-3">
                                    <CardTitle className="text-base">{t('student_portal.subject_grades')}</CardTitle>
                                </CardHeader>
                                <CardContent className="space-y-2">
                                    {academic_results.subject_results.map((subj) => (
                                        <div
                                            key={subj.id}
                                            className="flex flex-wrap items-center justify-between gap-2 rounded-lg border p-3"
                                        >
                                            <div>
                                                <p className="font-medium">
                                                    {pickLocale(isAr, subj.subject_name_en, subj.subject_name_ar)}
                                                </p>
                                                {(subj.term_name_en || subj.term_name_ar) && (
                                                    <p className="text-xs text-muted-foreground">
                                                        {pickLocale(isAr, subj.term_name_en, subj.term_name_ar)}
                                                    </p>
                                                )}
                                            </div>
                                            <div className="flex items-center gap-2">
                                                <span className="text-sm font-semibold">
                                                    {subj.final_score} / {subj.max_score}
                                                </span>
                                                <Badge variant={subj.passed ? 'default' : 'destructive'}>
                                                    {subj.grade_label ?? `${subj.percentage}%`}
                                                </Badge>
                                            </div>
                                        </div>
                                    ))}
                                </CardContent>
                            </Card>
                        )}

                        {/* Report Card PDF Downloads */}
                        {documents.length > 0 && (
                            <Card>
                                <CardHeader className="pb-3">
                                    <CardTitle className="flex items-center gap-2 text-base">
                                        <FileText className="size-4 text-primary" />
                                        {t('student_portal.report_cards')}
                                    </CardTitle>
                                </CardHeader>
                                <CardContent className="space-y-2.5">
                                    {documents.map((doc) => (
                                        <div
                                            key={doc.id}
                                            className="flex flex-wrap items-center justify-between gap-3 rounded-lg border p-3"
                                        >
                                            <div>
                                                <p className="font-medium">
                                                    {pickLocale(isAr, doc.title_en, doc.title_ar)}
                                                </p>
                                                <p className="text-xs text-muted-foreground">
                                                    {pickLocale(isAr, doc.academic_year_en, doc.academic_year_ar)} •{' '}
                                                    {formatShortDate(doc.issued_at, locale)}
                                                </p>
                                            </div>
                                            <Button size="sm" variant="outline" asChild>
                                                <a href={doc.download_url}>
                                                    <Download className="me-1.5 size-4" />
                                                    {t('student_portal.download_pdf')}
                                                </a>
                                            </Button>
                                        </div>
                                    ))}
                                </CardContent>
                            </Card>
                        )}
                    </div>
                ))}
        </div>
    );
}
