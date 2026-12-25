import { Link } from '@inertiajs/react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import type { TranslationKey } from '@/i18n/en';
import { useLocale } from '@/lib/i18n';
import { PaginationBar } from './types';
import type { Paginated, SpaceRow } from './types';

export function LearningSpacesTab({ spaces }: { spaces: Paginated<SpaceRow> }) {
    const { t, locale, formatNumber } = useLocale();
    const isAr = locale === 'ar';

    return (
        <Card>
            <CardHeader>
                <CardTitle>{t('learning.tabs.spaces')}</CardTitle>
            </CardHeader>
            <CardContent className="overflow-x-auto">
                <table className="w-full text-sm">
                    <thead>
                        <tr className="border-b text-start text-xs text-muted-foreground">
                            <th className="py-2 text-start">{t('learning.ui.subject')}</th>
                            <th className="py-2 text-start">{t('learning.ui.grade_class')}</th>
                            <th className="py-2 text-start">{t('learning.ui.published_lessons')}</th>
                            <th className="py-2 text-start">{t('learning.ui.homework_2')}</th>
                            <th className="py-2 text-start">{t('learning.ui.status')}</th>
                            <th className="py-2 text-end">{t('common.actions')}</th>
                        </tr>
                    </thead>
                    <tbody className="divide-y">
                        {spaces.data.map((sp) => (
                            <tr key={sp.id}>
                                <td className="py-2.5 font-medium">{isAr ? sp.subject_name_ar : sp.subject_name_en}</td>
                                <td className="py-2.5">
                                    {isAr ? `${sp.grade_name_ar} — ${sp.class_name_ar}` : `${sp.grade_name_en} — ${sp.class_name_en}`}
                                </td>
                                <td className="py-2.5">{formatNumber(sp.published_lessons_count)}</td>
                                <td className="py-2.5">{formatNumber(sp.homework_count)}</td>
                                <td className="py-2.5">
                                    <Badge variant="outline">{t(`learning.status.${sp.status}` as TranslationKey)}</Badge>
                                </td>
                                <td className="py-2.5 text-end">
                                    <Button size="sm" variant="outline" asChild>
                                        <Link href={`/learning/spaces/${sp.id}`}>{t('learning.ui.open_space')}</Link>
                                    </Button>
                                </td>
                            </tr>
                        ))}
                        {spaces.data.length === 0 && (
                            <tr>
                                <td colSpan={6} className="py-8 text-center text-muted-foreground">
                                    {t('common.no_records')}
                                </td>
                            </tr>
                        )}
                    </tbody>
                </table>
                <PaginationBar data={spaces} />
            </CardContent>
        </Card>
    );
}
