import { FileSpreadsheet, FileText } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { useLocale } from '@/lib/i18n';
import type { FinanceFilters, FinanceReportPayload } from '../types';

type Props = {
    report: FinanceReportPayload;
    reportTypes: string[];
    filters: FinanceFilters;
    onNavigate: (patch: Partial<FinanceFilters>) => void;
};

const SELECT_CLASS =
    'flex h-9 rounded-md border border-input bg-background px-3 py-1 text-sm shadow-xs focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring';

export function ReportsTab({ report, reportTypes, filters, onNavigate }: Props) {
    const { t } = useLocale();

    const buildExportUrl = (format: 'xlsx' | 'pdf') => {
        const params = new URLSearchParams();
        params.set('report_type', report.report_type);
        if (filters.branch_id) {
            params.set('branch_id', String(filters.branch_id));
        }
        return `/finance/reports/export.${format}?${params.toString()}`;
    };

    const { current_page, last_page, total } = report.pagination;

    return (
        <Card>
            <CardHeader className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <CardTitle>{t('finance.reports.title')}</CardTitle>
                <div className="flex flex-wrap items-center gap-2">
                    <select
                        className={SELECT_CLASS}
                        value={report.report_type}
                        onChange={(e) => onNavigate({ report_type: e.target.value, page: 1 })}
                        aria-label={t('finance.reports.select_type')}
                    >
                        {reportTypes.map((rt) => (
                            <option key={rt} value={rt}>
                                {t(`finance.reports.types.${rt}`)}
                            </option>
                        ))}
                    </select>

                    <Button variant="outline" size="sm" asChild>
                        <a href={buildExportUrl('xlsx')}>
                            <FileSpreadsheet className="me-1.5 size-4" />
                            {t('finance.reports.export_xlsx')}
                        </a>
                    </Button>

                    <Button variant="outline" size="sm" asChild>
                        <a href={buildExportUrl('pdf')} target="_blank" rel="noreferrer">
                            <FileText className="me-1.5 size-4" />
                            {t('finance.reports.export_pdf')}
                        </a>
                    </Button>
                </div>
            </CardHeader>

            <CardContent className="space-y-4">
                <div className="rounded-md border overflow-x-auto">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                {report.headers.map((header, idx) => (
                                    <TableHead key={idx}>{header}</TableHead>
                                ))}
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {report.rows.length === 0 ? (
                                <TableRow>
                                    <TableCell
                                        colSpan={Math.max(report.headers.length, 1)}
                                        className="py-8 text-center text-muted-foreground"
                                    >
                                        {t('finance.common.no_records')}
                                    </TableCell>
                                </TableRow>
                            ) : (
                                report.rows.map((row, rowIdx) => (
                                    <TableRow key={rowIdx}>
                                        {row.map((cell, cellIdx) => (
                                            <TableCell key={cellIdx}>{cell ?? '—'}</TableCell>
                                        ))}
                                    </TableRow>
                                ))
                            )}
                        </TableBody>
                    </Table>
                </div>

                <div className="flex items-center justify-between text-xs text-muted-foreground">
                    <span>
                        {t('finance.common.pagination_summary', {
                            page: current_page,
                            lastPage: last_page,
                            total,
                        })}
                    </span>
                    <div className="flex gap-2">
                        <Button
                            variant="outline"
                            size="sm"
                            disabled={current_page <= 1}
                            onClick={() => onNavigate({ page: current_page - 1 })}
                        >
                            {t('finance.common.previous')}
                        </Button>
                        <Button
                            variant="outline"
                            size="sm"
                            disabled={current_page >= last_page}
                            onClick={() => onNavigate({ page: current_page + 1 })}
                        >
                            {t('finance.common.next')}
                        </Button>
                    </div>
                </div>
            </CardContent>
        </Card>
    );
}
