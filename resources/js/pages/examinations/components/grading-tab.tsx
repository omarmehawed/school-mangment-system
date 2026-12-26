import { Link } from '@inertiajs/react';
import { ClipboardCheck, EyeOff } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { useLocale } from '@/lib/i18n';
import type { ExamPermissions, ExamRow, Paginated } from '../types';
import { statusBadgeClass } from '../types';
import { PaginationBar } from '@/components/shared/pagination-bar';

type Props = {
    exams: Paginated<ExamRow>;
    permissions: ExamPermissions;
};

export function GradingTab({ exams, permissions }: Props) {
    const { t, locale, formatNumber } = useLocale();
    const isAr = locale === 'ar';

    return (
        <Card>
            <CardContent className="p-0">
                <div className="overflow-x-auto">
                    <table className="w-full text-sm">
                        <thead className="border-b bg-muted/40 text-xs text-muted-foreground">
                            <tr>
                                <th className="px-4 py-3 text-start">{t('examinations.cols.exam')}</th>
                                <th className="px-4 py-3 text-start">{t('examinations.cols.subject_grade')}</th>
                                <th className="px-4 py-3 text-start">{t('examinations.cols.counts')}</th>
                                <th className="px-4 py-3 text-start">{t('examinations.fields.grading_status')}</th>
                                <th className="px-4 py-3 text-end">{t('examinations.cols.actions')}</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y">
                            {exams.data.length === 0 ? (
                                <tr>
                                    <td colSpan={5} className="px-4 py-8 text-center text-muted-foreground">
                                        {t('examinations.no_exams')}
                                    </td>
                                </tr>
                            ) : (
                                exams.data.map((exam) => (
                                    <tr key={exam.id} className="hover:bg-muted/20">
                                        <td className="px-4 py-3">
                                            <div className="font-medium">{exam.title}</div>
                                            <div className="text-xs text-muted-foreground">{exam.code}</div>
                                        </td>
                                        <td className="px-4 py-3 text-xs">
                                            <div>{isAr ? exam.subject_ar || exam.subject_en : exam.subject_en}</div>
                                            <div className="text-muted-foreground">{isAr ? exam.grade_ar || exam.grade_en : exam.grade_en}</div>
                                        </td>
                                        <td className="px-4 py-3 text-xs">
                                            {formatNumber(exam.graded_scores_count)} / {formatNumber(exam.participations_count)}
                                        </td>
                                        <td className="px-4 py-3">
                                            <span className={`inline-flex rounded-full px-2 py-0.5 text-xs font-medium ${statusBadgeClass(exam.grading_status)}`}>
                                                {t(`examinations.grading_status.${exam.grading_status}`)}
                                            </span>
                                        </td>
                                        <td className="px-4 py-3 text-end">
                                            {(permissions.can_grade || permissions.can_moderate || permissions.can_publish) && (
                                                <div className="flex justify-end gap-2">
                                                    <Button size="sm" asChild>
                                                        <Link href={`/examinations/exams/${exam.id}/grading`}>
                                                            <ClipboardCheck className="me-1.5 h-3.5 w-3.5" />
                                                            {t('examinations.actions.grading')}
                                                        </Link>
                                                    </Button>
                                                    <Button variant="outline" size="sm" asChild>
                                                        <Link href={`/examinations/exams/${exam.id}/grading?anonymous=1`}>
                                                            <EyeOff className="me-1.5 h-3.5 w-3.5" />
                                                            {t('examinations.grading.anonymous_mode')}
                                                        </Link>
                                                    </Button>
                                                </div>
                                            )}
                                        </td>
                                    </tr>
                                ))
                            )}
                        </tbody>
                    </table>
                </div>
                <PaginationBar paginator={exams} />
            </CardContent>
        </Card>
    );
}
