import { Building2, Calendar, CheckCircle2, Info, MapPin, QrCode, ShieldCheck } from 'lucide-react';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent } from '@/components/ui/card';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { useInitials } from '@/hooks/use-initials';
import { useLocale } from '@/lib/i18n';

export type ExamCardAllocation = {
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

export type ExamCardPeriod = {
    id: number;
    name_en: string;
    name_ar: string;
    start_date: string;
    end_date: string;
    status: string;
};

type Props = {
    studentName: string;
    studentNumber: string | null;
    photoUrl?: string | null;
    gradeLabel?: string;
    classLabel?: string;
    yearLabel?: string;
    examPeriod: ExamCardPeriod | null;
    allocations: ExamCardAllocation[];
    instructions?: string[];
};

export function StudentExamIdCard({
    studentName,
    studentNumber,
    photoUrl,
    gradeLabel,
    classLabel,
    yearLabel,
    examPeriod,
    allocations,
    instructions = [],
}: Props) {
    const { locale, formatDateTime } = useLocale();
    const isAr = locale === 'ar';
    const getInitials = useInitials();

    const primarySeat = allocations.find((a) => a.seat_number)?.seat_number ?? '—';
    const primaryRoom = allocations[0]
        ? isAr
            ? allocations[0].room_name_ar || allocations[0].room_name_en
            : allocations[0].room_name_en
        : null;
    const primaryCommittee = allocations[0]
        ? isAr
            ? allocations[0].committee_name_ar || allocations[0].committee_name_en
            : allocations[0].committee_name_en
        : null;

    const verificationCode = `EXM-${(studentNumber || 'STU').replace(/[^A-Z0-9]/gi, '')}-${examPeriod?.id ?? '01'}`;

    return (
        <Card
            className="overflow-hidden border-2 border-primary/25 bg-white shadow-sm print:border print:shadow-none"
            data-test="prominent-exam-id-card"
        >
            {/* Card Header Banner */}
            <div className="flex flex-wrap items-center justify-between gap-2 bg-gradient-to-r from-primary to-primary/85 px-6 py-4 text-primary-foreground">
                <div className="space-y-0.5">
                    <p className="text-xs font-medium uppercase tracking-wider opacity-90">
                        {isAr ? 'بطاقة دخول الامتحان الرسمية' : 'Official Examination Entry Card'}
                    </p>
                    <h2 className="text-lg font-bold">
                        {examPeriod
                            ? isAr
                                ? examPeriod.name_ar || examPeriod.name_en
                                : examPeriod.name_en
                            : isAr
                              ? 'فترة الامتحانات'
                              : 'Examination Period'}
                    </h2>
                </div>
                <Badge className="gap-1.5 border-white/30 bg-white/15 text-white hover:bg-white/15">
                    <ShieldCheck className="h-3.5 w-3.5" />
                    <span className="font-mono text-xs" dir="ltr">
                        {verificationCode}
                    </span>
                </Badge>
            </div>

            <CardContent className="space-y-6 p-6">
                {/* Identity Row: Large Avatar + Details + Seat/QR */}
                <div className="flex flex-col gap-6 md:flex-row md:items-center md:justify-between">
                    <div className="flex flex-col gap-4 sm:flex-row sm:items-center">
                        <Avatar className="h-24 w-24 shrink-0 rounded-2xl border-4 border-primary/15 shadow-sm">
                            {photoUrl ? <AvatarImage src={photoUrl} alt={studentName} className="object-cover" /> : null}
                            <AvatarFallback className="rounded-2xl bg-primary/10 text-2xl font-bold text-primary">
                                {getInitials(studentName)}
                            </AvatarFallback>
                        </Avatar>

                        <div className="space-y-2">
                            <div>
                                <h3 className="text-2xl font-bold tracking-tight text-foreground">{studentName}</h3>
                                {studentNumber && (
                                    <p className="font-mono text-sm text-muted-foreground" dir="ltr">
                                        {isAr ? 'رقم الطالب:' : 'Student ID:'} {studentNumber}
                                    </p>
                                )}
                            </div>

                            <div className="flex flex-wrap items-center gap-2 text-xs">
                                {gradeLabel && <Badge variant="secondary">{gradeLabel}</Badge>}
                                {classLabel && <Badge variant="outline">{classLabel}</Badge>}
                                {yearLabel && (
                                    <Badge variant="outline" className="gap-1">
                                        <Calendar className="h-3 w-3" />
                                        {yearLabel}
                                    </Badge>
                                )}
                            </div>

                            {(primaryCommittee || primaryRoom) && (
                                <div className="flex flex-wrap items-center gap-3 text-xs text-muted-foreground">
                                    {primaryCommittee && (
                                        <span className="inline-flex items-center gap-1">
                                            <Building2 className="h-3.5 w-3.5" />
                                            {primaryCommittee}
                                        </span>
                                    )}
                                    {primaryRoom && (
                                        <span className="inline-flex items-center gap-1">
                                            <MapPin className="h-3.5 w-3.5" />
                                            {primaryRoom}
                                        </span>
                                    )}
                                </div>
                            )}
                        </div>
                    </div>

                    {/* Prominent Seat Number + Verification Block */}
                    <div className="flex items-center gap-4 self-start rounded-xl border border-primary/20 bg-primary/5 p-4 md:self-center">
                        <div className="text-center">
                            <p className="text-[11px] font-semibold uppercase tracking-wider text-muted-foreground">
                                {isAr ? 'رقم الجلوس' : 'Seat Number'}
                            </p>
                            <p className="mt-1 font-mono text-3xl font-extrabold text-primary" dir="ltr">
                                {primarySeat}
                            </p>
                        </div>
                        <div className="h-12 w-px bg-primary/20" />
                        <div className="flex flex-col items-center gap-1 text-center">
                            <div className="flex h-12 w-12 items-center justify-center rounded-lg border bg-white text-foreground">
                                <QrCode className="h-8 w-8" />
                            </div>
                            <span className="inline-flex items-center gap-1 text-[10px] font-medium text-emerald-700">
                                <CheckCircle2 className="h-3 w-3" />
                                {isAr ? 'معتمد' : 'Verified'}
                            </span>
                        </div>
                    </div>
                </div>

                {/* Seating & Committee Allocation Table */}
                {allocations.length > 0 && (
                    <div className="overflow-x-auto rounded-lg border">
                        <Table>
                            <TableHeader>
                                <TableRow className="bg-muted/40">
                                    <TableHead>{isAr ? 'المادة' : 'Subject'}</TableHead>
                                    <TableHead>{isAr ? 'الموعد' : 'Date & Time'}</TableHead>
                                    <TableHead>{isAr ? 'اللجنة' : 'Committee'}</TableHead>
                                    <TableHead>{isAr ? 'القاعة' : 'Room'}</TableHead>
                                    <TableHead className="text-end">{isAr ? 'رقم الجلوس' : 'Seat'}</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {allocations.map((a) => (
                                    <TableRow key={a.id}>
                                        <TableCell className="font-medium">
                                            {isAr ? a.subject_name_ar || a.subject_name_en : a.subject_name_en}
                                        </TableCell>
                                        <TableCell className="text-xs" dir="ltr">
                                            {a.window_start_at ? formatDateTime(a.window_start_at) : '—'}
                                        </TableCell>
                                        <TableCell className="text-sm">
                                            {isAr ? a.committee_name_ar || a.committee_name_en : a.committee_name_en}
                                        </TableCell>
                                        <TableCell className="text-sm">
                                            {isAr ? a.room_name_ar || a.room_name_en : a.room_name_en}
                                        </TableCell>
                                        <TableCell className="text-end font-mono font-semibold" dir="ltr">
                                            {a.seat_number || '—'}
                                        </TableCell>
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                    </div>
                )}

                {/* Exam Instructions */}
                {instructions.length > 0 && (
                    <div className="rounded-lg border border-border/70 bg-muted/30 p-4">
                        <p className="mb-2 inline-flex items-center gap-1.5 text-xs font-semibold text-foreground">
                            <Info className="h-3.5 w-3.5 text-primary" />
                            {isAr ? 'تعليمات دخول اللجنة' : 'Examination Hall Instructions'}
                        </p>
                        <ul className="list-disc space-y-1 ps-5 text-xs text-muted-foreground">
                            {instructions.map((line, i) => (
                                <li key={i}>{line}</li>
                            ))}
                        </ul>
                    </div>
                )}
            </CardContent>
        </Card>
    );
}
