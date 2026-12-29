import { Head, router, useForm } from '@inertiajs/react';
import { AlertTriangle, ArrowDownLeft, ArrowUpRight, DoorOpen, Loader2, ShieldAlert } from 'lucide-react';
import { PageHeader } from '@/components/shared/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';

type GateMovementRow = {
    id: number;
    direction: 'in' | 'out';
    occurred_at: string;
    source: 'device' | 'manual';
    reason: string | null;
    student?: {
        id: number;
        student_number: string | null;
        first_name_en: string | null;
        last_name_en: string | null;
        first_name_ar: string | null;
        last_name_ar: string | null;
    } | null;
    device?: { id: number; name: string; type: string } | null;
    recorder?: { id: number; name: string } | null;
};

type ExceptionStudent = {
    student_id: number;
    student_number: string;
    name_en: string;
    name_ar: string;
    first_in_at?: string;
    last_out_at?: string;
};

type Props = {
    movements: { data: GateMovementRow[]; total: number } | null;
    exceptions: {
        entered_no_lesson_attendance: ExceptionStudent[];
        entered_marked_absent: ExceptionStudent[];
        exited_without_early_departure: ExceptionStudent[];
    };
    devices: Array<{ id: number; name: string; type: string; is_active: boolean; last_seen_at: string | null }>;
    filters: { branch_id: number | null; date: string; direction: string };
    options: { branches: Array<{ id: number; name_en: string; name_ar: string }> };
    can: { record: boolean };
};

