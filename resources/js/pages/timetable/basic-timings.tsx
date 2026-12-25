import { Head, router, useForm } from '@inertiajs/react';
import { Clock, Lock, Pencil, Plus, Settings, Trash2 } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { FormDialog } from '@/components/forms/form-dialog';
import { FormField } from '@/components/forms/form-field';
import { PageHeader } from '@/components/shared/page-header';
import { StatusBadge } from '@/components/shared/status-badge';
import { TimetableWorkspaceNav } from '@/components/timetable/timetable-workspace-nav';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';
import { availabilityPolicyLabel, periodTypeLabel } from '@/lib/timetable-labels';

type Branch = { id: number; name_en: string; name_ar: string };
type PeriodRow = {
    id: number;
    timetable_template_id: number;
    period_name_en: string;
    period_name_ar: string;
    period_number: number;
    day_of_week: number | null;
    start_time: string;
    end_time: string;
    period_type: string;
    display_order: number;
    status: string;
};
type TemplateRow = {
    id: number;
    branch_id: number;
    name_en: string;
    name_ar: string;
    code: string;
    shift_name: string | null;
    description: string | null;
    status: string;
    is_locked: boolean;
    branch?: Branch;
    periods: PeriodRow[];
};
type ScheduleRow = {
    id: number;
    branch_id: number | null;
    working_days: number[] | null;
    opening_time: string;
    closing_time: string;
    branch?: Branch | null;
};
type PolicySettings = {
    default_availability_policy: string;
    classroom_capacity_policy: string;
    capacity_threshold_percent: number;
    max_periods_per_day_default: number;
    max_periods_per_week_default: number;
    max_consecutive_periods_default: number;
    min_break_minutes_between_blocks: number;
    min_branch_travel_minutes: number;
    require_specialization_match: boolean;
    require_approval_before_publish: boolean;
};

type Props = {
    templates: TemplateRow[];
    branches: Branch[];
    schedules: ScheduleRow[];
    settings: PolicySettings;
    periodTypes: string[];
    availabilityPolicies: string[];
    filters: { branch_id: number | null };
};

