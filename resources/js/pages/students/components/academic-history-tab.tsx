import { Download } from 'lucide-react';
import { useEffect, useState } from 'react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { useLocale } from '@/lib/i18n';

type AcademicHistoryYear = {
    academic_year_id: number;
    academic_year_en: string;
    academic_year_ar: string;
    grade_level_en: string;
    grade_level_ar: string;
    class_name_en: string | null;
    class_name_ar: string | null;
    enrollment_status: string;
    annual_result: {
        id: number;
        percentage: number;
        grade_label: string | null;
        passed: boolean;
        academic_decision: string | null;
        class_rank: number | null;
        status: string;
    } | null;
    term_results: Array<{
        id: number;
        term_name_en: string;
        term_name_ar: string;
        percentage: number;
        grade_label: string | null;
        passed: boolean;
        status: string;
    }>;
    subject_results: Array<{
        id: number;
        subject_name_en: string;
        subject_name_ar: string;
        final_score: number;
        max_score: number;
        percentage: number;
        grade_label: string | null;
        passed: boolean;
        status: string;
    }>;
    promotion: {
        decision: string;
        is_override: boolean;
        to_grade_level_en: string | null;
        to_grade_level_ar: string | null;
    } | null;
    documents: Array<{
        id: number;
        document_number: string;
        document_type: string;
        status: string;
        issued_at: string;
    }>;
};

type AcademicHistoryPayload = {
    student_id: number;
    years: AcademicHistoryYear[];
};

type Props = {
    studentId: number;
};

export function AcademicHistoryTab({ studentId }: Props) {
    const { t, locale, formatDate } = useLocale();
    const isAr = locale === 'ar';

    const [loading, setLoading] = useState(true);
    const [years, setYears] = useState<AcademicHistoryYear[]>([]);

    useEffect(() => {
        let cancelled = false;
        setLoading(true);

        fetch(`/results/students/${studentId}/academic-history`, {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin',
        })
            .then((res) => (res.ok ? res.json() : Promise.reject(new Error('Failed'))))
            .then((data: AcademicHistoryPayload) => {
                if (!cancelled) {
                    setYears(Array.isArray(data.years) ? data.years : []);
                }
            })
            .catch(() => {
                if (!cancelled) {
                    setYears([]);
                }
            })
            .finally(() => {
                if (!cancelled) {
                    setLoading(false);
                }
            });

        return () => {
            cancelled = true;
        };
    }, [studentId]);

    if (loading) {
        return (
            <Card>
                <CardContent className="py-8 text-center text-sm text-muted-foreground">
                    {t('results.history.loading')}
                </CardContent>
            </Card>
        );
    }

    if (years.length === 0) {
        return (
            <Card>
                <CardContent className="py-8 text-center text-sm text-muted-foreground">
                    {t('results.history.empty')}
                </CardContent>
            </Card>
        );
    }

    return (
        <div className="space-y-4">
            {years.map((year) => (
                <Card key={year.academic_year_id}>
                    <CardHeader className="flex flex-row flex-wrap items-center justify-between gap-2">
                        <div>
                            <CardTitle className="text-base">
                                {isAr ? year.academic_year_ar : year.academic_year_en} —{' '}
                                {isAr ? year.grade_level_ar : year.grade_level_en}
                                {year.class_name_en && (
                                    <span className="ms-2 text-sm font-normal text-muted-foreground">
                                        ({isAr ? year.class_name_ar : year.class_name_en})
                                    </span>
                                )}
                            </CardTitle>
                        </div>
                        <div className="flex flex-wrap items-center gap-2">
                            <Badge variant="outline">{year.enrollment_status}</Badge>
                            {year.promotion && (
                                <Badge variant="secondary">
                                    {t('results.history.promotion')}: {year.promotion.decision}
                                </Badge>
                            )}
                        </div>
                    </CardHeader>
                    <CardContent className="space-y-4">
                        {year.annual_result && (
                            <div className="rounded-lg border p-3 text-sm">
                                <div className="font-medium">{t('results.history.annual_summary')}</div>
                                <div className="mt-1 flex flex-wrap gap-4 text-xs text-muted-foreground">
                                    <span>{year.annual_result.percentage}%</span>
                                    <span>{year.annual_result.grade_label ?? '-'}</span>
                                    <span>{year.annual_result.academic_decision ?? '-'}</span>
                                    <Badge variant="outline">{year.annual_result.status}</Badge>
                                </div>
                            </div>
                        )}

                        {year.term_results.length > 0 && (
                            <div>
                                <div className="mb-2 text-xs font-semibold text-muted-foreground">
                                    {t('results.history.term_results')}
                                </div>
                                <div className="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                                    {year.term_results.map((term) => (
                                        <div key={term.id} className="rounded border p-2.5 text-sm">
                                            <div className="font-medium">
                                                {isAr ? term.term_name_ar : term.term_name_en}
                                            </div>
                                            <div className="mt-1 flex items-center justify-between text-xs text-muted-foreground">
                                                <span>
                                                    {term.percentage}% ({term.grade_label ?? '-'})
                                                </span>
                                                <Badge variant="secondary">{term.status}</Badge>
                                            </div>
                                        </div>
                                    ))}
                                </div>
                            </div>
                        )}

                        {year.subject_results.length > 0 && (
                            <div>
                                <div className="mb-2 text-xs font-semibold text-muted-foreground">
                                    {t('results.history.subject_results')}
                                </div>
                                <div className="overflow-x-auto">
                                    <table className="w-full text-xs">
                                        <thead>
                                            <tr className="border-b text-start text-muted-foreground">
                                                <th className="p-1.5 text-start">{t('results.calc.col_subject')}</th>
                                                <th className="p-1.5 text-start">{t('results.calc.col_score')}</th>
                                                <th className="p-1.5 text-start">{t('results.calc.col_percentage')}</th>
                                                <th className="p-1.5 text-start">{t('results.calc.col_grade')}</th>
                                                <th className="p-1.5 text-start">{t('results.calc.col_status')}</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            {year.subject_results.map((sr) => (
                                                <tr key={sr.id} className="border-b last:border-0">
                                                    <td className="p-1.5 font-medium">
                                                        {isAr ? sr.subject_name_ar : sr.subject_name_en}
                                                    </td>
                                                    <td className="p-1.5">
                                                        {sr.final_score} / {sr.max_score}
                                                    </td>
                                                    <td className="p-1.5">{sr.percentage}%</td>
                                                    <td className="p-1.5">{sr.grade_label ?? '-'}</td>
                                                    <td className="p-1.5">{sr.status}</td>
                                                </tr>
                                            ))}
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        )}

                        {year.documents.length > 0 && (
                            <div>
                                <div className="mb-2 text-xs font-semibold text-muted-foreground">
                                    {t('results.history.documents')}
                                </div>
                                <div className="flex flex-wrap gap-2">
                                    {year.documents.map((doc) => (
                                        <Button key={doc.id} size="sm" variant="outline" asChild>
                                            <a href={`/results/documents/${doc.id}/download`} target="_blank" rel="noreferrer">
                                                <Download className="me-1.5 h-3.5 w-3.5" />
                                                {doc.document_number} ({formatDate(doc.issued_at)})
                                            </a>
                                        </Button>
                                    ))}
                                </div>
                            </div>
                        )}
                    </CardContent>
                </Card>
            ))}
        </div>
    );
}
