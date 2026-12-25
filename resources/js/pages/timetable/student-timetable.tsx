import { Head } from '@inertiajs/react';
import { Printer } from 'lucide-react';
import { PageHeader } from '@/components/shared/page-header';
import { ScheduleRenderer } from '@/components/timetable/schedule-renderer';
import type { ScheduleProjection } from '@/components/timetable/schedule-renderer';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';

type Props = {
    student: { id: number; student_number: string | null; name_en: string; name_ar: string } | null;
    placement: {
        branch_en: string;
        branch_ar: string;
        year_en: string;
        year_ar: string;
        grade_en: string;
        grade_ar: string;
        class_en: string;
        class_ar: string;
        section: string;
        classroom_name: string;
    } | null;
    version: { id: number; name_en: string; name_ar: string; version_number: number } | null;
    schedule: ScheduleProjection | null;
    todayDayOfWeek: number;
};

export default function StudentTimetable({ student, placement, version, schedule, todayDayOfWeek }: Props) {
    const { t, locale } = useLocale();
    const isAr = locale === 'ar';

    useBreadcrumbs([{ title: t('navigation.student_timetable'), href: '/timetable/student' }]);

    return (
        <>
            <Head title={t('navigation.student_timetable')} />
            <PageHeader
                title={t('navigation.student_timetable')}
                description={
                    student
                        ? `${isAr ? student.name_ar : student.name_en}${student.student_number ? ` · ${student.student_number}` : ''}`
                        : isAr
                          ? 'الجدول الدراسي الأسبوعي المنشور للفصل'
                          : 'Your published weekly class timetable'
                }
                actions={
                    schedule ? (
                        <Button variant="outline" className="no-print" onClick={() => window.print()}>
                            <Printer className="size-4" />
                            {t('tt.views.print')}
                        </Button>
                    ) : undefined
                }
            />

            {placement && (
                <div className="mb-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    <Card>
                        <CardContent className="pt-4">
                            <div className="text-xs text-muted-foreground">{isAr ? 'الصف الدراسي' : 'Grade'}</div>
                            <div className="mt-1 text-lg font-bold">{isAr ? placement.grade_ar : placement.grade_en}</div>
                        </CardContent>
                    </Card>
                    <Card>
                        <CardContent className="pt-4">
                            <div className="text-xs text-muted-foreground">{isAr ? 'الفصل' : 'Class'}</div>
                            <div className="mt-1 text-lg font-bold">{isAr ? placement.class_ar : placement.class_en}</div>
                        </CardContent>
                    </Card>
                    <Card>
                        <CardContent className="pt-4">
                            <div className="text-xs text-muted-foreground">{isAr ? 'القاعة الأساسية' : 'Primary Room'}</div>
                            <div className="mt-1 text-lg font-bold">{placement.classroom_name || '—'}</div>
                        </CardContent>
                    </Card>
                    <Card>
                        <CardContent className="pt-4">
                            <div className="text-xs text-muted-foreground">{isAr ? 'العام الدراسي' : 'Academic Year'}</div>
                            <div className="mt-1 text-lg font-bold">{isAr ? placement.year_ar : placement.year_en}</div>
                        </CardContent>
                    </Card>
                </div>
            )}

            {!version || !schedule ? (
                <Card>
                    <CardContent className="py-10 text-center text-sm text-muted-foreground">
                        {isAr
                            ? 'لم يتم نشر الجدول الدراسي لفصلك بعد. سيظهر الجدول فور اكتماله ونشره من إدارة المدرسة.'
                            : 'Your class timetable has not been published yet. It will appear here once completed and published by school administration.'}
                    </CardContent>
                </Card>
            ) : (
                <ScheduleRenderer schedule={schedule} perspective="student" todayDayOfWeek={todayDayOfWeek} />
            )}
        </>
    );
}