export default function BasicTimings({
    templates,
    branches,
    schedules,
    settings,
    periodTypes,
    availabilityPolicies,
}: Props) {
    const { t, locale } = useLocale();
    const isAr = locale === 'ar';

    useBreadcrumbs([
        { title: t('tt.workspace.title'), href: '/timetable' },
        { title: t('tt.nav.basic_timings'), href: '/timetable/basic-timings' },
    ]);

    const [tplDialogOpen, setTplDialogOpen] = useState(false);
    const [periodDialogOpen, setPeriodDialogOpen] = useState(false);
    const [settingsDialogOpen, setSettingsDialogOpen] = useState(false);
    const [activeTemplateId, setActiveTemplateId] = useState<number | null>(templates[0]?.id ?? null);
    const [editingPeriod, setEditingPeriod] = useState<PeriodRow | null>(null);

    const tplForm = useForm({
        branch_id: String(branches[0]?.id ?? ''),
        name_en: '',
        name_ar: '',
        code: '',
        shift_name: '',
        description: '',
    });

    const periodForm = useForm({
        period_name_en: '',
        period_name_ar: '',
        period_number: 1,
        day_of_week: '',
        start_time: '07:45',
        end_time: '08:30',
        period_type: 'teaching',
        display_order: 1,
        status: 'active',
    });

    const settingsForm = useForm({ ...settings });

    const openAddPeriod = (tpl: TemplateRow) => {
        setActiveTemplateId(tpl.id);
        setEditingPeriod(null);
        const nextOrder = (tpl.periods.length ?? 0) + 1;
        periodForm.setData({
            period_name_en: `Period ${nextOrder}`,
            period_name_ar: `الحصة ${nextOrder}`,
            period_number: nextOrder,
            day_of_week: '',
            start_time: '08:00',
            end_time: '08:45',
            period_type: 'teaching',
            display_order: nextOrder,
            status: 'active',
        });
        setPeriodDialogOpen(true);
    };

    const openEditPeriod = (p: PeriodRow) => {
        setActiveTemplateId(p.timetable_template_id);
        setEditingPeriod(p);
        periodForm.setData({
            period_name_en: p.period_name_en,
            period_name_ar: p.period_name_ar,
            period_number: p.period_number,
            day_of_week: p.day_of_week === null ? '' : String(p.day_of_week),
            start_time: p.start_time.slice(0, 5),
            end_time: p.end_time.slice(0, 5),
            period_type: p.period_type,
            display_order: p.display_order,
            status: p.status,
        });
        setPeriodDialogOpen(true);
    };

    const submitTemplate = (e: FormEvent) => {
        e.preventDefault();
        tplForm.post('/timetable/templates', {
            onSuccess: () => {
                tplForm.reset('name_en', 'name_ar', 'code', 'shift_name', 'description');
                setTplDialogOpen(false);
            },
        });
    };

    const submitPeriod = (e: FormEvent) => {
        e.preventDefault();
        const payload = {
            ...periodForm.data,
            day_of_week: periodForm.data.day_of_week === '' ? null : Number(periodForm.data.day_of_week),
        };
        if (editingPeriod) {
            router.put(`/timetable/periods/${editingPeriod.id}`, payload, {
                onSuccess: () => setPeriodDialogOpen(false),
            });
            return;
        }
        if (!activeTemplateId) return;
        router.post(`/timetable/templates/${activeTemplateId}/periods`, payload, {
            onSuccess: () => setPeriodDialogOpen(false),
        });
    };

    const submitSettings = (e: FormEvent) => {
        e.preventDefault();
        settingsForm.put('/timetable/settings', {
            onSuccess: () => setSettingsDialogOpen(false),
        });
    };

    const deletePeriod = (p: PeriodRow) => {
        if (!confirm(isAr ? 'حذف هذه الفترة الزمنية؟' : 'Remove this period slot?')) return;
        router.delete(`/timetable/periods/${p.id}`);
    };

    const dayLabel = (d: number | null) =>
        d === null ? (isAr ? 'جميع أيام العمل' : 'All Working Days') : t(`tt.days.${d}` as 'tt.days.0');

    return (
        <>
            <Head title={t('tt.nav.basic_timings')} />
            <PageHeader
                title={t('tt.nav.basic_timings')}
                description={
                    isAr
                        ? 'تحديد طابور الصباح والحصص الدراسية والفسح وأوقاتها لكل فرع أو وردية (الأساس لجميع الجداول)'
                        : 'Define morning assembly, teaching periods, breaks, and timings per branch/shift (foundation for all timetables)'
                }
                actions={
                    <div className="flex flex-wrap gap-2">
                        <Button variant="outline" onClick={() => setSettingsDialogOpen(true)}>
                            <Settings className="size-4" />
                            {isAr ? 'سياسات الجدول والنصاب' : 'Policy Settings'}
                        </Button>
                        <Button onClick={() => setTplDialogOpen(true)}>
                            <Plus className="size-4" />
                            {isAr ? 'إنشاء قالب توقيتات' : 'New Timing Template'}
                        </Button>
                    </div>
                }
            />

            <TimetableWorkspaceNav active="basic-timings" />

            {/* Branch SchoolSchedule Reference Banner */}
            {schedules.length > 0 && (
                <Card className="mb-5">
                    <CardHeader className="pb-2">
                        <CardTitle className="text-sm">{isAr ? 'أيام وساعات العمل المعتمدة (SchoolSchedule)' : 'Branch Working Days & Hours (SchoolSchedule)'}</CardTitle>
                    </CardHeader>
                    <CardContent className="flex flex-wrap gap-3 text-xs">
                        {schedules.map((s) => (
                            <div key={s.id} className="rounded-lg border bg-muted/30 px-3 py-2">
                                <span className="font-semibold">
                                    {s.branch ? (isAr ? s.branch.name_ar : s.branch.name_en) : isAr ? 'افتراضي المدرسة' : 'School Default'}
                                </span>
                                {' · '}
                                {s.opening_time?.slice(0, 5)}–{s.closing_time?.slice(0, 5)}
                                {' · '}
                                {(s.working_days ?? [0, 1, 2, 3, 4]).map((d) => dayLabel(d)).join('، ')}
                            </div>
                        ))}
                    </CardContent>
                </Card>
            )}

            {/* Templates & Period Tables */}
            <div className="space-y-5">
                {templates.length === 0 ? (
                    <Card>
                        <CardContent className="py-10 text-center text-sm text-muted-foreground">
                            {isAr
                                ? 'لا توجد قوالب توقيتات بعد. أنشئ قالباً للبدء في تعريف طابور الصباح والحصص والفسح.'
                                : 'No timing templates yet. Create a template to define morning assembly, periods, and breaks.'}
                        </CardContent>
                    </Card>
                ) : (
                    templates.map((tpl) => (
                        <Card key={tpl.id}>
                            <CardHeader className="flex flex-row flex-wrap items-center justify-between gap-3">
                                <div>
                                    <div className="flex items-center gap-2">
                                        <CardTitle className="text-base">{isAr ? tpl.name_ar : tpl.name_en}</CardTitle>
                                        <Badge variant="outline">{tpl.code}</Badge>
                                        <StatusBadge status={tpl.status} />
                                        {tpl.is_locked && (
                                            <Badge variant="secondary" className="gap-1">
                                                <Lock className="size-3" />
                                                {isAr ? 'مرتبط بجدول منشور' : 'Locked (Published)'}
                                            </Badge>
                                        )}
                                    </div>
                                    <CardDescription className="mt-1">
                                        {tpl.branch ? (isAr ? tpl.branch.name_ar : tpl.branch.name_en) : ''}
                                        {tpl.shift_name ? ` · ${tpl.shift_name}` : ''}
                                        {' · '}
                                        {tpl.periods.length} {isAr ? 'فترة' : 'slots'}
                                    </CardDescription>
                                </div>
                                <Button size="sm" disabled={tpl.is_locked} onClick={() => openAddPeriod(tpl)}>
                                    <Plus className="size-4" />
                                    {isAr ? 'إضافة حصة / فترة' : 'Add Period Slot'}
                                </Button>
                            </CardHeader>
                            <CardContent>
                                <div className="overflow-x-auto rounded-lg border">
                                    <table className="w-full text-sm">
                                        <thead className="bg-muted/50 text-xs text-muted-foreground">
                                            <tr>
                                                <th className="px-3 py-2 text-start">{isAr ? 'الترتيب' : 'Order'}</th>
                                                <th className="px-3 py-2 text-start">{isAr ? 'الفترة / الحصة' : 'Period Name'}</th>
                                                <th className="px-3 py-2 text-start">{isAr ? 'من' : 'From'}</th>
                                                <th className="px-3 py-2 text-start">{isAr ? 'إلى' : 'To'}</th>
                                                <th className="px-3 py-2 text-start">{isAr ? 'النوع' : 'Type'}</th>
                                                <th className="px-3 py-2 text-start">{isAr ? 'الأيام' : 'Days'}</th>
                                                <th className="px-3 py-2 text-start">{isAr ? 'الحالة' : 'Status'}</th>
                                                <th className="px-3 py-2 text-end">{isAr ? 'إجراءات' : 'Actions'}</th>
                                            </tr>
                                        </thead>
                                        <tbody className="divide-y">
                                            {tpl.periods.length === 0 ? (
                                                <tr>
                                                    <td colSpan={8} className="px-3 py-6 text-center text-muted-foreground">
                                                        {isAr ? 'لم يتم إضافة حصص لهذا القالب بعد.' : 'No periods configured in this template yet.'}
                                                    </td>
                                                </tr>
                                            ) : (
                                                tpl.periods.map((p) => (
                                                    <tr key={p.id} className={p.period_type !== 'teaching' ? 'bg-muted/20' : ''}>
                                                        <td className="px-3 py-2 font-mono text-xs">{p.display_order}</td>
                                                        <td className="px-3 py-2 font-medium">
                                                            {isAr ? p.period_name_ar : p.period_name_en}
                                                        </td>
                                                        <td className="px-3 py-2 font-mono text-xs">
                                                            <span className="inline-flex items-center gap-1">
                                                                <Clock className="size-3 text-muted-foreground" />
                                                                {p.start_time.slice(0, 5)}
                                                            </span>
                                                        </td>
                                                        <td className="px-3 py-2 font-mono text-xs">{p.end_time.slice(0, 5)}</td>
                                                        <td className="px-3 py-2">
                                                            <Badge variant={p.period_type === 'teaching' ? 'default' : 'secondary'}>
                                                                {periodTypeLabel(p.period_type, isAr)}
                                                            </Badge>
                                                        </td>
                                                        <td className="px-3 py-2 text-xs text-muted-foreground">{dayLabel(p.day_of_week)}</td>
                                                        <td className="px-3 py-2">
                                                            <StatusBadge status={p.status} />
                                                        </td>
                                                        <td className="px-3 py-2 text-end">
                                                            <div className="inline-flex gap-1">
                                                                <Button
                                                                    size="icon"
                                                                    variant="ghost"
                                                                    disabled={tpl.is_locked}
                                                                    onClick={() => openEditPeriod(p)}
                                                                >
                                                                    <Pencil className="size-3.5" />
                                                                </Button>
                                                                <Button
                                                                    size="icon"
                                                                    variant="ghost"
                                                                    disabled={tpl.is_locked}
                                                                    onClick={() => deletePeriod(p)}
                                                                >
                                                                    <Trash2 className="size-3.5 text-destructive" />
                                                                </Button>
                                                            </div>
                                                        </td>
                                                    </tr>
                                                ))
                                            )}
                                        </tbody>
                                    </table>
                                </div>
                            </CardContent>
                        </Card>
                    ))
                )}
            </div>

            {/* Create Template Dialog */}
            <FormDialog
                open={tplDialogOpen}
                onOpenChange={setTplDialogOpen}
                title={isAr ? 'إنشاء قالب توقيتات جديد' : 'Create Timing Template'}
                onSubmit={submitTemplate}
                processing={tplForm.processing}
            >
                <FormField label={isAr ? 'الفرع' : 'Branch'} error={tplForm.errors.branch_id} required>
                    <select
                        className="h-9 w-full rounded-md border bg-background px-3 text-sm"
                        value={tplForm.data.branch_id}
                        onChange={(e) => tplForm.setData('branch_id', e.target.value)}
                    >
                        {branches.map((b) => (
                            <option key={b.id} value={b.id}>
                                {isAr ? b.name_ar : b.name_en}
                            </option>
                        ))}
                    </select>
                </FormField>
                <div className="grid gap-3 sm:grid-cols-2">
                    <FormField label={isAr ? 'الاسم (عربي)' : 'Name (AR)'} error={tplForm.errors.name_ar} required>
                        <Input value={tplForm.data.name_ar} onChange={(e) => tplForm.setData('name_ar', e.target.value)} />
                    </FormField>
                    <FormField label={isAr ? 'الاسم (إنجليزي)' : 'Name (EN)'} error={tplForm.errors.name_en} required>
                        <Input value={tplForm.data.name_en} onChange={(e) => tplForm.setData('name_en', e.target.value)} />
                    </FormField>
                </div>
                <div className="grid gap-3 sm:grid-cols-2">
                    <FormField label={isAr ? 'الكود' : 'Code'} error={tplForm.errors.code} required>
                        <Input value={tplForm.data.code} onChange={(e) => tplForm.setData('code', e.target.value)} placeholder="MORNING-2026" />
                    </FormField>
                    <FormField label={isAr ? 'الوردية / الفترة' : 'Shift Name'} error={tplForm.errors.shift_name}>
                        <Input value={tplForm.data.shift_name} onChange={(e) => tplForm.setData('shift_name', e.target.value)} placeholder="Morning Shift" />
                    </FormField>
                </div>
            </FormDialog>

            {/* Add / Edit Period Dialog */}
            <FormDialog
                open={periodDialogOpen}
                onOpenChange={setPeriodDialogOpen}
                title={editingPeriod ? (isAr ? 'تعديل فترة زمنية' : 'Edit Period Slot') : isAr ? 'إضافة فترة زمنية' : 'Add Period Slot'}
                onSubmit={submitPeriod}
                processing={periodForm.processing}
            >
                <div className="grid gap-3 sm:grid-cols-2">
                    <FormField label={isAr ? 'اسم الفترة (عربي)' : 'Period Name (AR)'} required>
                        <Input value={periodForm.data.period_name_ar} onChange={(e) => periodForm.setData('period_name_ar', e.target.value)} />
                    </FormField>
                    <FormField label={isAr ? 'اسم الفترة (إنجليزي)' : 'Period Name (EN)'} required>
                        <Input value={periodForm.data.period_name_en} onChange={(e) => periodForm.setData('period_name_en', e.target.value)} />
                    </FormField>
                </div>
                <div className="grid gap-3 sm:grid-cols-3">
                    <FormField label={isAr ? 'الترتيب' : 'Order'} required>
                        <Input type="number" min={1} value={periodForm.data.display_order} onChange={(e) => periodForm.setData('display_order', Number(e.target.value))} />
                    </FormField>
                    <FormField label={isAr ? 'رقم الحصة' : 'Period #'} required>
                        <Input type="number" min={0} value={periodForm.data.period_number} onChange={(e) => periodForm.setData('period_number', Number(e.target.value))} />
                    </FormField>
                    <FormField label={isAr ? 'النوع' : 'Type'} required>
                        <select
                            className="h-9 w-full rounded-md border bg-background px-2 text-sm"
                            value={periodForm.data.period_type}
                            onChange={(e) => periodForm.setData('period_type', e.target.value)}
                        >
                            {periodTypes.map((pt) => (
                                <option key={pt} value={pt}>
                                    {periodTypeLabel(pt, isAr)}
                                </option>
                            ))}
                        </select>
                    </FormField>
                </div>
                <div className="grid gap-3 sm:grid-cols-3">
                    <FormField label={isAr ? 'من' : 'Start Time'} required>
                        <Input type="time" value={periodForm.data.start_time} onChange={(e) => periodForm.setData('start_time', e.target.value)} />
                    </FormField>
                    <FormField label={isAr ? 'إلى' : 'End Time'} required>
                        <Input type="time" value={periodForm.data.end_time} onChange={(e) => periodForm.setData('end_time', e.target.value)} />
                    </FormField>
                    <FormField label={isAr ? 'يوم محدد (اختياري)' : 'Specific Day (Optional)'}>
                        <select
                            className="h-9 w-full rounded-md border bg-background px-2 text-sm"
                            value={periodForm.data.day_of_week}
                            onChange={(e) => periodForm.setData('day_of_week', e.target.value)}
                        >
                            <option value="">{isAr ? 'جميع أيام العمل' : 'All Working Days'}</option>
                            {[0, 1, 2, 3, 4, 5, 6].map((d) => (
                                <option key={d} value={d}>
                                    {t(`tt.days.${d}` as 'tt.days.0')}
                                </option>
                            ))}
                        </select>
                    </FormField>
                </div>
            </FormDialog>

            {/* Policy Settings Dialog */}
            <FormDialog
                open={settingsDialogOpen}
                onOpenChange={setSettingsDialogOpen}
                title={isAr ? 'سياسات الجدول والنصاب التدريسي' : 'Scheduling & Workload Policy Settings'}
                onSubmit={submitSettings}
                processing={settingsForm.processing}
            >
                <div className="grid gap-3 sm:grid-cols-2">
                    <FormField label={isAr ? 'سياسة توافر المعلم' : 'Availability Policy'}>
                        <select
                            className="h-9 w-full rounded-md border bg-background px-2 text-sm"
                            value={settingsForm.data.default_availability_policy}
                            onChange={(e) => settingsForm.setData('default_availability_policy', e.target.value)}
                        >
                            {availabilityPolicies.map((p) => (
                                <option key={p} value={p}>
                                    {availabilityPolicyLabel(p, isAr)}
                                </option>
                            ))}
                        </select>
                    </FormField>
                    <FormField label={isAr ? 'الحد اليومي للحصص' : 'Default Max Periods / Day'}>
                        <Input
                            type="number"
                            min={1}
                            value={settingsForm.data.max_periods_per_day_default}
                            onChange={(e) => settingsForm.setData('max_periods_per_day_default', Number(e.target.value))}
                        />
                    </FormField>
                    <FormField label={isAr ? 'الحد الأسبوعي للحصص' : 'Default Max Periods / Week'}>
                        <Input
                            type="number"
                            min={1}
                            value={settingsForm.data.max_periods_per_week_default}
                            onChange={(e) => settingsForm.setData('max_periods_per_week_default', Number(e.target.value))}
                        />
                    </FormField>
                    <FormField label={isAr ? 'زمن الانتقال بين الفروع (دقيقة)' : 'Min Inter-Branch Travel (min)'}>
                        <Input
                            type="number"
                            min={0}
                            value={settingsForm.data.min_branch_travel_minutes}
                            onChange={(e) => settingsForm.setData('min_branch_travel_minutes', Number(e.target.value))}
                        />
                    </FormField>
                </div>
                <label className="flex items-center gap-2 text-sm">
                    <input
                        type="checkbox"
                        checked={settingsForm.data.require_specialization_match}
                        onChange={(e) => settingsForm.setData('require_specialization_match', e.target.checked)}
                    />
                    {isAr ? 'اشتراط تطابق تخصص/قسم المعلم مع المادة' : 'Require teacher department/specialization match'}
                </label>
                <label className="flex items-center gap-2 text-sm">
                    <input
                        type="checkbox"
                        checked={settingsForm.data.require_approval_before_publish}
                        onChange={(e) => settingsForm.setData('require_approval_before_publish', e.target.checked)}
                    />
                    {isAr ? 'اشتراط الاعتماد الرسمي قبل النشر' : 'Require formal approval before publishing'}
                </label>
            </FormDialog>
        </>
    );
}
