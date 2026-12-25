import { router } from '@inertiajs/react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import type { TranslationKey } from '@/i18n/en';
import { useLocale } from '@/lib/i18n';
import { PaginationBar } from './types';
import type { CompletionGridData, HomeworkRow, Paginated } from './types';

type Props = {
    homeworks: Paginated<HomeworkRow>;
    completionGrid: CompletionGridData | null;
    canMarkCompletion: boolean;
    canReleaseGrades: boolean;
};

export function LearningHomeworkTab({ homeworks, completionGrid, canMarkCompletion, canReleaseGrades }: Props) {
    const { t, locale } = useLocale();
    const isAr = locale === 'ar';

    const cycleCompletion = (homeworkId: number, studentId: number, current: 'done' | 'partial' | 'not_done') => {
        const next = current === 'not_done' ? 'done' : current === 'done' ? 'partial' : 'not_done';
        router.post(`/learning/homework/${homeworkId}/completion-marks`, { student_id: studentId, state: next }, { preserveScroll: true });
    };

    return (
        <div className="space-y-4">
            <Card>
                <CardHeader>
                    <CardTitle>{t('learning.tabs.homework')}</CardTitle>
                </CardHeader>
                <CardContent className="overflow-x-auto">
                    <table className="w-full text-sm">
                        <thead>
                            <tr className="border-b text-xs text-muted-foreground">
                                <th className="py-2 text-start">{t('learning.ui.title')}</th>
                                <th className="py-2 text-start">{t('learning.ui.subject_class')}</th>
                                <th className="py-2 text-start">{t('learning.ui.type')}</th>
                                <th className="py-2 text-start">{t('learning.ui.due_date')}</th>
                                <th className="py-2 text-start">{t('learning.ui.status')}</th>
                                <th className="py-2 text-end">{t('common.actions')}</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y">
                            {homeworks.data.map((hw) => (
                                <tr key={hw.id}>
                                    <td className="py-2.5 font-medium">{hw.title}</td>
                                    <td className="py-2.5">
                                        {isAr ? `${hw.subject_name_ar} — ${hw.class_name_ar}` : `${hw.subject_name_en} — ${hw.class_name_en}`}
                                    </td>
                                    <td className="py-2.5">
                                        <Badge variant="secondary">{t(`learning.type.${hw.submission_type}` as TranslationKey)}</Badge>
                                    </td>
                                    <td className="py-2.5">{hw.due_at ?? '—'}</td>
                                    <td className="py-2.5">
                                        <Badge variant="outline">{t(`learning.status.${hw.status}` as TranslationKey)}</Badge>
                                    </td>
                                    <td className="py-2.5 text-end">
                                        <div className="flex justify-end gap-1.5">
                                            {hw.submission_type === 'no_submission' && canMarkCompletion && (
                                                <Button
                                                    size="sm"
                                                    variant="outline"
                                                    onClick={() => router.get('/learning', { tab: 'homework', completion_homework_id: hw.id }, { preserveScroll: true })}
                                                >
                                                    {t('learning.completion_grid')}
                                                </Button>
                                            )}
                                            {canReleaseGrades && !hw.grades_released && hw.submissions_count > 0 && (
                                                <Button
                                                    size="sm"
                                                    variant="secondary"
                                                    onClick={() => router.post(`/learning/homework/${hw.id}/release-grades`, {}, { preserveScroll: true })}
                                                >
                                                    {t('learning.release_grades')}
                                                </Button>
                                            )}
                                        </div>
                                    </td>
                                </tr>
                            ))}
                            {homeworks.data.length === 0 && (
                                <tr>
                                    <td colSpan={6} className="py-8 text-center text-muted-foreground">
                                        {t('common.no_records')}
                                    </td>
                                </tr>
                            )}
                        </tbody>
                    </table>
                    <PaginationBar data={homeworks} />
                </CardContent>
            </Card>

            {completionGrid && (
                <Card>
                    <CardHeader>
                        <CardTitle>
                            {t('learning.completion_grid')}: {completionGrid.title}
                        </CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div className="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                            {completionGrid.students.map((st) => (
                                <button
                                    key={st.student_id}
                                    type="button"
                                    onClick={() => cycleCompletion(completionGrid.homework_id, st.student_id, st.state)}
                                    className={`flex items-center justify-between rounded-lg border p-3 text-start transition ${
                                        st.state === 'done'
                                            ? 'border-emerald-400 bg-emerald-50 dark:bg-emerald-950/30'
                                            : st.state === 'partial'
                                              ? 'border-amber-400 bg-amber-50 dark:bg-amber-950/30'
                                              : 'bg-background hover:bg-muted/50'
                                    }`}
                                >
                                    <div>
                                        <p className="font-medium">{st.student_name}</p>
                                        <p className="text-xs text-muted-foreground">{st.student_number}</p>
                                    </div>
                                    <Badge variant="outline">{t(`learning.status.${st.state}` as TranslationKey)}</Badge>
                                </button>
                            ))}
                        </div>
                    </CardContent>
                </Card>
            )}
        </div>
    );
}
