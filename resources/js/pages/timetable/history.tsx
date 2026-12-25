import { Head, router, useForm } from '@inertiajs/react';
import { Check, History, Plus, Repeat, Sliders, X } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { FormDialog } from '@/components/forms/form-dialog';
import { FormField } from '@/components/forms/form-field';
import { PageHeader } from '@/components/shared/page-header';
import { StatusBadge } from '@/components/shared/status-badge';
import { TimetableWorkspaceNav } from '@/components/timetable/timetable-workspace-nav';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';
import { exceptionTypeLabel } from '@/lib/timetable-labels';

type VersionOption = { id: number; name_en: string; name_ar: string; version_number: number; status: string };
type ChangeLogRow = {
    id: number;
    action: string;
    reason: string | null;
    created_at: string;
    actor?: { id: number; name: string } | null;
    version?: { id: number; version_number: number; name_en: string; name_ar: string } | null;
};
type ChangeRequestRow = {
    id: number;
    target_department_id: number | null;
    reason: string;
    status: string;
    resolution_note: string | null;
    created_at: string;
    requester?: { id: number; name: string } | null;
    requesting_department?: { id: number; name_en: string; name_ar: string } | null;
    target_department?: { id: number; name_en: string; name_ar: string } | null;
    entry?: {
        id: number;
        day_of_week: number;
        school_class?: { name_en: string; name_ar: string };
        subject?: { name_en: string; name_ar: string };
        period?: { period_name_en: string; period_name_ar: string; start_time: string; end_time: string };
    } | null;
};
type ExceptionRow = {
    id: number;
    exception_date: string;
    exception_type: string;
    reason: string;
    status: string;
    entry?: {
        school_class?: { name_en: string; name_ar: string };
        subject?: { name_en: string; name_ar: string };
        period?: { period_name_en: string; period_name_ar: string };
    } | null;
    replacement_classroom?: { name: string } | null;
};
type EntryOption = {
    id: number;
    day_of_week: number;
    school_class?: { name_en: string; name_ar: string };
    subject?: { name_en: string; name_ar: string };
    period?: { period_name_en: string; period_name_ar: string; start_time: string };
};

type Props = {
    versions: VersionOption[];
    selectedVersionId: number | null;
    changeLogs: ChangeLogRow[];
    changeRequests: ChangeRequestRow[];
    exceptions: ExceptionRow[];
    entries: EntryOption[];
    classrooms: { id: number; name: string; code: string }[];
    periods: { id: number; period_name_en: string; period_name_ar: string; start_time: string }[];
    exceptionTypes: string[];
    ownership: { is_supervisory: boolean; managed_department_ids: number[] };
};

