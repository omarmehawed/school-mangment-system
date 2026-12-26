import { Download, FileSpreadsheet } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { useLocale } from '@/lib/i18n';
import type { ExamFilters, ExamPermissions, Paginated } from '../types';
import { PaginationBar } from '@/components/shared/pagination-bar';

type Props = {
    reportRows: Paginated<Record<string, unknown>>;
    reportTypes: string[];
    filters: ExamFilters;
    permissions: ExamPermissions;
    onSelectReportType: (reportType: string) => void;
};

export function ReportsTab({ reportRows, reportTypes, filters, permissions, onSelectReportType }: Props) {
    const { t } = useLocale();

    const activeReportType = filters.report_type || 'exam_schedule';

    const buildExportUrl = (format: 'xlsx' | 'pdf') => {
        const params = new URLSearchParams();
        params.set('report_type', activeReportType);
        const filterKeys: Array<keyof ExamFilters> = [
            'search',
            'branch_id',
            'academic_year_id',
            'academic_term_id',
            'exam_period_id',
            'grade_level_id',
            'school_class_id',
            'subject_id',
            'exam_id',
        ];
        for (const key of filterKeys) {
            const val = filters[key];
            if (val !== null && val !== undefined && String(val).trim() !== '') {
                params.set(key, String(val));
            }
        }
        return `/examinations/reports/export/${format}?${params.toString()}`;
    };

    const columns = reportRows.data.length > 0 ? Object.keys(reportRows.data[0]).filter((k) => k !== 'id') : [];

    return (
        <div className="space-y-4">
            <Card>
                <CardHeader className="flex flex-wrap flex-row items-center justify-between gap-3 py-4">
                    <CardTitle className="text-base">{t('examinations.tabs.reports')}</CardTitle>
                    {permissions.can_export_reports && (
                        <div className="flex items-center gap-2">
                            <Button variant="outline" size="sm" asChild>
                                <a href={buildExportUrl('xlsx')}>
                                    <FileSpreadsheet className="me-1.5 h-4 w-4" />
                                    {t('examinations.actions.export_xlsx')}
                                </a>
                            </Button>
                            <Button variant="outline" size="sm" asChild>
                                <a href={buildExportUrl('pdf')}>
                                    <Download className="me-1.5 h-4 w-4" />
                                    {t('examinations.actions.export_pdf')}
                                </a>
                            </Button>
                        </div>
                    )}
                </CardHeader>
                <CardContent className="space-y-4">
                    <div className="flex flex-wrap gap-2">
                        {reportTypes.map((rt) => (
                            <Button
                                key={rt}
                                type="button"
                                size="sm"
                                variant={activeReportType === rt ? 'default' : 'outline'}
                                onClick={() => onSelectReportType(rt)}
                            >
                                {t(`examinations.reports.${rt}`)}
                            </Button>
                        ))}
                    </div>

                    <div className="overflow-x-auto rounded-md border">
                        <table className="w-full text-sm">
                            <thead className="border-b bg-muted/40 text-xs text-muted-foreground">
                                <tr>
                                    {columns.length === 0 ? (
                                        <th className="px-4 py-2.5 text-start">{t(`examinations.reports.${activeReportType}`)}</th>
                                    ) : (
                                        columns.map((col) => (
                                            <th key={col} className="px-4 py-2.5 text-start capitalize">
                                                {col.replace(/_/g, ' ')}
                                            </th>
                                        ))
                                    )}
                                </tr>
                            </thead>
                            <tbody className="divide-y">
                                {reportRows.data.length === 0 ? (
                                    <tr>
                                        <td colSpan={Math.max(1, columns.length)} className="px-4 py-8 text-center text-muted-foreground">
                                            {t('examinations.no_report_rows')}
                                        </td>
                                    </tr>
                                ) : (
                                    reportRows.data.map((row, idx) => (
                                        <tr key={idx} className="hover:bg-muted/20">
                                            {columns.map((col) => (
                                                <td key={col} className="px-4 py-2.5 text-xs">
                                                    {row[col] !== null && row[col] !== undefined && String(row[col]) !== '' ? String(row[col]) : '—'}
                                                </td>
                                            ))}
                                        </tr>
                                    ))
                                )}
                            </tbody>
                        </table>
                        <PaginationBar paginator={reportRows} />
                    </div>
                </CardContent>
            </Card>
        </div>
    );
}
