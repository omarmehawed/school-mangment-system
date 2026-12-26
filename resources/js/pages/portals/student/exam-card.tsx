import { Head } from '@inertiajs/react';
import { IdCard, Info, Printer } from 'lucide-react';
import { PageHeader } from '@/components/shared/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';
import type { StudentProfile } from './types';
import { formatDateTime, formatShortDate, pickLocale } from './types';

type ExamPeriod = {
    id: number;
    name_en: string;
    name_ar: string;
    start_date: string;
    end_date: string;
    status: string;
};

type ExamAllocation = {
    id: number;
    exam_id: number;
    exam_code: string | null;
    exam_title: string;
    subject_name_en: string;
    subject_name_ar: string;
    committee_name_en: string;
    committee_name_ar: string;
    room_name_en: string;
    room_name_ar: string;
    seat_number: string | null;
    window_start_at: string | null;
    window_end_at: string | null;
    duration_minutes: number | null;
};

type Props = {
    student: StudentProfile;
    is_issued: boolean;
    exam_period: ExamPeriod | null;
    instructions: string[];
    allocations: ExamAllocation[];
};

export default function StudentExamCardPage({ student, is_issued, exam_period, instructions, allocations }: Props) {
    const { t, locale } = useLocale();
    const isAr = locale === 'ar';

    useBreadcrumbs([
        { title: t('student_portal.title'), href: '/portal/student' },
        { title: t('student_portal.exam_card_title'), href: '/portal/student/exam-card' },
    ]);

    const studentName = pickLocale(isAr, student.full_name_en, student.full_name_ar);
    const gradeLabel = pickLocale(isAr, student.grade_level_en, student.grade_level_ar);
    const classLabel = pickLocale(isAr, student.class_name_en, student.class_name_ar);
    const yearLabel = pickLocale(isAr, student.academic_year_en, student.academic_year_ar);

    return (
        <div className="space-y-6">
            <Head title={t('student_portal.exam_card_title')} />

            <PageHeader
                title={t('student_portal.exam_card_title')}
                description={t('student_portal.exam_card_subtitle')}
                actions={
                    is_issued ? (
                        <Button type="button" variant="outline" onClick={() => window.print()} className="print:hidden">
                            <Printer className="me-1.5 size-4" />
                            {t('student_portal.print_card')}
                        </Button>
                    ) : undefined
                }
            />

            {!is_issued ? (
                <Card>
                    <CardContent className="flex flex-col items-center justify-center gap-3 py-14 text-center">
                        <div className="flex size-12 items-center justify-center rounded-full bg-muted text-muted-foreground">
                            <IdCard className="size-6" />
                        </div>
                        <h3 className="text-lg font-semibold">{t('student_portal.exam_card_pending_title')}</h3>
                        <p className="max-w-md text-sm text-muted-foreground">
                            {t('student_portal.exam_card_pending_desc')}
                        </p>
                    </CardContent>
                </Card>
            ) : (
                <div className="space-y-6">
                    {/* Student Info Header */}
                    <Card>
                        <CardContent className="grid gap-4 p-5 sm:grid-cols-2 lg:grid-cols-4">
                            <div>
                                <p className="text-xs text-muted-foreground">{t('student_portal.full_name')}</p>
                                <p className="mt-0.5 font-semibold">{studentName}</p>
                            </div>
                            <div>
                                <p className="text-xs text-muted-foreground">{t('student_portal.student_number')}</p>
                                <p className="mt-0.5 font-mono font-semibold">{student.student_number ?? '—'}</p>
                            </div>
                            <div>
                                <p className="text-xs text-muted-foreground">{t('student_portal.grade_class')}</p>
                                <p className="mt-0.5 font-semibold">
                                    {[gradeLabel, classLabel].filter(Boolean).join(' • ') || '—'}
                                </p>
                            </div>
                            <div>
                                <p className="text-xs text-muted-foreground">{t('student_portal.exam_period')}</p>
                                <p className="mt-0.5 font-semibold">
                                    {exam_period
                                        ? pickLocale(isAr, exam_period.name_en, exam_period.name_ar)
                                        : yearLabel || '—'}
                                </p>
                            </div>
                        </CardContent>
                    </Card>

                    {/* Allocations Table */}
                    <Card>
                        <CardContent className="overflow-x-auto p-0">
                            <table className="w-full text-start text-sm">
                                <thead className="border-b bg-muted/50 text-xs uppercase text-muted-foreground">
                                    <tr>
                                        <th className="px-4 py-3 text-start">{t('student_portal.col_subject')}</th>
                                        <th className="px-4 py-3 text-start">{t('student_portal.col_date')}</th>
                                        <th className="px-4 py-3 text-start">{t('student_portal.col_committee')}</th>
                                        <th className="px-4 py-3 text-start">{t('student_portal.col_room')}</th>
                                        <th className="px-4 py-3 text-start">{t('student_portal.col_seat')}</th>
                                        <th className="px-4 py-3 text-start">{t('student_portal.col_time')}</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y">
                                    {allocations.map((row) => (
                                        <tr key={row.id} className="hover:bg-muted/30">
                                            <td className="px-4 py-3 font-medium">
                                                <div>{pickLocale(isAr, row.subject_name_en, row.subject_name_ar)}</div>
                                                <div className="text-xs text-muted-foreground">{row.exam_title}</div>
                                            </td>
                                            <td className="px-4 py-3 whitespace-nowrap">
                                                {formatShortDate(row.window_start_at, locale)}
                                            </td>
                                            <td className="px-4 py-3">
                                                {pickLocale(isAr, row.committee_name_en, row.committee_name_ar) || '—'}
                                            </td>
                                            <td className="px-4 py-3">
                                                {pickLocale(isAr, row.room_name_en, row.room_name_ar) || '—'}
                                            </td>
                                            <td className="px-4 py-3">
                                                <Badge variant="outline" className="font-mono">
                                                    {row.seat_number ?? '—'}
                                                </Badge>
                                            </td>
                                            <td className="px-4 py-3 whitespace-nowrap text-xs text-muted-foreground">
                                                {formatDateTime(row.window_start_at, locale)}
                                                {row.duration_minutes
                                                    ? ` (${row.duration_minutes} ${t('student_portal.minutes_short')})`
                                                    : ''}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </CardContent>
                    </Card>

                    {/* Instructions */}
                    {instructions.length > 0 && (
                        <Card>
                            <CardHeader className="pb-3">
                                <CardTitle className="flex items-center gap-2 text-base">
                                    <Info className="size-4 text-primary" />
                                    {t('student_portal.exam_instructions')}
                                </CardTitle>
                            </CardHeader>
                            <CardContent>
                                <ul className="list-disc space-y-1.5 ps-5 text-sm text-muted-foreground">
                                    {instructions.map((text, idx) => (
                                        <li key={idx} className="whitespace-pre-line">
                                            {text}
                                        </li>
                                    ))}
                                </ul>
                            </CardContent>
                        </Card>
                    )}
                </div>
            )}
        </div>
    );
}
