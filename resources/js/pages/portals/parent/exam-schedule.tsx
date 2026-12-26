import { Head } from '@inertiajs/react';
import { CalendarDays, IdCard, Info, Printer } from 'lucide-react';
import { PageHeader } from '@/components/shared/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';
import { ChildSwitcherBar } from './components/child-switcher-bar';
import type { ParentPortalBaseProps } from './types';
import { formatDateTime, formatShortDate, pickLocale, withChildQuery } from './types';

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

type ScheduledExam = {
    id: number;
    code: string;
    title: string;
    delivery_mode: string;
    exam_type_en: string;
    exam_type_ar: string;
    exam_period_en: string | null;
    exam_period_ar: string | null;
    subject_name_en: string;
    subject_name_ar: string;
    window_start_at: string | null;
    window_end_at: string | null;
    duration_minutes: number | null;
    max_score: number;
    status: string;
};

type Props = ParentPortalBaseProps & {
    exam_card: {
        is_issued: boolean;
        exam_period: ExamPeriod | null;
        instructions: string[];
        allocations: ExamAllocation[];
    };
    scheduled_exams: ScheduledExam[];
};

export default function ParentExamSchedulePage({
    children,
    selectedChild,
    selected_child_id,
    exam_card,
    scheduled_exams,
}: Props) {
    const { t, locale } = useLocale();
    const isAr = locale === 'ar';

    useBreadcrumbs([
        { title: t('portal.parent.title'), href: withChildQuery('/portal/parent', selected_child_id) },
        {
            title: t('portal.parent.exam_schedule_title'),
            href: withChildQuery('/portal/parent/exam-schedule', selected_child_id),
        },
    ]);

    const childName = selectedChild ? pickLocale(isAr, selectedChild.full_name_en, selectedChild.full_name_ar) : '—';
    const gradeLabel = selectedChild
        ? pickLocale(isAr, selectedChild.grade_level_en, selectedChild.grade_level_ar)
        : '';
    const classLabel = selectedChild
        ? pickLocale(isAr, selectedChild.class_name_en, selectedChild.class_name_ar)
        : '';

    return (
        <div className="space-y-6">
            <Head title={t('portal.parent.exam_schedule_title')} />

            <PageHeader
                title={t('portal.parent.exam_schedule_title')}
                description={t('portal.parent.exam_schedule_subtitle')}
                actions={
                    exam_card.is_issued ? (
                        <Button type="button" variant="outline" onClick={() => window.print()} className="print:hidden">
                            <Printer className="me-1.5 size-4" />
                            {t('portal.parent.print_exam_card')}
                        </Button>
                    ) : undefined
                }
            />

            <ChildSwitcherBar childrenList={children} selectedChild={selectedChild} />

            {/* Exam Card Section */}
            <Card>
                <CardHeader className="flex flex-row items-center justify-between space-y-0 pb-3">
                    <CardTitle className="flex items-center gap-2 text-base">
                        <IdCard className="size-4 text-primary" />
                        {t('portal.parent.exam_card_section')}
                    </CardTitle>
                    <Badge variant={exam_card.is_issued ? 'default' : 'secondary'}>
                        {exam_card.is_issued
                            ? t('portal.parent.exam_card_issued')
                            : t('portal.parent.exam_card_pending')}
                    </Badge>
                </CardHeader>
                <CardContent className="space-y-4">
                    {!exam_card.is_issued ? (
                        <div className="flex flex-col items-center justify-center gap-2 py-8 text-center">
                            <IdCard className="size-8 text-muted-foreground/60" />
                            <p className="font-medium">{t('portal.parent.exam_card_pending_title')}</p>
                            <p className="max-w-md text-sm text-muted-foreground">
                                {t('portal.parent.exam_card_pending_desc')}
                            </p>
                        </div>
                    ) : (
                        <>
                            {/* Card Summary Strip */}
                            <div className="grid gap-3 rounded-lg border bg-muted/20 p-4 sm:grid-cols-2 lg:grid-cols-4">
                                <div>
                                    <p className="text-xs text-muted-foreground">{t('portal.parent.student_label')}</p>
                                    <p className="mt-0.5 font-semibold">{childName}</p>
                                </div>
                                <div>
                                    <p className="text-xs text-muted-foreground">{t('portal.parent.student_number')}</p>
                                    <p className="mt-0.5 font-mono font-semibold">
                                        {selectedChild?.student_number ?? '—'}
                                    </p>
                                </div>
                                <div>
                                    <p className="text-xs text-muted-foreground">{t('portal.parent.grade_class')}</p>
                                    <p className="mt-0.5 font-semibold">
                                        {[gradeLabel, classLabel].filter(Boolean).join(' • ') || '—'}
                                    </p>
                                </div>
                                <div>
                                    <p className="text-xs text-muted-foreground">{t('portal.parent.exam_period')}</p>
                                    <p className="mt-0.5 font-semibold">
                                        {exam_card.exam_period
                                            ? pickLocale(
                                                  isAr,
                                                  exam_card.exam_period.name_en,
                                                  exam_card.exam_period.name_ar,
                                              )
                                            : '—'}
                                    </p>
                                    {exam_card.exam_period && (
                                        <p className="text-[11px] text-muted-foreground">
                                            {formatShortDate(exam_card.exam_period.start_date, locale)} —{' '}
                                            {formatShortDate(exam_card.exam_period.end_date, locale)}
                                        </p>
                                    )}
                                </div>
                            </div>

                            {/* Instructions */}
                            {exam_card.instructions.length > 0 && (
                                <div className="rounded-lg border border-blue-200 bg-blue-50/50 p-3.5">
                                    <p className="mb-1.5 flex items-center gap-1.5 text-xs font-semibold text-blue-900">
                                        <Info className="size-3.5" />
                                        {t('portal.parent.exam_instructions')}
                                    </p>
                                    <ul className="list-disc space-y-1 ps-5 text-xs text-blue-900/90">
                                        {exam_card.instructions.map((line, idx) => (
                                            <li key={idx}>{line}</li>
                                        ))}
                                    </ul>
                                </div>
                            )}

                            {/* Allocations Table */}
                            <div className="overflow-x-auto rounded-lg border">
                                <Table>
                                    <TableHeader>
                                        <TableRow>
                                            <TableHead>{t('portal.parent.subject_col')}</TableHead>
                                            <TableHead>{t('portal.parent.committee_col')}</TableHead>
                                            <TableHead>{t('portal.parent.room_label')}</TableHead>
                                            <TableHead>{t('portal.parent.seat_col')}</TableHead>
                                            <TableHead>{t('portal.parent.date_time_col')}</TableHead>
                                        </TableRow>
                                    </TableHeader>
                                    <TableBody>
                                        {exam_card.allocations.map((alloc) => (
                                            <TableRow key={alloc.id}>
                                                <TableCell className="font-medium">
                                                    <div>
                                                        <p>
                                                            {pickLocale(
                                                                isAr,
                                                                alloc.subject_name_en,
                                                                alloc.subject_name_ar,
                                                            )}
                                                        </p>
                                                        <p className="text-xs text-muted-foreground">
                                                            {alloc.exam_title}
                                                        </p>
                                                    </div>
                                                </TableCell>
                                                <TableCell>
                                                    {pickLocale(isAr, alloc.committee_name_en, alloc.committee_name_ar)}
                                                </TableCell>
                                                <TableCell>
                                                    {pickLocale(isAr, alloc.room_name_en, alloc.room_name_ar)}
                                                </TableCell>
                                                <TableCell className="font-mono font-semibold">
                                                    {alloc.seat_number ?? '—'}
                                                </TableCell>
                                                <TableCell className="text-xs">
                                                    {formatDateTime(alloc.window_start_at, locale)}
                                                </TableCell>
                                            </TableRow>
                                        ))}
                                    </TableBody>
                                </Table>
                            </div>
                        </>
                    )}
                </CardContent>
            </Card>

            {/* Scheduled Exams Table */}
            <Card>
                <CardHeader className="pb-3">
                    <CardTitle className="flex items-center gap-2 text-base">
                        <CalendarDays className="size-4 text-primary" />
                        {t('portal.parent.scheduled_exams_section')}
                    </CardTitle>
                </CardHeader>
                <CardContent>
                    {scheduled_exams.length === 0 ? (
                        <p className="py-8 text-center text-sm text-muted-foreground">
                            {t('portal.parent.no_scheduled_exams')}
                        </p>
                    ) : (
                        <div className="overflow-x-auto rounded-lg border">
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>{t('portal.parent.exam_col')}</TableHead>
                                        <TableHead>{t('portal.parent.subject_col')}</TableHead>
                                        <TableHead>{t('portal.parent.delivery_mode_col')}</TableHead>
                                        <TableHead>{t('portal.parent.date_time_col')}</TableHead>
                                        <TableHead>{t('portal.parent.duration_label')}</TableHead>
                                        <TableHead>{t('portal.parent.status_col')}</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {scheduled_exams.map((exam) => (
                                        <TableRow key={exam.id}>
                                            <TableCell className="font-medium">
                                                <p>{exam.title}</p>
                                                <p className="text-xs text-muted-foreground">
                                                    {pickLocale(isAr, exam.exam_type_en, exam.exam_type_ar)}
                                                </p>
                                            </TableCell>
                                            <TableCell>
                                                {pickLocale(isAr, exam.subject_name_en, exam.subject_name_ar)}
                                            </TableCell>
                                            <TableCell>
                                                <Badge variant="outline">{exam.delivery_mode}</Badge>
                                            </TableCell>
                                            <TableCell className="text-xs">
                                                {formatDateTime(exam.window_start_at, locale)}
                                            </TableCell>
                                            <TableCell className="text-xs">
                                                {exam.duration_minutes
                                                    ? `${exam.duration_minutes} ${t('portal.parent.minutes_unit')}`
                                                    : '—'}
                                            </TableCell>
                                            <TableCell>
                                                <Badge variant="secondary">{exam.status}</Badge>
                                            </TableCell>
                                        </TableRow>
                                    ))}
                                </TableBody>
                            </Table>
                        </div>
                    )}
                </CardContent>
            </Card>
        </div>
    );
}
