import { Head, router, useForm } from '@inertiajs/react';
import { Calendar, FilePlus2, LogOut } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { AttendanceCalendarGrid } from '@/components/attendance/attendance-calendar-grid';
import type { CalendarRecord } from '@/components/attendance/attendance-calendar-grid';
import { FormDialog } from '@/components/forms/form-dialog';
import { FormField } from '@/components/forms/form-field';
import { PageHeader } from '@/components/shared/page-header';
import { StatusBadge } from '@/components/shared/status-badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';

type ChildOpt = { id: number; student_number: string | null; full_name: string };

type Props = {
    children: ChildOpt[];
    selectedStudentId: number | null;
    month: string;
    records: CalendarRecord[];
    leftEarlyDates: string[];
    excuses: any[];
    earlyDepartures: any[];
    policy: { parent_excuse_allowed: boolean; parent_early_departure_allowed: boolean };
};

export default function GuardianAttendance({
    children,
    selectedStudentId,
    month,
    records,
    leftEarlyDates,
    excuses,
    earlyDepartures,
    policy,
}: Props) {
    const { t, locale } = useLocale();
    const isAr = locale === 'ar';

    useBreadcrumbs([{ title: t('attendance.guardian.title'), href: '/guardian/attendance' }]);

    const [viewMode, setViewMode] = useState<'calendar' | 'list'>('calendar');
    const [excuseOpen, setExcuseOpen] = useState(false);
    const [depOpen, setDepOpen] = useState(false);

    const excusableRecords = records.filter((r) => r.recorded_status === 'absent' || r.recorded_status === 'late');

    const excuseForm = useForm({
        attendance_record_id: String(excusableRecords[0]?.id ?? ''),
        reason: '',
    });

    const depForm = useForm({
        student_id: String(selectedStudentId ?? ''),
        request_date: new Date().toISOString().slice(0, 10),
        expected_exit_time: '12:00',
        reason: '',
    });

    const submitExcuse = (e: FormEvent) => {
        e.preventDefault();
        excuseForm.post('/guardian/attendance/excuses', {
            onSuccess: () => {
                excuseForm.reset('reason');
                setExcuseOpen(false);
            },
        });
    };

    const submitDep = (e: FormEvent) => {
        e.preventDefault();
        depForm.post('/guardian/attendance/early-departures', {
            onSuccess: () => {
                depForm.reset('reason');
                setDepOpen(false);
            },
        });
    };

    return (
        <>
            <Head title={t('attendance.guardian.title')} />
            <PageHeader
                title={t('attendance.guardian.title')}
                description={t('attendance.guardian.subtitle')}
                actions={
                    <div className="flex flex-wrap gap-2">
                        {policy.parent_excuse_allowed && excusableRecords.length > 0 && (
                            <Button size="sm" variant="outline" onClick={() => setExcuseOpen(true)}>
                                <FilePlus2 className="size-4" />
                                {t('attendance.submit_excuse')}
                            </Button>
                        )}
                        {policy.parent_early_departure_allowed && selectedStudentId && (
                            <Button size="sm" onClick={() => setDepOpen(true)}>
                                <LogOut className="size-4" />
                                {t('attendance.request_early_departure')}
                            </Button>
                        )}
                    </div>
                }
            />

            {/* Child + Month Selector */}
            <div className="mb-4 flex flex-wrap items-center justify-between gap-3">
                <div className="flex flex-wrap gap-2">
                    {children.map((ch) => (
                        <Button
                            key={ch.id}
                            size="sm"
                            variant={selectedStudentId === ch.id ? 'default' : 'outline'}
                            onClick={() => router.get('/guardian/attendance', { student_id: ch.id, month })}
                        >
                            {ch.full_name}
                        </Button>
                    ))}
                </div>
                <div className="flex items-center gap-2">
                    <Input
                        type="month"
                        value={month}
                        onChange={(e) => router.get('/guardian/attendance', { student_id: selectedStudentId, month: e.target.value })}
                        className="h-9 w-40"
                    />
                    <Button size="sm" variant="outline" onClick={() => setViewMode(viewMode === 'calendar' ? 'list' : 'calendar')}>
                        <Calendar className="size-4" />
                        {viewMode === 'calendar' ? (t('attendance.ui.list_view')) : t('attendance.ui.calendar_view')}
                    </Button>
                </div>
            </div>

            <div className="grid gap-6 lg:grid-cols-3">
                <Card className="lg:col-span-2">
                    <CardHeader>
                        <CardTitle>{t('attendance.ui.monthly_attendance')}</CardTitle>
                    </CardHeader>
                    <CardContent>
                        {viewMode === 'calendar' ? (
                            <AttendanceCalendarGrid month={month} records={records} leftEarlyDates={leftEarlyDates} />
                        ) : (
                            <div className="divide-y rounded-lg border">
                                {records.length === 0 ? (
                                    <p className="py-8 text-center text-sm text-muted-foreground">{t('attendance.ui.no_records_this_month')}</p>
                                ) : (
                                    records.map((r) => (
                                        <div key={r.id} className="flex items-center justify-between px-3 py-2.5 text-sm">
                                            <span className="font-mono text-xs">{r.session?.session_date?.slice(0, 10)}</span>
                                            <StatusBadge status={r.effective_status} />
                                        </div>
                                    ))
                                )}
                            </div>
                        )}
                    </CardContent>
                </Card>

                <div className="space-y-4">
                    <Card>
                        <CardHeader className="pb-2">
                            <CardTitle className="text-base">{t('attendance.ui.submitted_excuses')}</CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-2 text-xs">
                            {excuses.length === 0 ? (
                                <p className="text-muted-foreground">{t('attendance.ui.no_excuses_submitted')}</p>
                            ) : (
                                excuses.map((ex) => (
                                    <div key={ex.id} className="rounded-lg border p-2.5">
                                        <div className="flex items-center justify-between">
                                            <span className="font-mono">{ex.record?.session?.session_date?.slice(0, 10)}</span>
                                            <StatusBadge status={ex.status} />
                                        </div>
                                        <p className="mt-1 text-muted-foreground">{ex.reason}</p>
                                    </div>
                                ))
                            )}
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader className="pb-2">
                            <CardTitle className="text-base">{t('attendance.ui.early_departure_requests')}</CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-2 text-xs">
                            {earlyDepartures.length === 0 ? (
                                <p className="text-muted-foreground">{t('attendance.ui.no_requests')}</p>
                            ) : (
                                earlyDepartures.map((ed) => (
                                    <div key={ed.id} className="rounded-lg border p-2.5">
                                        <div className="flex items-center justify-between">
                                            <span className="font-mono">{ed.request_date?.slice(0, 10)} · {ed.expected_exit_time?.slice(0, 5)}</span>
                                            <StatusBadge status={ed.status} />
                                        </div>
                                        <p className="mt-1 text-muted-foreground">{ed.reason}</p>
                                    </div>
                                ))
                            )}
                        </CardContent>
                    </Card>
                </div>
            </div>

            <FormDialog
                open={excuseOpen}
                onOpenChange={setExcuseOpen}
                title={t('attendance.submit_excuse')}
                onSubmit={submitExcuse}
                processing={excuseForm.processing}
            >
                <FormField label={t('attendance.ui.absence_late_date')} required>
                    <select
                        className="h-9 w-full rounded-md border bg-background px-2.5 text-sm"
                        value={excuseForm.data.attendance_record_id}
                        onChange={(e) => excuseForm.setData('attendance_record_id', e.target.value)}
                    >
                        {excusableRecords.map((r) => (
                            <option key={r.id} value={r.id}>
                                {r.session?.session_date?.slice(0, 10)} — {t(`attendance.status.${r.recorded_status}` as 'attendance.status.absent')}
                            </option>
                        ))}
                    </select>
                </FormField>
                <FormField label={t('attendance.ui.reason')} error={excuseForm.errors.reason} required>
                    <Input value={excuseForm.data.reason} onChange={(e) => excuseForm.setData('reason', e.target.value)} required />
                </FormField>
            </FormDialog>

            <FormDialog
                open={depOpen}
                onOpenChange={setDepOpen}
                title={t('attendance.request_early_departure')}
                onSubmit={submitDep}
                processing={depForm.processing}
            >
                <div className="grid gap-3 sm:grid-cols-2">
                    <FormField label={t('attendance.ui.date')} required>
                        <Input type="date" value={depForm.data.request_date} onChange={(e) => depForm.setData('request_date', e.target.value)} required />
                    </FormField>
                    <FormField label={t('attendance.ui.expected_exit_time')} required>
                        <Input type="time" value={depForm.data.expected_exit_time} onChange={(e) => depForm.setData('expected_exit_time', e.target.value)} required />
                    </FormField>
                </div>
                <FormField label={t('attendance.ui.reason')} error={depForm.errors.reason} required>
                    <Input value={depForm.data.reason} onChange={(e) => depForm.setData('reason', e.target.value)} required />
                </FormField>
            </FormDialog>
        </>
    );
}
