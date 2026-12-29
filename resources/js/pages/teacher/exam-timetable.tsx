import { Head } from '@inertiajs/react';
import { CalendarDays, Clock, MapPin, ShieldCheck } from 'lucide-react';
import { ExamCountdownBanner, type ExamTimetableItem } from '@/components/examinations/exam-countdown-banner';
import { PageHeader } from '@/components/shared/page-header';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';

type InvigilationAssignmentItem = {
    id: number;
    exam_id: number | null;
    exam_title: string;
    subject_name_en: string;
    subject_name_ar: string;
    grade_name_en: string;
    grade_name_ar: string;
    committee_en: string | null;
    committee_ar: string | null;
    room_label: string | null;
    window_start_at: string | null;
    window_end_at: string | null;
    role: string;
};

type Props = {
    entries: ExamTimetableItem[];
    invigilation_assignments?: InvigilationAssignmentItem[];
    serverTime: string;
};

export default function TeacherExamTimetablePage({
    entries,
    invigilation_assignments = [],
    serverTime,
}: Props) {
    const { locale } = useLocale();
    const isAr = locale === 'ar';

    useBreadcrumbs([
        { title: isAr ? 'بوابة المعلم' : 'Teacher Portal', href: '/teacher' },
        { title: isAr ? 'جدول الامتحانات' : 'Exam Timetable', href: '/teacher/exam-timetable' },
    ]);

    return (
        <div className="space-y-6">
            <Head title={isAr ? 'جدول امتحانات موادي' : 'My Subject Exam Timetable'} />

            <PageHeader
                title={isAr ? 'جدول امتحانات موادي' : 'My Subject Exam Timetable'}
                description={
                    isAr
                        ? 'يعرض فقط مواعيد الامتحانات الخاصة بالمواد والصفوف المسندة إليك في العام الدراسي الحالي.'
                        : 'Shows only published exam slots for your assigned subjects and grade levels in the current academic year.'
                }
            />

            <ExamCountdownBanner entries={entries} serverTime={serverTime} showGrade />

            {/* Mobile Card View */}
            <div className="space-y-3 md:hidden">
                {entries.length === 0 ? (
                    <Card className="bg-white">
                        <CardContent className="py-10 text-center text-sm text-muted-foreground">
                            {isAr ? 'لا توجد امتحانات مجدولة لموادك حالياً.' : 'No exams scheduled for your assigned subjects yet.'}
                        </CardContent>
                    </Card>
                ) : (
                    entries.map((row) => (
                        <Card key={row.id} className="bg-white">
                            <CardContent className="space-y-1.5 pt-4">
                                <div className="flex items-center justify-between gap-2">
                                    <span className="font-semibold">{isAr ? row.subject_name_ar : row.subject_name_en}</span>
                                    <Badge variant="outline">{isAr ? row.grade_name_ar : row.grade_name_en}</Badge>
                                </div>
                                <div className="flex flex-wrap items-center gap-3 text-xs text-muted-foreground">
                                    <span dir="ltr">{row.exam_date}</span>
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
                        {isAr ? 'مواعيد امتحانات موادي' : 'Assigned Subject Exam Slots'}
                    </CardTitle>
                </CardHeader>
                <CardContent className="p-0">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>{isAr ? 'الصف الدراسي' : 'Grade'}</TableHead>
                                <TableHead>{isAr ? 'المادة' : 'Subject'}</TableHead>
                                <TableHead>{isAr ? 'التاريخ' : 'Date'}</TableHead>
                                <TableHead>{isAr ? 'الوقت' : 'Time'}</TableHead>
                                <TableHead>{isAr ? 'القاعة / اللجنة' : 'Room / Committee'}</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {entries.length === 0 ? (
                                <TableRow>
                                    <TableCell colSpan={5} className="py-10 text-center text-sm text-muted-foreground">
                                        {isAr ? 'لا توجد امتحانات مجدولة لموادك حالياً.' : 'No exams scheduled for your assigned subjects yet.'}
                                    </TableCell>
                                </TableRow>
                            ) : (
                                entries.map((row) => (
                                    <TableRow key={row.id}>
                                        <TableCell><Badge variant="outline">{isAr ? row.grade_name_ar : row.grade_name_en}</Badge></TableCell>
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

            {/* Separate Invigilation Assignments Section (X-6) */}
            <Card className="bg-white" data-test="teacher-invigilation-assignments">
                <CardHeader className="pb-3">
                    <CardTitle className="flex items-center gap-2 text-base">
                        <ShieldCheck className="h-4 w-4 text-primary" />
                        {isAr ? 'مهام المراقبة واللجان الامتحانية' : 'Invigilation Assignments'}
                    </CardTitle>
                </CardHeader>
                <CardContent className="p-0">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>{isAr ? 'الامتحان' : 'Exam'}</TableHead>
                                <TableHead>{isAr ? 'المادة / الصف' : 'Subject / Grade'}</TableHead>
                                <TableHead>{isAr ? 'اللجنة / القاعة' : 'Committee / Room'}</TableHead>
                                <TableHead>{isAr ? 'الدور' : 'Role'}</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {invigilation_assignments.length === 0 ? (
                                <TableRow>
                                    <TableCell colSpan={4} className="py-8 text-center text-sm text-muted-foreground">
                                        {isAr ? 'لا توجد مهام مراقبة مسندة إليك حالياً.' : 'No invigilation assignments assigned to you yet.'}
                                    </TableCell>
                                </TableRow>
                            ) : (
                                invigilation_assignments.map((inv) => (
                                    <TableRow key={inv.id}>
                                        <TableCell className="font-medium">{inv.exam_title || '—'}</TableCell>
                                        <TableCell className="text-xs">
                                            {isAr ? inv.subject_name_ar : inv.subject_name_en} ·{' '}
                                            {isAr ? inv.grade_name_ar : inv.grade_name_en}
                                        </TableCell>
                                        <TableCell className="text-xs text-muted-foreground">
                                            {[isAr ? inv.committee_ar : inv.committee_en, inv.room_label]
                                                .filter(Boolean)
                                                .join(' · ') || '—'}
                                        </TableCell>
                                        <TableCell>
                                            <Badge variant="secondary" className="capitalize">
                                                {inv.role}
                                            </Badge>
                                        </TableCell>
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
