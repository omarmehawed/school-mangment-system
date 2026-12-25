import { router } from '@inertiajs/react';
import { FileSpreadsheet } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader } from '@/components/ui/card';
import type { TranslationKey } from '@/i18n/en';
import { useLocale } from '@/lib/i18n';
import { PaginationBar } from './types';
import type { Paginated, ReportRow } from './types';

type Props = {
    reportType: string;
    reportData: Paginated<ReportRow>;
    canExport: boolean;
};

const REPORT_TYPES = [
    'homework_completion',
    'pending_grading',
    'late_submissions',
    'lesson_completion',
    'space_progress',
    'teacher_publishing',
] as const;

export function LearningReportsTab({ reportType, reportData, canExport }: Props) {
    const { t } = useLocale();

    return (
        <Card>
            <CardHeader className="flex flex-row flex-wrap items-center justify-between gap-2">
                <div className="flex flex-wrap gap-1.5">
                    {REPORT_TYPES.map((rt) => (
                        <Button
                            key={rt}
                            size="sm"
                            variant={reportType === rt ? 'default' : 'outline'}
                            onClick={() => router.get('/learning', { tab: 'reports', report_type: rt }, { preserveState: true })}
                        >
                            {t(`learning.reports.${rt}` as TranslationKey)}
                        </Button>
                    ))}
                </div>
                {canExport && (
                    <Button size="sm" variant="outline" asChild>
                        <a href={`/learning/reports/export?report_type=${reportType}`}>
                            <FileSpreadsheet className="me-1.5 h-4 w-4" />
                            Excel (.xlsx)
                        </a>
                    </Button>
                )}
            </CardHeader>
            <CardContent className="overflow-x-auto">
                <table className="w-full text-sm">
                    <tbody className="divide-y">
                        {reportData.data.map((row, idx) => (
                            <tr key={idx}>
                                <td className="py-2 font-medium">{row.col1}</td>
                                <td className="py-2">{row.col2}</td>
                                <td className="py-2">{row.col3}</td>
                                <td className="py-2">{row.col4}</td>
                                <td className="py-2">{row.col5}</td>
                                <td className="py-2">
                                    <Badge variant="outline">{row.col6}</Badge>
                                </td>
                            </tr>
                        ))}
                        {reportData.data.length === 0 && (
                            <tr>
                                <td colSpan={6} className="py-8 text-center text-muted-foreground">
                                    {t('common.no_records')}
                                </td>
                            </tr>
                        )}
                    </tbody>
                </table>
                <PaginationBar data={reportData} />
            </CardContent>
        </Card>
    );
}