export default function GateMovementsPage({ movements, exceptions, devices, filters, options, can }: Props) {
    const { locale } = useLocale();
    const isAr = locale === 'ar';

    useBreadcrumbs([
        { title: isAr ? 'الحضور والغياب' : 'Attendance', href: '/attendance' },
        { title: isAr ? 'سجل بوابة المدرسة' : 'School Gate Movements', href: '/attendance/gate-movements' },
    ]);

    const manualForm = useForm({
        student_id: '',
        direction: 'in' as 'in' | 'out',
        reason: '',
    });

    const applyFilter = (patch: Record<string, string | number | null>) => {
        router.get('/attendance/gate-movements', { ...filters, ...patch }, { preserveState: true, preserveScroll: true });
    };

    const submitManual = (e: React.FormEvent) => {
        e.preventDefault();
        manualForm.post('/attendance/gate-movements', {
            preserveScroll: true,
            onSuccess: () => manualForm.reset('student_id', 'reason'),
        });
    };

    const rows = movements?.data ?? [];

    return (
        <div className="space-y-6">
            <Head title={isAr ? 'سجل بوابة المدرسة' : 'School Gate Movements'} />

            <PageHeader
                title={isAr ? 'سجل الدخول والخروج من البوابة' : 'School Gate Movement Log'}
                description={
                    isAr
                        ? 'نظام مستقل لتسجيل حركة دخول وخروج الطلاب عبر البوابة المدرسية وتقارير الاستثناءات اليومية.'
                        : 'Independent physical gate entry/exit log with registered devices, manual fallback, and daily exceptions.'
                }
            />

            {/* Filters */}
            <Card className="bg-white">
                <CardContent className="grid gap-3 pt-4 sm:grid-cols-4">
                    <div>
                        <Label className="text-xs">{isAr ? 'الفرع' : 'Branch'}</Label>
                        <select
                            className="mt-1 h-9 w-full rounded-md border bg-white px-2.5 text-sm"
                            value={filters.branch_id ?? ''}
                            onChange={(e) => applyFilter({ branch_id: e.target.value })}
                        >
                            {options.branches.map((b) => (
                                <option key={b.id} value={b.id}>
                                    {isAr ? b.name_ar : b.name_en}
                                </option>
                            ))}
                        </select>
                    </div>
                    <div>
                        <Label className="text-xs">{isAr ? 'التاريخ' : 'Date'}</Label>
                        <Input
                            type="date"
                            className="mt-1 h-9"
                            value={filters.date}
                            onChange={(e) => applyFilter({ date: e.target.value })}
                        />
                    </div>
                    <div>
                        <Label className="text-xs">{isAr ? 'الاتجاه' : 'Direction'}</Label>
                        <select
                            className="mt-1 h-9 w-full rounded-md border bg-white px-2.5 text-sm"
                            value={filters.direction}
                            onChange={(e) => applyFilter({ direction: e.target.value })}
                        >
                            <option value="all">{isAr ? 'الكل' : 'All'}</option>
                            <option value="in">{isAr ? 'دخول' : 'Entry (In)'}</option>
                            <option value="out">{isAr ? 'خروج' : 'Exit (Out)'}</option>
                        </select>
                    </div>
                    <div className="flex items-end">
                        <Badge variant="outline" className="h-9 px-3 text-xs">
                            {isAr ? `الأجهزة النشطة: ${devices.filter((d) => d.is_active).length}` : `Active Devices: ${devices.filter((d) => d.is_active).length}`}
                        </Badge>
                    </div>
                </CardContent>
            </Card>

            {/* Daily Exceptions Summary */}
            <div className="grid gap-4 md:grid-cols-3" data-test="gate-exceptions-summary">
                <Card className="border-amber-200 bg-amber-50/40">
                    <CardHeader className="pb-2">
                        <CardTitle className="flex items-center gap-2 text-sm text-amber-900">
                            <AlertTriangle className="h-4 w-4" />
                            {isAr ? 'دخل البوابة بلا حضور حصص' : 'Entered Gate — No Lesson Attendance'}
                            <Badge variant="secondary" className="ms-auto">
                                {exceptions.entered_no_lesson_attendance.length}
                            </Badge>
                        </CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-1 text-xs">
                        {exceptions.entered_no_lesson_attendance.length === 0 ? (
                            <p className="text-muted-foreground">{isAr ? 'لا توجد حالات.' : 'None detected.'}</p>
                        ) : (
                            exceptions.entered_no_lesson_attendance.slice(0, 8).map((s) => (
                                <div key={s.student_id} className="flex justify-between">
                                    <span>{isAr ? s.name_ar : s.name_en}</span>
                                    <span className="font-mono text-muted-foreground">{s.student_number}</span>
                                </div>
                            ))
                        )}
                    </CardContent>
                </Card>

                <Card className="border-rose-200 bg-rose-50/40">
                    <CardHeader className="pb-2">
                        <CardTitle className="flex items-center gap-2 text-sm text-rose-900">
                            <ShieldAlert className="h-4 w-4" />
                            {isAr ? 'دخل البوابة وسُجل غائباً في الحصة' : 'Entered Gate — Marked Absent in Lesson'}
                            <Badge variant="destructive" className="ms-auto">
                                {exceptions.entered_marked_absent.length}
                            </Badge>
                        </CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-1 text-xs">
                        {exceptions.entered_marked_absent.length === 0 ? (
                            <p className="text-muted-foreground">{isAr ? 'لا توجد حالات.' : 'None detected.'}</p>
                        ) : (
                            exceptions.entered_marked_absent.slice(0, 8).map((s) => (
                                <div key={s.student_id} className="flex justify-between">
                                    <span>{isAr ? s.name_ar : s.name_en}</span>
                                    <span className="font-mono text-muted-foreground">{s.student_number}</span>
                                </div>
                            ))
                        )}
                    </CardContent>
                </Card>

                <Card className="border-orange-200 bg-orange-50/40">
                    <CardHeader className="pb-2">
                        <CardTitle className="flex items-center gap-2 text-sm text-orange-900">
                            <DoorOpen className="h-4 w-4" />
                            {isAr ? 'خرج مبكراً دون استئذان معتمد' : 'Exited Without Approved Early Departure'}
                            <Badge variant="outline" className="ms-auto">
                                {exceptions.exited_without_early_departure.length}
                            </Badge>
                        </CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-1 text-xs">
                        {exceptions.exited_without_early_departure.length === 0 ? (
                            <p className="text-muted-foreground">{isAr ? 'لا توجد حالات.' : 'None detected.'}</p>
                        ) : (
                            exceptions.exited_without_early_departure.slice(0, 8).map((s) => (
                                <div key={s.student_id} className="flex justify-between">
                                    <span>{isAr ? s.name_ar : s.name_en}</span>
                                    <span className="font-mono text-muted-foreground">{s.student_number}</span>
                                </div>
                            ))
                        )}
                    </CardContent>
                </Card>
            </div>

            {/* Manual Fallback Form (GA-3) */}
            {can.record && (
                <Card className="bg-white">
                    <CardHeader className="pb-2">
                        <CardTitle className="text-base">
                            {isAr ? 'تسجيل حركة بوابة يدوياً (مع سبب إلزامي)' : 'Manual Gate Movement Fallback (Reason Required)'}
                        </CardTitle>
                    </CardHeader>
                    <CardContent>
                        <form onSubmit={submitManual} className="grid gap-3 sm:grid-cols-4">
                            <div>
                                <Label className="text-xs">{isAr ? 'معرّف الطالب (ID)' : 'Student ID'}</Label>
                                <Input
                                    type="number"
                                    required
                                    value={manualForm.data.student_id}
                                    onChange={(e) => manualForm.setData('student_id', e.target.value)}
                                />
                            </div>
                            <div>
                                <Label className="text-xs">{isAr ? 'الاتجاه' : 'Direction'}</Label>
                                <select
                                    className="mt-1 h-9 w-full rounded-md border bg-white px-2.5 text-sm"
                                    value={manualForm.data.direction}
                                    onChange={(e) => manualForm.setData('direction', e.target.value as 'in' | 'out')}
                                >
                                    <option value="in">{isAr ? 'دخول' : 'In'}</option>
                                    <option value="out">{isAr ? 'خروج' : 'Out'}</option>
                                </select>
                            </div>
                            <div>
                                <Label className="text-xs">{isAr ? 'السبب' : 'Reason'}</Label>
                                <Input
                                    required
                                    minLength={3}
                                    value={manualForm.data.reason}
                                    onChange={(e) => manualForm.setData('reason', e.target.value)}
                                    placeholder={isAr ? 'مثال: نسيان البطاقة' : 'e.g., Forgot RFID card'}
                                />
                            </div>
                            <div className="flex items-end">
                                <Button type="submit" disabled={manualForm.processing} className="w-full">
                                    {manualForm.processing && <Loader2 className="me-1.5 h-4 w-4 animate-spin" />}
                                    {isAr ? 'تسجيل الحركة' : 'Record Movement'}
                                </Button>
                            </div>
                        </form>
                    </CardContent>
                </Card>
            )}

            {/* Daily Movements Table */}
            <Card className="bg-white">
                <CardHeader className="pb-2">
                    <CardTitle className="text-base">
                        {isAr ? 'سجل الحركات اليومي' : 'Daily Gate Movements'} ({movements?.total ?? 0})
                    </CardTitle>
                </CardHeader>
                <CardContent className="p-0">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>{isAr ? 'الطالب' : 'Student'}</TableHead>
                                <TableHead>{isAr ? 'الاتجاه' : 'Direction'}</TableHead>
                                <TableHead>{isAr ? 'الوقت' : 'Occurred At'}</TableHead>
                                <TableHead>{isAr ? 'المصدر / الجهاز' : 'Source / Device'}</TableHead>
                                <TableHead>{isAr ? 'ملاحظة / سبب' : 'Reason'}</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {rows.length === 0 ? (
                                <TableRow>
                                    <TableCell colSpan={5} className="py-8 text-center text-sm text-muted-foreground">
                                        {isAr ? 'لا توجد حركات مسجلة في هذا اليوم.' : 'No gate movements recorded for this date.'}
                                    </TableCell>
                                </TableRow>
                            ) : (
                                rows.map((row) => (
                                    <TableRow key={row.id}>
                                        <TableCell className="font-medium">
                                            {row.student
                                                ? isAr
                                                    ? `${row.student.first_name_ar ?? ''} ${row.student.last_name_ar ?? ''}`.trim()
                                                    : `${row.student.first_name_en ?? ''} ${row.student.last_name_en ?? ''}`.trim()
                                                : '—'}
                                        </TableCell>
                                        <TableCell>
                                            <Badge variant={row.direction === 'in' ? 'default' : 'secondary'} className="gap-1">
                                                {row.direction === 'in' ? (
                                                    <ArrowDownLeft className="h-3 w-3" />
                                                ) : (
                                                    <ArrowUpRight className="h-3 w-3" />
                                                )}
                                                {row.direction === 'in' ? (isAr ? 'دخول' : 'In') : isAr ? 'خروج' : 'Out'}
                                            </Badge>
                                        </TableCell>
                                        <TableCell className="font-mono text-xs" dir="ltr">
                                            {row.occurred_at}
                                        </TableCell>
                                        <TableCell className="text-xs">
                                            {row.source === 'device'
                                                ? row.device?.name ?? 'Device'
                                                : `${isAr ? 'يدوي' : 'Manual'} (${row.recorder?.name ?? 'Staff'})`}
                                        </TableCell>
                                        <TableCell className="text-xs text-muted-foreground">{row.reason ?? '—'}</TableCell>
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
