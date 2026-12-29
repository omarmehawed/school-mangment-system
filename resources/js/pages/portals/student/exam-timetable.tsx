import { Head, Link } from '@inertiajs/react';
import { Building2, CalendarDays, Clock, IdCard, Printer, QrCode } from 'lucide-react';
import { useState } from 'react';
import { ExamCountdownBanner, type ExamTimetableItem } from '@/components/examinations/exam-countdown-banner';
import { PageHeader } from '@/components/shared/page-header';
import { UserAvatar } from '@/components/shared/user-avatar';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Dialog, DialogContent, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';

type ExamCardInfo = {
    student_name_en: string;
    student_name_ar: string;
    student_number: string | null;
    avatar_url: string | null;
    academic_year_en?: string;
    academic_year_ar?: string;
    grade_en: string;
    grade_ar: string;
    seat_announced?: boolean;
    seat_number: string | null;
    committee_en: string | null;
    committee_ar: string | null;
    building: string | null;
    floor: string | null;
    room_number: string | null;
    verification_code: string;
    full_card_url: string;
};

type Props = {
    entries: ExamTimetableItem[];
    serverTime: string;
    examCard?: ExamCardInfo;
};

export default function StudentExamTimetablePage({ entries, serverTime, examCard }: Props) {
    const { locale } = useLocale();
    const isAr = locale === 'ar';
    const [selectedExam, setSelectedExam] = useState<ExamTimetableItem | null>(null);

    useBreadcrumbs([
        { title: isAr ? 'بوابة الطالب' : 'Student Portal', href: '/portal/student' },
        { title: isAr ? 'جدول الامتحانات' : 'Exam Timetable', href: '/portal/student/exam-timetable' },
    ]);

    const roomSummary = examCard
        ? [examCard.building, examCard.floor, examCard.room_number].filter(Boolean).join(' · ')
        : '';

    return (
        <div className="space-y-6">
            <Head title={isAr ? 'جدول الامتحانات' : 'Exam Timetable'} />

            <PageHeader
                title={isAr ? 'جدول الامتحانات' : 'My Exam Timetable'}
                description={
                    isAr
                        ? 'مواعيد الامتحانات المعلنة لصفك الدراسي مع عدّاد تنازلي مباشر وكارت الامتحان الرسمي.'
                        : 'Published examination schedule for your current grade with live countdown and your official Exam Card.'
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
                            <CardContent className="space-y-2.5 pt-4">
                                <div className="flex items-center justify-between">
                                    <span className="font-semibold">{isAr ? row.subject_name_ar : row.subject_name_en}</span>
                                    <span className="text-xs font-medium text-muted-foreground" dir="ltr">{row.exam_date}</span>
                                </div>
                                <div className="flex items-center justify-between gap-2 text-xs text-muted-foreground">
                                    <span className="inline-flex items-center gap-1" dir="ltr">
                                        <Clock className="h-3.5 w-3.5" />
                                        {row.start_time} – {row.end_time}
                                    </span>
                                    <Button size="sm" variant="outline" onClick={() => setSelectedExam(row)}>
                                        <IdCard className="me-1.5 h-3.5 w-3.5 text-primary" />
                                        {isAr ? 'فتح كارت الامتحان' : 'Open Exam Card'}
                                    </Button>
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
                                <TableHead className="text-end">{isAr ? 'كارت الامتحان' : 'Exam Card'}</TableHead>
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
                                        <TableCell className="text-end">
                                            <Button size="sm" variant="outline" onClick={() => setSelectedExam(row)}>
                                                <IdCard className="me-1.5 h-3.5 w-3.5 text-primary" />
                                                {isAr ? 'فتح كارت الامتحان' : 'Open Exam Card'}
                                            </Button>
                                        </TableCell>
                                    </TableRow>
                                ))
                            )}
                        </TableBody>
                    </Table>
                </CardContent>
            </Card>

            {/* Student Exam Card Modal */}
            <Dialog open={selectedExam !== null} onOpenChange={(open) => !open && setSelectedExam(null)}>
                <DialogContent className="max-h-[90dvh] max-w-lg overflow-y-auto">
                    <DialogHeader>
                        <DialogTitle className="flex items-center gap-2">
                            <IdCard className="h-5 w-5 text-primary" />
                            {isAr ? 'كارت دخول الامتحان الرسمي' : 'Official Student Exam Card'}
                        </DialogTitle>
                    </DialogHeader>
                    {selectedExam && examCard && (
                        <div className="space-y-4">
                            <div className="flex items-center gap-4 rounded-xl border bg-slate-50 p-4">
                                <UserAvatar
                                    src={examCard.avatar_url}
                                    name={isAr ? examCard.student_name_ar : examCard.student_name_en}
                                    size="xl"
                                    shape="square"
                                    eager
                                />
                                <div className="space-y-1">
                                    <h3 className="text-base font-bold">
                                        {isAr ? examCard.student_name_ar : examCard.student_name_en}
                                    </h3>
                                    <p className="text-xs text-muted-foreground">
                                        {isAr ? examCard.grade_ar : examCard.grade_en}
                                        {examCard.academic_year_en
                                            ? ` · ${isAr ? examCard.academic_year_ar || examCard.academic_year_en : examCard.academic_year_en}`
                                            : ''}
                                        {examCard.student_number ? ` · ${examCard.student_number}` : ''}
                                    </p>
                                    {examCard.seat_number ? (
                                        <Badge className="font-mono text-xs" dir="ltr">
                                            {isAr ? 'رقم الجلوس:' : 'Seat #:'} {examCard.seat_number}
                                        </Badge>
                                    ) : (
                                        <Badge variant="outline" className="border-amber-300 bg-amber-50 text-xs text-amber-800">
                                            {isAr ? 'لم يتم إعلان رقم الجلوس بعد' : 'Seat number not yet announced'}
                                        </Badge>
                                    )}
                                </div>
                            </div>

                            <div className="grid grid-cols-1 gap-3 rounded-xl border p-4 text-xs sm:grid-cols-2">
                                <div>
                                    <p className="text-muted-foreground">{isAr ? 'المادة' : 'Subject'}</p>
                                    <p className="mt-0.5 text-sm font-semibold">
                                        {isAr ? selectedExam.subject_name_ar : selectedExam.subject_name_en}
                                    </p>
                                </div>
                                <div>
                                    <p className="text-muted-foreground">{isAr ? 'التاريخ والوقت' : 'Date & Time'}</p>
                                    <p className="mt-0.5 text-sm font-semibold" dir="ltr">
                                        {selectedExam.exam_date} · {selectedExam.start_time}–{selectedExam.end_time}
                                    </p>
                                </div>
                                <div>
                                    <p className="text-muted-foreground">{isAr ? 'اللجنة' : 'Committee'}</p>
                                    <p className="mt-0.5 font-semibold">
                                        {(isAr ? examCard.committee_ar : examCard.committee_en) ||
                                            selectedExam.room_or_committee ||
                                            (isAr ? 'يُحدد لاحقاً' : 'TBA')}
                                    </p>
                                </div>
                                <div>
                                    <p className="flex items-center gap-1 text-muted-foreground">
                                        <Building2 className="h-3.5 w-3.5" />
                                        {isAr ? 'المبنى / الدور / القاعة' : 'Building / Floor / Room'}
                                    </p>
                                    <p className="mt-0.5 font-semibold">
                                        {roomSummary || selectedExam.room_or_committee || '—'}
                                    </p>
                                </div>
                            </div>

                            <div className="flex items-center justify-between rounded-lg border bg-slate-50 px-3 py-2 text-xs">
                                <span className="flex items-center gap-1.5 font-mono text-muted-foreground">
                                    <QrCode className="h-4 w-4 text-primary" />
                                    {examCard.verification_code}
                                </span>
                                <Button asChild size="sm">
                                    <Link href={examCard.full_card_url}>
                                        <Printer className="me-1.5 h-3.5 w-3.5" />
                                        {isAr ? 'عرض / طباعة الكارت الكامل' : 'Full Printable Card'}
                                    </Link>
                                </Button>
                            </div>
                        </div>
                    )}
                </DialogContent>
            </Dialog>
        </div>
    );
}
