import { Head, router, useForm } from '@inertiajs/react';
import { CalendarDays, CheckCircle2, Clock, FilePlus2, UserX } from 'lucide-react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import { FormDialog } from '@/components/forms/form-dialog';
import InputError from '@/components/input-error';
import { PageHeader } from '@/components/shared/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';
import { ChildSwitcherBar } from './components/child-switcher-bar';
import type { AttendanceSummary, ParentPortalBaseProps } from './types';
import { formatDateTime, formatShortDate, pickLocale, withChildQuery } from './types';

type CalendarDay = {
    date: string;
    status: string | null;
    record_id: number | null;
    remarks: string | null;
};

type DailyRecord = {
    id: number;
    date: string;
    status: string;
    remarks: string | null;
};

type SubjectBreakdown = {
    subject_id: number;
    subject_name_en: string;
    subject_name_ar: string;
    present: number;
    absent: number;
    late: number;
    total: number;
    rate: number;
};

type PeriodRecord = {
    id: number;
    date: string;
    subject_id: number | null;
    subject_name_en: string;
    subject_name_ar: string;
    status: string;
    remarks: string | null;
};

type AttendanceExcuseItem = {
    id: number;
    attendance_record_id: number;
    session_date: string;
    reason: string;
    status: string;
    review_note: string | null;
    created_at: string | null;
};

type Props = ParentPortalBaseProps & {
    month: string;
    summary: AttendanceSummary;
    calendar_days: CalendarDay[];
    daily_records: DailyRecord[];
    subject_breakdown: SubjectBreakdown[];
    period_records: PeriodRecord[];
    excuses: AttendanceExcuseItem[];
};

