import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { useLocale } from '@/lib/i18n';
import type { ReadinessRow } from '../types';

type Props = {
    rows: ReadinessRow[];
};

export function ReadinessTab({ rows }: Props) {
    const { t, locale, formatNumber } = useLocale();
    const isAr = locale === 'ar';

    return (
        <Card>
            <CardHeader>
                <CardTitle className="text-base">{t('results.readiness.title')}</CardTitle>
            </CardHeader>
            <CardContent>
                {rows.length === 0 ? (
                    <p className="py-8 text-center text-sm text-muted-foreground">{t('results.readiness.empty')}</p>
                ) : (
                    <div className="overflow-x-auto">
                        <table className="w-full text-sm">
                            <thead>
                                <tr className="border-b text-start text-xs text-muted-foreground">
                                    <th className="p-2 text-start">{t('results.readiness.col_class')}</th>
                                    <th className="p-2 text-start">{t('results.readiness.col_subject')}</th>
                                    <th className="p-2 text-start">{t('results.readiness.col_students')}</th>
                                    <th className="p-2 text-start">{t('results.readiness.col_approved_scores')}</th>
                                    <th className="p-2 text-start">{t('results.readiness.col_calculated')}</th>
                                    <th className="p-2 text-start">{t('results.readiness.col_published')}</th>
                                    <th className="p-2 text-start">{t('results.readiness.col_dirty')}</th>
                                    <th className="p-2 text-start">{t('results.readiness.col_status')}</th>
                                </tr>
                            </thead>
                            <tbody>
                                {rows.map((row) => (
                                    <tr key={`${row.school_class_id}-${row.subject_id}`} className="border-b last:border-0">
                                        <td className="p-2 font-medium">{isAr ? row.class_name_ar : row.class_name_en}</td>
                                        <td className="p-2">{isAr ? row.subject_name_ar : row.subject_name_en}</td>
                                        <td className="p-2">{formatNumber(row.total_students)}</td>
                                        <td className="p-2">{formatNumber(row.approved_scores_count)}</td>
                                        <td className="p-2">{formatNumber(row.calculated_count)}</td>
                                        <td className="p-2">{formatNumber(row.published_count)}</td>
                                        <td className="p-2">
                                            {row.dirty_count > 0 ? (
                                                <Badge variant="destructive">{formatNumber(row.dirty_count)}</Badge>
                                            ) : (
                                                formatNumber(0)
                                            )}
                                        </td>
                                        <td className="p-2">
                                            <Badge variant={row.is_ready ? 'default' : 'secondary'}>
                                                {row.is_ready ? t('results.readiness.ready') : t('results.readiness.incomplete')}
                                            </Badge>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
            </CardContent>
        </Card>
    );
}
