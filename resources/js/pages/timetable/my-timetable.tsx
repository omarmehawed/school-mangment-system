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
    teacher: {
        id: number;
        name_en: string;
        name_ar: string;
        department_en: string;
        department_ar: string;
        teacher_code: string | null;
    } | null;
    version: {
        id: number;
        name_en: string;
        name_ar: string;
        version_number: number;
        branch?: { name_en: string; name_ar: string };
        academic_year?: { name_en: string; name_ar: string };
    } | null;
    schedule: ScheduleProjection | null;
    todayDayOfWeek: number;
};

export default function MyTimetable({ teacher, version, schedule, todayDayOfWeek }: Props) {
    const { t, locale } = useLocale();
    const isAr = locale === 'ar';

    useBreadcrumbs([{ title: t('navigation.my_timetable'), href: '/timetable/my' }]);

    return (
        <>
            <Head title={t('navigation.my_timetable')} />
            <PageHeader
                title={t('navigation.my_timetable')}
                description={
                    teacher
                        ? `${isAr ? teacher.name_ar : teacher.name_en} · ${isAr ? teacher.department_ar : teacher.department_en}`
                        : isAr
                          ? 'جدولك التدريسي الشخصي عبر الفصول'
                          : 'Your personal teaching schedule across assigned classes'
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

            {!teacher ? (
                <Card>
                    <CardContent className="py-10 text-center text-sm text-muted-foreground">
                        {isAr ? 'حسابك غير مرتبط بملف معلم نشط حالياً.' : 'Your account is not linked to an active teacher profile.'}
                    </CardContent>
                </Card>
            ) : !version || !schedule ? (
                <Card>
                    <CardContent className="py-10 text-center text-sm text-muted-foreground">
                        {isAr ? 'لا يوجد جدول دراسي منشور حالياً.' : 'No published timetable is available yet.'}
                    </CardContent>
                </Card>
            ) : (
                <ScheduleRenderer schedule={schedule} perspective="teacher" todayDayOfWeek={todayDayOfWeek} />
            )}
        </>
    );
}
