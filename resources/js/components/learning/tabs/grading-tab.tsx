import { router } from '@inertiajs/react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import type { TranslationKey } from '@/i18n/en';
import { useLocale } from '@/lib/i18n';
import { PaginationBar } from './types';
import type { Paginated, SubmissionRow } from './types';

type Props = {
    submissions: Paginated<SubmissionRow>;
    submissionFilter: string;
    canGrade: boolean;
    onOpenGrade: (idx: number) => void;
};

export function LearningGradingTab({ submissions, submissionFilter, canGrade, onOpenGrade }: Props) {
    const { t, locale } = useLocale();
    const isAr = locale === 'ar';

    return (
        <Card>
            <CardHeader className="flex flex-row flex-wrap items-center justify-between gap-2">
                <CardTitle>{t('learning.tabs.grading')}</CardTitle>
                <div className="flex gap-1.5">
                    {(['pending', 'late', 'graded', 'all'] as const).map((f) => (
                        <Button
                            key={f}
                            size="sm"
                            variant={submissionFilter === f ? 'default' : 'outline'}
                            onClick={() => router.get('/learning', { tab: 'grading', submission_filter: f }, { preserveState: true })}
                        >
                            {f}
                        </Button>
                    ))}
                </div>
            </CardHeader>
            <CardContent className="overflow-x-auto">
                <table className="w-full text-sm">
                    <thead>
                        <tr className="border-b text-xs text-muted-foreground">
                            <th className="py-2 text-start">{t('learning.ui.student')}</th>
                            <th className="py-2 text-start">{t('learning.ui.homework')}</th>
                            <th className="py-2 text-start">{t('learning.ui.status')}</th>
                            <th className="py-2 text-start">{t('learning.ui.score')}</th>
                            <th className="py-2 text-end">{t('common.actions')}</th>
                        </tr>
                    </thead>
                    <tbody className="divide-y">
                        {submissions.data.map((sub, idx) => (
                            <tr key={sub.id}>
                                <td className="py-2.5">
                                    <p className="font-medium">{sub.student_name}</p>
                                    <p className="text-xs text-muted-foreground">{sub.student_number}</p>
                                </td>
                                <td className="py-2.5">{sub.homework_title}</td>
                                <td className="py-2.5">
                                    <Badge variant={sub.is_late ? 'destructive' : 'outline'}>{t(`learning.status.${sub.status}` as TranslationKey)}</Badge>
                                </td>
                                <td className="py-2.5">
                                    {sub.earned_score ?? sub.auto_score ?? '—'} {sub.homework_max_score ? `/ ${sub.homework_max_score}` : ''}
                                </td>
                                <td className="py-2.5 text-end">
                                    {canGrade && (
                                        <Button size="sm" onClick={() => onOpenGrade(idx)}>
                                            {t('learning.ui.grade')}
                                        </Button>
                                    )}
                                </td>
                            </tr>
                        ))}
                        {submissions.data.length === 0 && (
                            <tr>
                                <td colSpan={5} className="py-8 text-center text-muted-foreground">
                                    {t('common.no_records')}
                                </td>
                            </tr>
                        )}
                    </tbody>
                </table>
                <PaginationBar data={submissions} />
            </CardContent>
        </Card>
    );
}