export default function TimetableHistory({
    versions,
    selectedVersionId,
    changeLogs,
    changeRequests,
    exceptions,
    entries,
    classrooms,
    periods,
    exceptionTypes,
    ownership,
}: Props) {
    const { t, locale } = useLocale();
    const isAr = locale === 'ar';

    useBreadcrumbs([
        { title: t('tt.workspace.title'), href: '/timetable' },
        { title: t('tt.nav.history'), href: '/timetable/history' },
    ]);

    const [activeTab, setActiveTab] = useState<'requests' | 'exceptions' | 'logs'>('requests');
    const [excDialogOpen, setExcDialogOpen] = useState(false);

    const excForm = useForm({
        timetable_version_id: String(selectedVersionId ?? versions[0]?.id ?? ''),
        timetable_entry_id: String(entries[0]?.id ?? ''),
        exception_date: new Date().toISOString().slice(0, 10),
        exception_type: 'room_changed',
        replacement_classroom_id: '',
        replacement_period_id: '',
        reason: '',
    });

    const canResolve = (targetDeptId: number | null) =>
        ownership.is_supervisory || (targetDeptId !== null && ownership.managed_department_ids.includes(targetDeptId));

    const resolveRequest = (reqId: number, status: 'approved' | 'rejected', releaseEntry = false) => {
        router.patch(`/timetable/change-requests/${reqId}`, { status, release_entry: releaseEntry });
    };

    const submitException = (e: FormEvent) => {
        e.preventDefault();
        excForm.post('/timetable/exceptions', {
            onSuccess: () => {
                excForm.reset('reason');
                setExcDialogOpen(false);
            },
        });
    };

    return (
        <>
            <Head title={t('tt.nav.history')} />
            <PageHeader
                title={t('tt.nav.history')}
                description={
                    isAr
                        ? 'طلبات تعديل الحصص بين الأقسام، الاستثناءات المؤقتة، وسجل التدقيق الكامل'
                        : 'Inter-department schedule change requests, temporary date exceptions, and append-only audit trail'
                }
                actions={
                    <Button onClick={() => setExcDialogOpen(true)}>
                        <Plus className="size-4" />
                        {isAr ? 'تسجيل استثناء مؤقت' : 'Record Temporary Exception'}
                    </Button>
                }
            />

            <TimetableWorkspaceNav active="history" />

            <div className="mb-4 flex flex-wrap items-center justify-between gap-3">
                <div className="inline-flex rounded-xl border bg-muted/40 p-1">
                    <button
                        type="button"
                        onClick={() => setActiveTab('requests')}
                        className={`inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-sm font-medium ${
                            activeTab === 'requests' ? 'bg-background shadow-xs' : 'text-muted-foreground'
                        }`}
                    >
                        <Repeat className="size-4" />
                        {isAr ? 'طلبات الأقسام' : 'Department Requests'}
                        <Badge variant="secondary">{changeRequests.length}</Badge>
                    </button>
                    <button
                        type="button"
                        onClick={() => setActiveTab('exceptions')}
                        className={`inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-sm font-medium ${
                            activeTab === 'exceptions' ? 'bg-background shadow-xs' : 'text-muted-foreground'
                        }`}
                    >
                        <Sliders className="size-4" />
                        {isAr ? 'الاستثناءات المؤقتة' : 'Exceptions'}
                        <Badge variant="secondary">{exceptions.length}</Badge>
                    </button>
                    <button
                        type="button"
                        onClick={() => setActiveTab('logs')}
                        className={`inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-sm font-medium ${
                            activeTab === 'logs' ? 'bg-background shadow-xs' : 'text-muted-foreground'
                        }`}
                    >
                        <History className="size-4" />
                        {isAr ? 'سجل التعديلات' : 'Audit Trail'}
                    </button>
                </div>

                <select
                    className="h-9 rounded-md border bg-background px-3 text-sm"
                    value={selectedVersionId ?? ''}
                    onChange={(e) => router.get('/timetable/history', { version_id: e.target.value || undefined })}
                >
                    {versions.map((v) => (
                        <option key={v.id} value={v.id}>
                            v{v.version_number} — {isAr ? v.name_ar : v.name_en}
                        </option>
                    ))}
                </select>
            </div>

            {activeTab === 'requests' && (
                <Card>
                    <CardHeader>
                        <CardTitle>{isAr ? 'طلبات تعديل الحصص بين الأقسام الأكاديمية' : 'Inter-Department Schedule Change Requests'}</CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-3">
                        {changeRequests.length === 0 ? (
                            <p className="text-sm text-muted-foreground">{isAr ? 'لا توجد طلبات تعديل بين الأقسام.' : 'No inter-department change requests.'}</p>
                        ) : (
                            changeRequests.map((req) => (
                                <div key={req.id} className="flex flex-wrap items-center justify-between gap-3 rounded-xl border p-3.5 text-sm">
                                    <div>
                                        <div className="flex items-center gap-2">
                                            <StatusBadge status={req.status} />
                                            <span className="font-semibold">
                                                {req.entry?.school_class ? (isAr ? req.entry.school_class.name_ar : req.entry.school_class.name_en) : ''} ·{' '}
                                                {req.entry?.subject ? (isAr ? req.entry.subject.name_ar : req.entry.subject.name_en) : ''}
                                            </span>
                                            {req.entry?.period && (
                                                <Badge variant="outline">
                                                    {t(`tt.days.${req.entry.day_of_week}` as 'tt.days.0')} ·{' '}
                                                    {isAr ? req.entry.period.period_name_ar : req.entry.period.period_name_en}
                                                </Badge>
                                            )}
                                        </div>
                                        <p className="mt-1 text-xs text-muted-foreground">{req.reason}</p>
                                        <div className="mt-1 text-xs text-muted-foreground">
                                            {req.requester?.name}
                                            {req.requesting_department ? ` (${isAr ? req.requesting_department.name_ar : req.requesting_department.name_en})` : ''}
                                            {' → '}
                                            {req.target_department ? (isAr ? req.target_department.name_ar : req.target_department.name_en) : '—'}
                                        </div>
                                    </div>
                                    {req.status === 'pending' && canResolve(req.target_department_id) && (
                                        <div className="flex gap-2">
                                            <Button size="sm" onClick={() => resolveRequest(req.id, 'approved', true)}>
                                                <Check className="size-3.5" />
                                                {isAr ? 'موافقة وإتاحة الحصة' : 'Approve & Release Slot'}
                                            </Button>
                                            <Button size="sm" variant="outline" onClick={() => resolveRequest(req.id, 'rejected', false)}>
                                                <X className="size-3.5" />
                                                {isAr ? 'رفض' : 'Reject'}
                                            </Button>
                                        </div>
                                    )}
                                </div>
                            ))
                        )}
                    </CardContent>
                </Card>
            )}

            {activeTab === 'exceptions' && (
                <Card>
                    <CardHeader>
                        <CardTitle>{isAr ? 'الاستثناءات المؤقتة للجدول' : 'Temporary Schedule Exceptions'}</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div className="overflow-x-auto rounded-lg border">
                            <table className="w-full text-sm">
                                <thead className="bg-muted/50 text-xs text-muted-foreground">
                                    <tr>
                                        <th className="px-3 py-2 text-start">{isAr ? 'التاريخ' : 'Date'}</th>
                                        <th className="px-3 py-2 text-start">{isAr ? 'الحصة' : 'Session'}</th>
                                        <th className="px-3 py-2 text-start">{isAr ? 'النوع' : 'Type'}</th>
                                        <th className="px-3 py-2 text-start">{isAr ? 'السبب' : 'Reason'}</th>
                                        <th className="px-3 py-2 text-start">{isAr ? 'الحالة' : 'Status'}</th>
                                        <th className="px-3 py-2 text-end">{isAr ? 'إجراء' : 'Action'}</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y">
                                    {exceptions.length === 0 ? (
                                        <tr>
                                            <td colSpan={6} className="px-3 py-6 text-center text-muted-foreground">
                                                {isAr ? 'لا توجد استثناءات مسجلة.' : 'No temporary exceptions recorded.'}
                                            </td>
                                        </tr>
                                    ) : (
                                        exceptions.map((ex) => (
                                            <tr key={ex.id}>
                                                <td className="px-3 py-2 font-mono text-xs">{ex.exception_date.slice(0, 10)}</td>
                                                <td className="px-3 py-2">
                                                    {ex.entry?.school_class ? (isAr ? ex.entry.school_class.name_ar : ex.entry.school_class.name_en) : ''} —{' '}
                                                    {ex.entry?.subject ? (isAr ? ex.entry.subject.name_ar : ex.entry.subject.name_en) : ''}
                                                </td>
                                                <td className="px-3 py-2">
                                                    <Badge variant="outline">{exceptionTypeLabel(ex.exception_type, isAr)}</Badge>
                                                </td>
                                                <td className="px-3 py-2 text-xs">{ex.reason}</td>
                                                <td className="px-3 py-2">
                                                    <StatusBadge status={ex.status} />
                                                </td>
                                                <td className="px-3 py-2 text-end">
                                                    {ex.status === 'pending' && (
                                                        <div className="inline-flex gap-1">
                                                            <Button size="sm" variant="outline" onClick={() => router.patch(`/timetable/exceptions/${ex.id}/status`, { status: 'approved' })}>
                                                                <Check className="size-3.5" />
                                                            </Button>
                                                            <Button size="sm" variant="ghost" onClick={() => router.patch(`/timetable/exceptions/${ex.id}/status`, { status: 'rejected' })}>
                                                                <X className="size-3.5 text-destructive" />
                                                            </Button>
                                                        </div>
                                                    )}
                                                </td>
                                            </tr>
                                        ))
                                    )}
                                </tbody>
                            </table>
                        </div>
                    </CardContent>
                </Card>
            )}

            {activeTab === 'logs' && (
                <Card>
                    <CardHeader>
                        <CardTitle>{isAr ? 'سجل التدقيق الكامل' : 'Append-Only Audit Trail'}</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div className="overflow-x-auto rounded-lg border">
                            <table className="w-full text-sm">
                                <thead className="bg-muted/50 text-xs text-muted-foreground">
                                    <tr>
                                        <th className="px-3 py-2 text-start">{isAr ? 'التوقيت' : 'Timestamp'}</th>
                                        <th className="px-3 py-2 text-start">{isAr ? 'الإجراء' : 'Action'}</th>
                                        <th className="px-3 py-2 text-start">{isAr ? 'المستخدم' : 'Actor'}</th>
                                        <th className="px-3 py-2 text-start">{isAr ? 'السبب / الملاحظة' : 'Reason'}</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y">
                                    {changeLogs.map((l) => (
                                        <tr key={l.id}>
                                            <td className="px-3 py-2 font-mono text-xs">{new Date(l.created_at).toLocaleString()}</td>
                                            <td className="px-3 py-2 font-medium">{l.action}</td>
                                            <td className="px-3 py-2 text-xs">{l.actor?.name ?? 'System'}</td>
                                            <td className="px-3 py-2 text-xs text-muted-foreground">{l.reason ?? '—'}</td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    </CardContent>
                </Card>
            )}

            <FormDialog
                open={excDialogOpen}
                onOpenChange={setExcDialogOpen}
                title={isAr ? 'تسجيل استثناء مؤقت للجدول' : 'Record Temporary Schedule Exception'}
                onSubmit={submitException}
                processing={excForm.processing}
            >
                <FormField label={isAr ? 'الحصة المجدولة' : 'Scheduled Session'} required>
                    <select
                        className="h-9 w-full rounded-md border bg-background px-2.5 text-sm"
                        value={excForm.data.timetable_entry_id}
                        onChange={(e) => excForm.setData('timetable_entry_id', e.target.value)}
                    >
                        {entries.map((e) => (
                            <option key={e.id} value={e.id}>
                                {t(`tt.days.${e.day_of_week}` as 'tt.days.0')} · {e.school_class ? (isAr ? e.school_class.name_ar : e.school_class.name_en) : ''} ·{' '}
                                {e.subject ? (isAr ? e.subject.name_ar : e.subject.name_en) : ''}
                            </option>
                        ))}
                    </select>
                </FormField>
                <div className="grid gap-3 sm:grid-cols-2">
                    <FormField label={isAr ? 'التاريخ' : 'Exception Date'} required>
                        <Input type="date" value={excForm.data.exception_date} onChange={(e) => excForm.setData('exception_date', e.target.value)} />
                    </FormField>
                    <FormField label={isAr ? 'نوع الاستثناء' : 'Exception Type'} required>
                        <select
                            className="h-9 w-full rounded-md border bg-background px-2.5 text-sm"
                            value={excForm.data.exception_type}
                            onChange={(e) => excForm.setData('exception_type', e.target.value)}
                        >
                            {exceptionTypes.map((et) => (
                                <option key={et} value={et}>
                                    {exceptionTypeLabel(et, isAr)}
                                </option>
                            ))}
                        </select>
                    </FormField>
                </div>
                <div className="grid gap-3 sm:grid-cols-2">
                    <FormField label={isAr ? 'القاعة البديلة (اختياري)' : 'Replacement Classroom'}>
                        <select
                            className="h-9 w-full rounded-md border bg-background px-2.5 text-sm"
                            value={excForm.data.replacement_classroom_id}
                            onChange={(e) => excForm.setData('replacement_classroom_id', e.target.value)}
                        >
                            <option value="">—</option>
                            {classrooms.map((c) => (
                                <option key={c.id} value={c.id}>
                                    {c.name} ({c.code})
                                </option>
                            ))}
                        </select>
                    </FormField>
                    <FormField label={isAr ? 'الفترة البديلة (اختياري)' : 'Replacement Period'}>
                        <select
                            className="h-9 w-full rounded-md border bg-background px-2.5 text-sm"
                            value={excForm.data.replacement_period_id}
                            onChange={(e) => excForm.setData('replacement_period_id', e.target.value)}
                        >
                            <option value="">—</option>
                            {periods.map((p) => (
                                <option key={p.id} value={p.id}>
                                    {isAr ? p.period_name_ar : p.period_name_en} ({p.start_time.slice(0, 5)})
                                </option>
                            ))}
                        </select>
                    </FormField>
                </div>
                <FormField label={isAr ? 'السبب' : 'Reason'} required>
                    <Input value={excForm.data.reason} onChange={(e) => excForm.setData('reason', e.target.value)} />
                </FormField>
            </FormDialog>
        </>
    );
}