export default function ParentAttendancePage({
    children,
    selectedChild,
    selected_child_id,
    month,
    summary,
    calendar_days,
    daily_records,
    subject_breakdown,
    period_records,
    excuses,
}: Props) {
    const { t, locale } = useLocale();
    const isAr = locale === 'ar';
    const [activeTab, setActiveTab] = useState<'daily' | 'subjects' | 'periods' | 'excuses'>('daily');
    const [excuseDialogOpen, setExcuseDialogOpen] = useState(false);

    const absenceRecords = daily_records.filter((r) => r.status === 'absent' || r.status === 'late');

    const excuseForm = useForm({
        type: 'excuse',
        student_id: selected_child_id ? String(selected_child_id) : '',
        attendance_record_id: absenceRecords[0] ? String(absenceRecords[0].id) : '',
        reason: '',
    });

    useBreadcrumbs([
        { title: t('portal.parent.title'), href: withChildQuery('/portal/parent', selected_child_id) },
        {
            title: t('portal.parent.attendance_title'),
            href: withChildQuery('/portal/parent/attendance', selected_child_id),
        },
    ]);

    const handleMonthChange = (nextMonth: string) => {
        if (!nextMonth) return;
        const query: Record<string, string | number> = { month: nextMonth };
        if (selected_child_id) {
            query.child_id = selected_child_id;
        }
        router.get('/portal/parent/attendance', query, { preserveState: true, preserveScroll: true });
    };

    const handleExcuseSubmit = (e: FormEvent) => {
        e.preventDefault();
        excuseForm.post('/portal/parent/requests', {
            preserveScroll: true,
            onSuccess: () => {
                excuseForm.reset('reason');
                setExcuseDialogOpen(false);
            },
        });
    };

    const statusLabel = (status: string | null): string => {
        switch (status) {
            case 'present':
                return t('portal.parent.status_present');
            case 'absent':
                return t('portal.parent.status_absent');
            case 'late':
                return t('portal.parent.status_late');
            case 'excused':
                return t('portal.parent.status_excused');
            case 'left_early':
                return t('portal.parent.status_left_early');
            default:
                return t('portal.parent.status_no_school');
        }
    };

    const calendarCellClass = (status: string | null): string => {
        switch (status) {
            case 'present':
                return 'border-emerald-200 bg-emerald-50 text-emerald-800';
            case 'absent':
                return 'border-rose-200 bg-rose-50 text-rose-800';
            case 'late':
                return 'border-amber-200 bg-amber-50 text-amber-800';
            case 'excused':
                return 'border-sky-200 bg-sky-50 text-sky-800';
            case 'left_early':
                return 'border-orange-200 bg-orange-50 text-orange-800';
            default:
                return 'border-border bg-muted/30 text-muted-foreground';
        }
    };

    const excuseStatusVariant = (status: string): 'default' | 'destructive' | 'secondary' => {
        if (status === 'approved') return 'default';
        if (status === 'rejected') return 'destructive';
        return 'secondary';
    };

    return (
        <div className="space-y-6">
            <Head title={t('portal.parent.attendance_title')} />

            <PageHeader
                title={t('portal.parent.attendance_title')}
                description={t('portal.parent.attendance_subtitle')}
                actions={
                    <div className="flex flex-wrap items-center gap-2">
                        <label htmlFor="parent-attendance-month" className="text-xs font-medium text-muted-foreground">
                            {t('portal.parent.select_month')}
                        </label>
                        <Input
                            id="parent-attendance-month"
                            type="month"
                            value={month}
                            onChange={(e) => handleMonthChange(e.target.value)}
                            className="w-40"
                        />
                        {selected_child_id && absenceRecords.length > 0 && (
                            <Button
                                type="button"
                                onClick={() => {
                                    excuseForm.setData({
                                        type: 'excuse',
                                        student_id: String(selected_child_id),
                                        attendance_record_id: String(absenceRecords[0].id),
                                        reason: '',
                                    });
                                    setExcuseDialogOpen(true);
                                }}
                            >
                                <FilePlus2 className="me-1.5 size-4" />
                                {t('portal.parent.submit_excuse')}
                            </Button>
                        )}
                    </div>
                }
            />

            <ChildSwitcherBar
                childrenList={children}
                selectedChild={selectedChild}
                extraParams={{ month }}
            />

            {/* Summary KPIs */}
            <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <Card>
                    <CardContent className="flex items-center justify-between p-4">
                        <div>
                            <p className="text-xs text-muted-foreground">{t('portal.parent.kpi_attendance_rate')}</p>
                            <p className="mt-1 text-2xl font-bold text-primary">{summary.rate}%</p>
                        </div>
                        <CalendarDays className="size-5 text-primary" />
                    </CardContent>
                </Card>
                <Card>
                    <CardContent className="flex items-center justify-between p-4">
                        <div>
                            <p className="text-xs text-muted-foreground">{t('portal.parent.status_present')}</p>
                            <p className="mt-1 text-2xl font-bold text-emerald-700">{summary.present}</p>
                        </div>
                        <CheckCircle2 className="size-5 text-emerald-600" />
                    </CardContent>
                </Card>
                <Card>
                    <CardContent className="flex items-center justify-between p-4">
                        <div>
                            <p className="text-xs text-muted-foreground">{t('portal.parent.status_absent')}</p>
                            <p className="mt-1 text-2xl font-bold text-rose-700">{summary.absent}</p>
                        </div>
                        <UserX className="size-5 text-rose-600" />
                    </CardContent>
                </Card>
                <Card>
                    <CardContent className="flex items-center justify-between p-4">
                        <div>
                            <p className="text-xs text-muted-foreground">{t('portal.parent.status_late')}</p>
                            <p className="mt-1 text-2xl font-bold text-amber-700">{summary.late}</p>
                        </div>
                        <Clock className="size-5 text-amber-600" />
                    </CardContent>
                </Card>
            </div>

            {/* Color-coded Monthly Calendar Grid */}
            <Card>
                <CardHeader className="pb-3">
                    <div className="flex flex-wrap items-center justify-between gap-2">
                        <CardTitle className="text-base">{t('portal.parent.monthly_calendar')}</CardTitle>
                        <div className="flex flex-wrap items-center gap-2 text-[11px]">
                            <span className="inline-flex items-center gap-1">
                                <span className="size-2.5 rounded-full bg-emerald-500" />
                                {t('portal.parent.status_present')}
                            </span>
                            <span className="inline-flex items-center gap-1">
                                <span className="size-2.5 rounded-full bg-rose-500" />
                                {t('portal.parent.status_absent')}
                            </span>
                            <span className="inline-flex items-center gap-1">
                                <span className="size-2.5 rounded-full bg-amber-500" />
                                {t('portal.parent.status_late')}
                            </span>
                            <span className="inline-flex items-center gap-1">
                                <span className="size-2.5 rounded-full bg-sky-500" />
                                {t('portal.parent.status_excused')}
                            </span>
                        </div>
                    </div>
                </CardHeader>
                <CardContent>
                    {calendar_days.length === 0 ? (
                        <p className="py-8 text-center text-sm text-muted-foreground">
                            {t('portal.parent.no_attendance_records')}
                        </p>
                    ) : (
                        <div className="grid grid-cols-4 gap-2 sm:grid-cols-7">
                            {calendar_days.map((day) => {
                                const dayNumber = day.date.slice(8, 10);
                                return (
                                    <div
                                        key={day.date}
                                        className={`rounded-lg border p-2 text-center ${calendarCellClass(day.status)}`}
                                    >
                                        <p className="font-mono text-xs font-semibold">{dayNumber}</p>
                                        <p className="mt-0.5 truncate text-[10px]">{statusLabel(day.status)}</p>
                                    </div>
                                );
                            })}
                        </div>
                    )}
                </CardContent>
            </Card>

            {/* Detail Tabs */}
            <div className="flex flex-wrap gap-2">
                {(
                    [
                        { key: 'daily', label: t('portal.parent.tab_daily_records'), count: daily_records.length },
                        {
                            key: 'subjects',
                            label: t('portal.parent.tab_subject_breakdown'),
                            count: subject_breakdown.length,
                        },
                        { key: 'periods', label: t('portal.parent.tab_period_records'), count: period_records.length },
                        { key: 'excuses', label: t('portal.parent.tab_excuses'), count: excuses.length },
                    ] as const
                ).map((tab) => (
                    <Button
                        key={tab.key}
                        type="button"
                        variant={activeTab === tab.key ? 'default' : 'outline'}
                        size="sm"
                        onClick={() => setActiveTab(tab.key)}
                    >
                        {tab.label}
                        <Badge variant="secondary" className="ms-1.5 px-1.5 text-[11px]">
                            {tab.count}
                        </Badge>
                    </Button>
                ))}
            </div>

            {activeTab === 'daily' && (
                <Card>
                    <CardContent className="p-4">
                        {daily_records.length === 0 ? (
                            <p className="py-8 text-center text-sm text-muted-foreground">
                                {t('portal.parent.no_attendance_records')}
                            </p>
                        ) : (
                            <div className="space-y-2">
                                {daily_records.map((rec) => (
                                    <div
                                        key={rec.id}
                                        className="flex flex-wrap items-center justify-between gap-2 rounded-lg border p-3"
                                    >
                                        <div className="space-y-0.5">
                                            <p className="font-medium">{formatShortDate(rec.date, locale)}</p>
                                            {rec.remarks && (
                                                <p className="text-xs text-muted-foreground">{rec.remarks}</p>
                                            )}
                                        </div>
                                        <Badge variant="outline" className={calendarCellClass(rec.status)}>
                                            {statusLabel(rec.status)}
                                        </Badge>
                                    </div>
                                ))}
                            </div>
                        )}
                    </CardContent>
                </Card>
            )}

            {activeTab === 'subjects' && (
                <Card>
                    <CardContent className="p-4">
                        {subject_breakdown.length === 0 ? (
                            <p className="py-8 text-center text-sm text-muted-foreground">
                                {t('portal.parent.no_attendance_records')}
                            </p>
                        ) : (
                            <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                                {subject_breakdown.map((subj) => (
                                    <div key={subj.subject_id} className="rounded-lg border p-3.5">
                                        <div className="flex items-center justify-between gap-2">
                                            <p className="truncate font-semibold">
                                                {pickLocale(isAr, subj.subject_name_en, subj.subject_name_ar)}
                                            </p>
                                            <Badge variant="secondary">{subj.rate}%</Badge>
                                        </div>
                                        <div className="mt-2 flex flex-wrap gap-3 text-xs text-muted-foreground">
                                            <span>
                                                {t('portal.parent.status_present')}: {subj.present}
                                            </span>
                                            <span>
                                                {t('portal.parent.status_absent')}: {subj.absent}
                                            </span>
                                            <span>
                                                {t('portal.parent.status_late')}: {subj.late}
                                            </span>
                                        </div>
                                    </div>
                                ))}
                            </div>
                        )}
                    </CardContent>
                </Card>
            )}

            {activeTab === 'periods' && (
                <Card>
                    <CardContent className="p-4">
                        {period_records.length === 0 ? (
                            <p className="py-8 text-center text-sm text-muted-foreground">
                                {t('portal.parent.no_attendance_records')}
                            </p>
                        ) : (
                            <div className="space-y-2">
                                {period_records.map((rec) => (
                                    <div
                                        key={rec.id}
                                        className="flex flex-wrap items-center justify-between gap-2 rounded-lg border p-3"
                                    >
                                        <div className="space-y-0.5">
                                            <p className="font-medium">
                                                {pickLocale(isAr, rec.subject_name_en, rec.subject_name_ar)}
                                            </p>
                                            <p className="text-xs text-muted-foreground">
                                                {formatShortDate(rec.date, locale)}
                                                {rec.remarks ? ` • ${rec.remarks}` : ''}
                                            </p>
                                        </div>
                                        <Badge variant="outline" className={calendarCellClass(rec.status)}>
                                            {statusLabel(rec.status)}
                                        </Badge>
                                    </div>
                                ))}
                            </div>
                        )}
                    </CardContent>
                </Card>
            )}

            {activeTab === 'excuses' && (
                <Card>
                    <CardContent className="p-4">
                        {excuses.length === 0 ? (
                            <p className="py-8 text-center text-sm text-muted-foreground">
                                {t('portal.parent.no_excuses')}
                            </p>
                        ) : (
                            <div className="space-y-2.5">
                                {excuses.map((exc) => (
                                    <div key={exc.id} className="space-y-1.5 rounded-lg border p-3.5">
                                        <div className="flex flex-wrap items-center justify-between gap-2">
                                            <p className="font-medium">{formatShortDate(exc.session_date, locale)}</p>
                                            <Badge variant={excuseStatusVariant(exc.status)}>{exc.status}</Badge>
                                        </div>
                                        <p className="text-sm text-muted-foreground">{exc.reason}</p>
                                        {exc.review_note && (
                                            <p className="rounded bg-muted/40 px-2.5 py-1.5 text-xs text-muted-foreground">
                                                {t('portal.parent.review_note')}: {exc.review_note}
                                            </p>
                                        )}
                                        {exc.created_at && (
                                            <p className="text-[11px] text-muted-foreground">
                                                {formatDateTime(exc.created_at, locale)}
                                            </p>
                                        )}
                                    </div>
                                ))}
                            </div>
                        )}
                    </CardContent>
                </Card>
            )}

            {/* Submit Excuse FormDialog */}
            <FormDialog
                open={excuseDialogOpen}
                onOpenChange={setExcuseDialogOpen}
                title={t('portal.parent.submit_excuse')}
                description={t('portal.parent.submit_excuse_desc')}
                processing={excuseForm.processing}
                isDirty={excuseForm.isDirty}
                onSubmit={handleExcuseSubmit}
                onReset={() => excuseForm.reset()}
            >
                <div className="space-y-2">
                    <Label htmlFor="excuse-record">{t('portal.parent.absence_date')}</Label>
                    <Select
                        value={excuseForm.data.attendance_record_id}
                        onValueChange={(val) => excuseForm.setData('attendance_record_id', val)}
                    >
                        <SelectTrigger id="excuse-record">
                            <SelectValue placeholder={t('portal.parent.select_absence_record')} />
                        </SelectTrigger>
                        <SelectContent>
                            {absenceRecords.map((rec) => (
                                <SelectItem key={rec.id} value={String(rec.id)}>
                                    {formatShortDate(rec.date, locale)} — {statusLabel(rec.status)}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                    <InputError message={excuseForm.errors.attendance_record_id} />
                </div>

                <div className="space-y-2">
                    <Label htmlFor="excuse-reason">{t('portal.parent.reason_label')}</Label>
                    <Textarea
                        id="excuse-reason"
                        rows={4}
                        value={excuseForm.data.reason}
                        onChange={(e) => excuseForm.setData('reason', e.target.value)}
                        placeholder={t('portal.parent.excuse_reason_placeholder')}
                    />
                    <InputError message={excuseForm.errors.reason} />
                </div>
            </FormDialog>
        </div>
    );
}
