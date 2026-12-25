import { Download } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { useLocale } from '@/lib/i18n';
import type { ResultsFilters } from '../types';

type Props = {
    filters: ResultsFilters;
};

export function ReportsTab({ filters }: Props) {
    const { t } = useLocale();

    const params = new URLSearchParams();
    if (filters.academic_year_id) {
        params.set('academic_year_id', String(filters.academic_year_id));
    }
    if (filters.school_class_id) {
        params.set('school_class_id', String(filters.school_class_id));
    }
    const exportUrl = `/results/reports/export${params.toString() ? `?${params.toString()}` : ''}`;

    return (
        <Card>
            <CardHeader>
                <CardTitle className="text-base">{t('results.reports.title')}</CardTitle>
                <CardDescription>{t('results.reports.desc')}</CardDescription>
            </CardHeader>
            <CardContent>
                <Button asChild>
                    <a href={exportUrl}>
                        <Download className="me-1.5 h-4 w-4" />
                        {t('results.reports.download_csv')}
                    </a>
                </Button>
            </CardContent>
        </Card>
    );
}
