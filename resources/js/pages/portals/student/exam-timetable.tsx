import { Head } from '@inertiajs/react';
import { CalendarDays, Clock, MapPin } from 'lucide-react';
import { ExamCountdownBanner, type ExamTimetableItem } from '@/components/examinations/exam-countdown-banner';
import { PageHeader } from '@/components/shared/page-header';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';

type Props = {
    entries: ExamTimetableItem[];
    serverTime: string;
};

export default function StudentExamTimetablePage({ entries, serverTime }: Props) {
    const { locale } = useLocale();
    const isAr = locale === 'ar';

    useBreadcrumbs([
        { title: isAr ? 'بوابة الطالب' : 'Student Portal', href: '/portal/student' },
        { title: isAr ? 'جدول الامتحانات' : 'Exam Timetable', href: '/portal/student/exam-timetable' },
    ]);

    return (
        <div className="space-y-6">
            <Head title={isAr ? 'جدول الامتحانات' : 'Exam Timetable'} />

            <PageHeader
                title={isAr ? 'جدول الامتحانات' : 'My Exam Timetable'}
                description={
                    isAr
                        ? 'مواعيد الامتحانات المعلنة لصفك الدراسي مع عدّاد تنازلي مباشر للامتحان القادم.'
                        : 'Published examination schedule for your current grade with a live countdown to your next exam.'
                }
            />

            <ExamCountdownBanner entries={entries} serverTime={serverTime} />

            {/* Mobile Card View */}
            <div className="space-y-3 md:hidden">
                {entries.length === 0 ? (
                    <Card className="bg-white">
                        <CardContent className="py-10 text-center text-sm text-muted-foreground">
                            {isAr ? 'لم يتم نشر جدول امتحانات بعد.' : 'No exam timetable has been published yet.'}
                        </CardContent>
                    </Card>
                ) : (
                    entries.map((row) => (
                        <Card key={row.id} className="bg-white">
                            <CardContent className="space-y-1.5 pt-4">
                                <div className="flex items-center justify-between">
                                    <span className="font-semibold">{isAr ? row.subject_name_ar : row.subject_name_en}</span>
                                    <span className="text-xs font-medium text-muted-foreground" dir="ltr">{row.exam_date}</span>
                                </div>
                                <div className="flex flex-wrap items-center gap-3 text-xs text-muted-foreground">
                                    <span className="inline-flex items-center gap-1" dir="ltr">
                                        <Clock className="h-3.5 w-3.5" />
                                        {row.start_time} – {row.end_time}
                                    </span>
                                    {row.room_or_committee && (
                                        <span className="inline-flex items-center gap-1">
                                            <MapPin className="h-3.5 w-3.5" />
                                            {row.room_or_committee}
                                        </span>
                                    )}
                                </div>
                            </CardContent>
                        </Card>
                    ))
                )}
            </div>

            {/* Desktop Table */}
            <Card className="hidden bg-white md:block">
                <CardHeader className="pb-3">
                    <CardTitle className="flex items-center gap-2 text-base">
                        <CalendarDays className="h-4 w-4 text-primary" />
                        {isAr ? 'الجدول الكامل' : 'Full Exam Schedule'}
                    </CardTitle>
                </CardHeader>
                <CardContent className="p-0">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>{isAr ? 'المادة' : 'Subject'}</TableHead>
                                <TableHead>{isAr ? 'التاريخ' : 'Date'}</TableHead>
                                <TableHead>{isAr ? 'الوقت' : 'Time'}</TableHead>
                                <TableHead>{isAr ? 'القاعة / اللجنة' : 'Room / Committee'}</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {entries.length === 0 ? (
                                <TableRow>
                                    <TableCell colSpan={4} className="py-10 text-center text-sm text-muted-foreground">
                                        {isAr ? 'لم يتم نشر جدول امتحانات بعد.' : 'No exam timetable has been published yet.'}
                                    </TableCell>
                                </TableRow>
                            ) : (
                                entries.map((row) => (
                                    <TableRow key={row.id}>
                                        <TableCell className="font-medium">{isAr ? row.subject_name_ar : row.subject_name_en}</TableCell>
                                        <TableCell dir="ltr">{row.exam_date}</TableCell>
                                        <TableCell dir="ltr">{row.start_time} – {row.end_time}</TableCell>
                                        <TableCell className="text-muted-foreground">{row.room_or_committee || '—'}</TableCell>
                                    </TableRow>
                                ))
                            )}
                        </TableBody>
                    </Table>
                </CardContent>
            </Card>
        </div>
    );
}
