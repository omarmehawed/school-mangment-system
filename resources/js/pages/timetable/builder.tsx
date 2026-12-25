import { Head, router, useForm, usePage } from '@inertiajs/react';
import { AlertTriangle, Calendar, Lock, Send, Sparkles, Trash2 } from 'lucide-react';
import { useMemo, useState } from 'react';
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
import { assignmentRoleLabel, deliveryModeLabel, entryTypeLabel } from '@/lib/timetable-labels';

type VersionRow = {
    id: number;
    version_number: number;
    name_en: string;
    name_ar: string;
    status: string;
    branch?: { id: number; name_en: string; name_ar: string };
    academic_year?: { id: number; name_en: string; name_ar: string };
};
type GradeRow = { id: number; name_en: string; name_ar: string; code: string };
type ClassRow = {
    id: number;
    grade_level_id: number;
    classroom_id: number | null;
    name_en: string;
    name_ar: string;
    code: string;
    section_name: string;
    grade_level?: GradeRow;
    classroom?: { id: number; name: string; code: string } | null;
};
type PeriodRow = {
    id: number;
    period_number: number;
    period_name_en: string;
    period_name_ar: string;
    day_of_week: number | null;
    start_time: string;
    end_time: string;
    period_type: string;
};
type EntryCell = {
    id: number;
    school_class_id: number;
    day_of_week: number;
    period_id: number;
    subject_id: number | null;
    subject_name_en: string;
    subject_name_ar: string;
    subject_color: string;
    academic_department_id: number | null;
    department_name_en: string;
    department_name_ar: string;
    classroom_id: number | null;
    classroom_name: string;
    entry_type: string;
    delivery_mode: string;
    notes: string | null;
    teachers: { teacher_profile_id: number; name_en: string; name_ar: string; role: string }[];
};
type SubjectRow = {
    id: number;
    name_en: string;
    name_ar: string;
    code: string;
    academic_department_id: number | null;
    display_color: string | null;
};
type ClassAssignment = {
    id: number;
    teacher_profile_id: number;
    teacher_name_en: string;
    teacher_name_ar: string;
    subject_id: number;
    role: string;
    weekly_periods: number | null;
};
type ClassroomOption = {
    id: number;
    name: string;
    code: string;
    room_type: string;
    capacity: number;
};
type ConflictAlert = {
    code: string;
    message_en: string;
    message_ar: string;
    details?: Record<string, unknown>;
};

type Props = {
    versions: VersionRow[];
    selectedVersion: VersionRow | null;
    gradeLevels: GradeRow[];
    classes: ClassRow[];
    selectedGradeId: number | null;
    selectedClass: ClassRow | null;
    schedule: {
        working_days: number[];
        periods: PeriodRow[];
        grid: Record<number, Record<number, EntryCell>>;
    } | null;
    subjects: SubjectRow[];
    classAssignments: ClassAssignment[];
    classrooms: ClassroomOption[];
    entryTypes: string[];
    deliveryModes: string[];
    ownership: { is_supervisory: boolean; managed_department_ids: number[] };
};

export default function TimetableBuilder({
    versions,
    selectedVersion,
    gradeLevels,
    classes,
    selectedGradeId,
    selectedClass,
    schedule,
    subjects,
    classAssignments,
    classrooms,
    entryTypes,
    deliveryModes,
    ownership,
}: Props) {
    const { t, locale } = useLocale();
    const isAr = locale === 'ar';
    const pageProps = usePage().props as { flash?: { conflict_alert?: ConflictAlert }; errors?: Record<string, string> };
    const conflictAlert = pageProps.flash?.conflict_alert;

    useBreadcrumbs([
        { title: t('tt.workspace.title'), href: '/timetable' },
        { title: t('tt.nav.builder'), href: '/timetable/builder' },
    ]);

    const todayDow = new Date().getDay();
    const isEditable = selectedVersion ? ['draft', 'validated'].includes(selectedVersion.status) : false;

    const [slotDialogOpen, setSlotDialogOpen] = useState(false);
    const [lockedDialogOpen, setLockedDialogOpen] = useState(false);
    const [genDialogOpen, setGenDialogOpen] = useState(false);
    const [activeSlot, setActiveSlot] = useState<{ day: number; period: PeriodRow; existing?: EntryCell } | null>(null);
    const [lockedEntry, setLockedEntry] = useState<EntryCell | null>(null);
    const [availableRooms, setAvailableRooms] = useState<ClassroomOption[]>(classrooms);
    const [clearBeforeGen, setClearBeforeGen] = useState(false);

    const entryForm = useForm({
        school_class_id: selectedClass?.id ?? 0,
        day_of_week: 0,
        timetable_template_period_id: 0,
        entry_type: 'teaching',
        subject_id: '',
        teacher_profile_ids: [] as number[],
        classroom_id: '',
        delivery_mode: 'in_person',
        notes: '',
    });

    const requestForm = useForm({
        reason: '',
    });

    const canManageDepartment = (deptId: number | null) =>
        ownership.is_supervisory || (deptId !== null && ownership.managed_department_ids.includes(deptId));

    const manageableSubjects = useMemo(
        () => subjects.filter((s) => ownership.is_supervisory || (s.academic_department_id !== null && ownership.managed_department_ids.includes(s.academic_department_id))),
        [subjects, ownership],
    );

    const gradeClasses = useMemo(
        () => (selectedGradeId ? classes.filter((c) => c.grade_level_id === selectedGradeId) : classes),
        [classes, selectedGradeId],
    );

    const navigateBuilder = (params: Record<string, number | string | null | undefined>) => {
        router.get(
            '/timetable/builder',
            {
                version_id: selectedVersion?.id,
                grade_level_id: selectedGradeId ?? undefined,
                school_class_id: selectedClass?.id,
                ...params,
            },
            { preserveState: false },
        );
    };

    const fetchAvailableRooms = async (day: number, periodId: number, ignoreEntryId?: number) => {
        if (!selectedVersion) return;
        try {
            const qs = new URLSearchParams({
                day_of_week: String(day),
                period_id: String(periodId),
                ...(ignoreEntryId ? { ignore_entry_id: String(ignoreEntryId) } : {}),
            });
            const res = await fetch(`/timetable/versions/${selectedVersion.id}/available-classrooms?${qs.toString()}`);
            if (res.ok) {
                const json = (await res.json()) as { classrooms: ClassroomOption[] };
                setAvailableRooms(json.classrooms);
            }
        } catch {
            setAvailableRooms(classrooms);
        }
    };

    const openCell = (day: number, period: PeriodRow, existing?: EntryCell) => {
        if (!selectedClass || !selectedVersion) return;

        // If cell belongs to another academic department -> open locked detail + Request Change modal
        if (existing && !canManageDepartment(existing.academic_department_id)) {
            setLockedEntry(existing);
            requestForm.reset();
            setLockedDialogOpen(true);
            return;
        }

        if (!isEditable) return;

        setActiveSlot({ day, period, existing });
        entryForm.setData({
            school_class_id: selectedClass.id,
            day_of_week: day,
            timetable_template_period_id: period.id,
            entry_type: existing?.entry_type ?? 'teaching',
            subject_id: existing?.subject_id ? String(existing.subject_id) : '',
            teacher_profile_ids: existing ? existing.teachers.map((tp) => tp.teacher_profile_id) : [],
            classroom_id: existing?.classroom_id ? String(existing.classroom_id) : selectedClass.classroom_id ? String(selectedClass.classroom_id) : '',
            delivery_mode: existing?.delivery_mode ?? 'in_person',
            notes: existing?.notes ?? '',
        });
        void fetchAvailableRooms(day, period.id, existing?.id);
        setSlotDialogOpen(true);
    };

    const teachersForSelectedSubject = useMemo(() => {
        const sid = Number(entryForm.data.subject_id);
        if (!sid) return [];
        return classAssignments.filter((a) => a.subject_id === sid);
    }, [classAssignments, entryForm.data.subject_id]);

    const handleSubjectChange = (subjectId: string) => {
        const sid = Number(subjectId);
        const matchingTeachers = classAssignments.filter((a) => a.subject_id === sid).map((a) => a.teacher_profile_id);
        entryForm.setData({
            ...entryForm.data,
            subject_id: subjectId,
            teacher_profile_ids: matchingTeachers.slice(0, 1),
        });
    };

    const submitSlot = (e: FormEvent) => {
        e.preventDefault();
        if (!selectedVersion) return;
        entryForm.post(`/timetable/versions/${selectedVersion.id}/entries`, {
            preserveScroll: true,
            onSuccess: () => setSlotDialogOpen(false),
        });
    };

    const removeEntry = (entryId: number) => {
        if (!confirm(isAr ? 'إزالة هذه الحصة من الجدول؟' : 'Remove this period assignment?')) return;
        router.delete(`/timetable/entries/${entryId}`, {
            preserveScroll: true,
            onSuccess: () => setSlotDialogOpen(false),
        });
    };

    const submitChangeRequest = (e: FormEvent) => {
        e.preventDefault();
        if (!lockedEntry) return;
        requestForm.post(`/timetable/entries/${lockedEntry.id}/change-requests`, {
            preserveScroll: true,
            onSuccess: () => setLockedDialogOpen(false),
        });
    };

    const runGenerator = (e: FormEvent) => {
        e.preventDefault();
        if (!selectedVersion) return;
        router.post(
            `/timetable/versions/${selectedVersion.id}/generate`,
            { clear_existing: clearBeforeGen },
            { onSuccess: () => setGenDialogOpen(false) },
        );
    };

    return (
        <>
            <Head title={t('tt.nav.builder')} />
            <PageHeader
                title={t('tt.nav.builder')}
                description={
                    isAr
                        ? 'شبكة تفاعلية لبناء جدول كل فصل — انقر على أي خلية "+ تعيين" لاختيار المادة والمعلم والقاعة مع فحص التعارضات الفوري'
                        : 'Interactive class timetable grid — click any dotted "+ Assign" cell to assign subject, teacher, and room with live conflict checks'
                }
                actions={
                    selectedVersion && isEditable ? (
                        <Button variant="outline" onClick={() => setGenDialogOpen(true)}>
                            <Sparkles className="size-4" />
                            {isAr ? 'الإنشاء المساعد (مسودة)' : 'Assisted Draft Generator'}
                        </Button>
                    ) : undefined
                }
            />

            <TimetableWorkspaceNav active="builder" />

            {/* Live Conflict Alert Banner */}
            {(conflictAlert || pageProps.errors?.conflict) && (
                <div className="mb-4 flex items-start gap-3 rounded-xl border border-destructive/50 bg-destructive/10 p-4 text-sm text-destructive">
                    <AlertTriangle className="mt-0.5 size-5 shrink-0" />
                    <div>
                        <div className="font-semibold">{t('tt.conflict.title')}</div>
                        <p className="mt-0.5">
                            {conflictAlert ? (isAr ? conflictAlert.message_ar : conflictAlert.message_en) : pageProps.errors?.conflict}
                        </p>
                    </div>
                </div>
            )}

            {/* Version & Grade Filters + Class Selector Pills */}
            <Card className="mb-5">
                <CardContent className="space-y-3 pt-4">
                    <div className="flex flex-wrap items-center gap-3">
                        <select
                            className="h-9 rounded-md border bg-background px-3 text-sm font-medium"
                            value={selectedVersion?.id ?? ''}
                            onChange={(e) => navigateBuilder({ version_id: e.target.value, school_class_id: undefined })}
                        >
                            {versions.length === 0 && <option value="">{isAr ? 'لا توجد إصدارات' : 'No versions'}</option>}
                            {versions.map((v) => (
                                <option key={v.id} value={v.id}>
                                    v{v.version_number} — {isAr ? v.name_ar : v.name_en} ({v.status})
                                </option>
                            ))}
                        </select>

                        <select
                            className="h-9 rounded-md border bg-background px-3 text-sm"
                            value={selectedGradeId ?? ''}
                            onChange={(e) => navigateBuilder({ grade_level_id: e.target.value || undefined, school_class_id: undefined })}
                        >
                            <option value="">{isAr ? 'جميع الصفوف' : 'All Grades'}</option>
                            {gradeLevels.map((g) => (
                                <option key={g.id} value={g.id}>
                                    {isAr ? g.name_ar : g.name_en}
                                </option>
                            ))}
                        </select>

                        {selectedVersion && <StatusBadge status={selectedVersion.status} />}
                    </div>

                    {/* Class Selector Pills (Class A | Class B | Class C) */}
                    {gradeClasses.length > 0 && (
                        <div className="flex flex-wrap items-center gap-2 pt-1">
                            {gradeClasses.map((cls) => {
                                const active = selectedClass?.id === cls.id;
                                return (
                                    <button
                                        key={cls.id}
                                        type="button"
                                        onClick={() => navigateBuilder({ school_class_id: cls.id })}
                                        className={`rounded-lg border px-3.5 py-1.5 text-sm font-medium transition ${
                                            active
                                                ? 'border-primary bg-primary text-primary-foreground shadow-xs'
                                                : 'bg-background text-foreground hover:bg-muted'
                                        }`}
                                    >
                                        {isAr ? cls.name_ar : cls.name_en}
                                    </button>
                                );
                            })}
                        </div>
                    )}
                </CardContent>
            </Card>

            {selectedVersion && !isEditable && (
                <div className="mb-4 rounded-lg border border-amber-300 bg-amber-50 px-4 py-2.5 text-sm text-amber-900 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-200">
                    {isAr
                        ? 'هذا الإصدار منشور أو مؤرشف ولا يمكن تعديله مباشرة. انتقل إلى التحقق والنشر لنسخه كمسودة جديدة.'
                        : 'This version is published or archived and is read-only. Clone it into a new draft from Validation & Publishing to edit.'}
                </div>
            )}

            {/* Interactive Matrix Grid (Desktop) */}
            {!schedule || !selectedClass ? (
                <Card>
                    <CardContent className="py-12 text-center text-sm text-muted-foreground">
                        {isAr
                            ? 'أنشئ مسودة جدول من قسم "التحقق والنشر" ثم اختر الفصل لبدء بناء الجدول.'
                            : 'Create a draft timetable version in Validation & Publishing, then select a class to build its timetable.'}
                    </CardContent>
                </Card>
            ) : (
                <Card>
                    <CardHeader className="pb-3">
                        <div className="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <CardTitle className="flex items-center gap-2">
                                    <Calendar className="size-4 text-primary" />
                                    {selectedClass.grade_level ? `${isAr ? selectedClass.grade_level.name_ar : selectedClass.grade_level.name_en} — ` : ''}
                                    {isAr ? selectedClass.name_ar : selectedClass.name_en}
                                </CardTitle>
                                <CardDescription>
                                    {selectedClass.classroom
                                        ? `${isAr ? 'القاعة الأساسية:' : 'Primary Room:'} ${selectedClass.classroom.name}`
                                        : isAr
                                          ? 'توقيتات الحصص مأخوذة تلقائياً من التوقيتات الأساسية'
                                          : 'Period timings are driven automatically from Basic Timings'}
                                </CardDescription>
                            </div>
                        </div>
                    </CardHeader>
                    <CardContent>
                        <div className="overflow-x-auto rounded-xl border">
                            <table className="w-full border-collapse text-sm">
                                <thead>
                                    <tr className="border-b bg-muted/50 text-xs text-muted-foreground">
                                        <th className="min-w-[130px] border-e px-3 py-2.5 text-start font-semibold">
                                            {isAr ? 'اليوم' : 'Day'}
                                        </th>
                                        {schedule.periods.map((period) => {
                                            const isNonTeaching = period.period_type !== 'teaching';
                                            return (
                                                <th
                                                    key={period.id}
                                                    className={`border-e px-2.5 py-2.5 text-center last:border-e-0 ${
                                                        isNonTeaching ? 'min-w-[110px] bg-muted/40' : 'min-w-[160px]'
                                                    }`}
                                                >
                                                    <div className="font-semibold text-foreground">
                                                        {isAr ? period.period_name_ar : period.period_name_en}
                                                    </div>
                                                    <div className="mt-0.5 font-mono text-[11px] text-muted-foreground">
                                                        {period.start_time}–{period.end_time}
                                                    </div>
                                                </th>
                                            );
                                        })}
                                    </tr>
                                </thead>
                                <tbody className="divide-y">
                                    {schedule.working_days.map((day) => {
                                        const isToday = day === todayDow;
                                        return (
                                            <tr key={day} className={isToday ? 'bg-primary/[0.03]' : ''}>
                                                <td
                                                    className={`border-e bg-muted/15 px-3 py-3 align-middle font-semibold ${
                                                        isToday ? 'border-s-4 border-s-primary text-primary' : ''
                                                    }`}
                                                >
                                                    <div className="flex items-center gap-1.5">
                                                        <span>{t(`tt.days.${day}` as 'tt.days.0')}</span>
                                                        {isToday && (
                                                            <Badge variant="default" className="px-1.5 py-0 text-[10px]">
                                                                {t('tt.today')}
                                                            </Badge>
                                                        )}
                                                    </div>
                                                </td>
                                                {schedule.periods.map((period) => {
                                                    if (period.period_type !== 'teaching') {
                                                        return (
                                                            <td
                                                                key={period.id}
                                                                className="border-e bg-muted/25 p-2 text-center align-middle text-xs text-muted-foreground last:border-e-0"
                                                            >
                                                                {isAr ? period.period_name_ar : period.period_name_en}
                                                            </td>
                                                        );
                                                    }

                                                    const cell = schedule.grid[day]?.[period.id];
                                                    const locked = cell ? !canManageDepartment(cell.academic_department_id) : false;

                                                    return (
                                                        <td key={period.id} className="border-e p-2 align-top last:border-e-0">
                                                            {cell ? (
                                                                <button
                                                                    type="button"
                                                                    onClick={() => openCell(day, period, cell)}
                                                                    className="group relative w-full rounded-xl border bg-background p-2.5 text-start shadow-xs transition hover:border-primary/60 hover:shadow-sm"
                                                                    style={{
                                                                        borderInlineStartWidth: '4px',
                                                                        borderInlineStartColor: cell.subject_color || '#0f766e',
                                                                    }}
                                                                >
                                                                    <div className="flex items-start justify-between gap-1">
                                                                        <div className="text-xs font-bold leading-tight">
                                                                            {cell.entry_type === 'teaching'
                                                                                ? isAr
                                                                                    ? cell.subject_name_ar
                                                                                    : cell.subject_name_en
                                                                                : entryTypeLabel(cell.entry_type, isAr)}
                                                                        </div>
                                                                        {locked && <Lock className="size-3.5 shrink-0 text-amber-600" />}
                                                                    </div>
                                                                    {cell.teachers.length > 0 && (
                                                                        <div className="mt-1 truncate text-xs text-muted-foreground">
                                                                            {cell.teachers.map((tp) => (isAr ? tp.name_ar : tp.name_en)).join(', ')}
                                                                        </div>
                                                                    )}
                                                                    {cell.classroom_name && (
                                                                        <div className="mt-1 text-[11px] font-medium text-primary/80">
                                                                            {cell.classroom_name}
                                                                        </div>
                                                                    )}
                                                                </button>
                                                            ) : (
                                                                <button
                                                                    type="button"
                                                                    disabled={!isEditable}
                                                                    onClick={() => openCell(day, period)}
                                                                    className="flex min-h-[72px] w-full flex-col items-center justify-center rounded-xl border border-dashed border-muted-foreground/40 text-xs font-medium text-muted-foreground transition hover:border-primary hover:bg-primary/5 hover:text-primary disabled:cursor-not-allowed disabled:opacity-40"
                                                                >
                                                                    <span>{t('tt.assign_plus')}</span>
                                                                </button>
                                                            )}
                                                        </td>
                                                    );
                                                })}
                                            </tr>
                                        );
                                    })}
                                </tbody>
                            </table>
                        </div>
                    </CardContent>
                </Card>
            )}

            {/* Click-to-Assign Slot Modal */}
            <FormDialog
                open={slotDialogOpen}
                onOpenChange={setSlotDialogOpen}
                title={
                    activeSlot
                        ? `${t(`tt.days.${activeSlot.day}` as 'tt.days.0')} · ${isAr ? activeSlot.period.period_name_ar : activeSlot.period.period_name_en} (${activeSlot.period.start_time}–${activeSlot.period.end_time})`
                        : isAr
                          ? 'تعيين حصة'
                          : 'Assign Period'
                }
                onSubmit={submitSlot}
                processing={entryForm.processing}
            >
                <FormField label={isAr ? 'نوع الحصة' : 'Slot Type'} required>
                    <select
                        className="h-9 w-full rounded-md border bg-background px-2.5 text-sm"
                        value={entryForm.data.entry_type}
                        onChange={(e) => entryForm.setData('entry_type', e.target.value)}
                    >
                        {entryTypes.map((et) => (
                            <option key={et} value={et}>
                                {entryTypeLabel(et, isAr)}
                            </option>
                        ))}
                    </select>
                </FormField>

                {entryForm.data.entry_type === 'teaching' && (
                    <>
                        <FormField label={isAr ? 'المادة الدراسية' : 'Subject'} error={entryForm.errors.subject_id} required>
                            <select
                                className="h-9 w-full rounded-md border bg-background px-2.5 text-sm"
                                value={entryForm.data.subject_id}
                                onChange={(e) => handleSubjectChange(e.target.value)}
                            >
                                <option value="">{isAr ? 'اختر المادة...' : 'Select subject...'}</option>
                                {manageableSubjects.map((s) => (
                                    <option key={s.id} value={s.id}>
                                        {isAr ? s.name_ar : s.name_en}
                                    </option>
                                ))}
                            </select>
                        </FormField>

                        <FormField label={isAr ? 'المعلم المسند لهذا الفصل والمادة' : 'Allocated Teacher(s) for This Class'} required>
                            {teachersForSelectedSubject.length === 0 ? (
                                <p className="rounded-md border border-amber-300 bg-amber-50 p-2 text-xs text-amber-900 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-200">
                                    {isAr
                                        ? 'لا يوجد معلم مسند لهذه المادة في هذا الفصل. قم بإسناد المعلم أولاً من تبويب "تخطيط الفصول".'
                                        : 'No teacher allocated for this subject in this class yet. Allocate one in Class Planning first.'}
                                </p>
                            ) : (
                                <div className="space-y-1.5 rounded-md border p-2">
                                    {teachersForSelectedSubject.map((a) => {
                                        const checked = entryForm.data.teacher_profile_ids.includes(a.teacher_profile_id);
                                        return (
                                            <label key={a.id} className="flex items-center gap-2 text-sm">
                                                <input
                                                    type="checkbox"
                                                    checked={checked}
                                                    onChange={(e) => {
                                                        const next = e.target.checked
                                                            ? [...entryForm.data.teacher_profile_ids, a.teacher_profile_id]
                                                            : entryForm.data.teacher_profile_ids.filter((id) => id !== a.teacher_profile_id);
                                                        entryForm.setData('teacher_profile_ids', next);
                                                    }}
                                                />
                                                <span>{isAr ? a.teacher_name_ar : a.teacher_name_en}</span>
                                                <Badge variant="outline" className="text-[10px]">
                                                    {assignmentRoleLabel(a.role, isAr)}
                                                </Badge>
                                            </label>
                                        );
                                    })}
                                </div>
                            )}
                        </FormField>
                    </>
                )}

                <div className="grid gap-3 sm:grid-cols-2">
                    <FormField label={isAr ? 'القاعة الدراسية (المتاحة فقط)' : 'Available Classroom'}>
                        <select
                            className="h-9 w-full rounded-md border bg-background px-2.5 text-sm"
                            value={entryForm.data.classroom_id}
                            onChange={(e) => entryForm.setData('classroom_id', e.target.value)}
                        >
                            <option value="">{isAr ? 'بدون قاعة محددة' : 'No specific room'}</option>
                            {availableRooms.map((r) => (
                                <option key={r.id} value={r.id}>
                                    {r.name} ({r.code} · {r.capacity})
                                </option>
                            ))}
                        </select>
                    </FormField>
                    <FormField label={isAr ? 'نمط التدريس' : 'Delivery Mode'}>
                        <select
                            className="h-9 w-full rounded-md border bg-background px-2.5 text-sm"
                            value={entryForm.data.delivery_mode}
                            onChange={(e) => entryForm.setData('delivery_mode', e.target.value)}
                        >
                            {deliveryModes.map((m) => (
                                <option key={m} value={m}>
                                    {deliveryModeLabel(m, isAr)}
                                </option>
                            ))}
                        </select>
                    </FormField>
                </div>

                {activeSlot?.existing && (
                    <div className="border-t pt-3">
                        <Button
                            type="button"
                            variant="destructive"
                            size="sm"
                            onClick={() => removeEntry(activeSlot.existing!.id)}
                        >
                            <Trash2 className="size-4" />
                            {isAr ? 'إفراغ هذه الحصة' : 'Clear This Slot'}
                        </Button>
                    </div>
                )}
            </FormDialog>

            {/* Locked Department Slot -> Request Schedule Change Modal */}
            <FormDialog
                open={lockedDialogOpen}
                onOpenChange={setLockedDialogOpen}
                title={t('tt.department.request_change')}
                submitLabel={isAr ? 'إرسال الطلب للقسم' : 'Send Change Request'}
                onSubmit={submitChangeRequest}
                processing={requestForm.processing}
            >
                <div className="rounded-lg border border-amber-300 bg-amber-50 p-3 text-sm text-amber-900 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-200">
                    <div className="flex items-center gap-2 font-semibold">
                        <Lock className="size-4" />
                        {t('tt.department.locked_notice')}
                    </div>
                    {lockedEntry && (
                        <div className="mt-2 text-xs">
                            <div>
                                {isAr ? 'المادة:' : 'Subject:'} {isAr ? lockedEntry.subject_name_ar : lockedEntry.subject_name_en}
                            </div>
                            <div>
                                {isAr ? 'القسم المالك:' : 'Owning Department:'}{' '}
                                {isAr ? lockedEntry.department_name_ar : lockedEntry.department_name_en}
                            </div>
                        </div>
                    )}
                </div>
                <FormField label={isAr ? 'سبب طلب التعديل / الملاحظات' : 'Reason for Change Request'} error={requestForm.errors.reason} required>
                    <Input
                        value={requestForm.data.reason}
                        onChange={(e) => requestForm.setData('reason', e.target.value)}
                        placeholder={isAr ? 'مثال: نحتاج هذه الحصة لمادة اللغة الإنجليزية...' : 'e.g. Need this slot for English period...'}
                    />
                </FormField>
                <div className="flex items-center gap-1.5 text-xs text-muted-foreground">
                    <Send className="size-3.5" />
                    {isAr
                        ? 'سيتم إرسال الطلب لرئيس القسم المالك للحصة للموافقة أو الرفض.'
                        : 'The owning Department Head will receive this request in Changes & History.'}
                </div>
            </FormDialog>

            {/* Optional Assisted Draft Generator Modal */}
            <FormDialog
                open={genDialogOpen}
                onOpenChange={setGenDialogOpen}
                title={isAr ? 'الإنشاء المساعد لمسودة الجدول' : 'Assisted Draft Generator'}
                submitLabel={isAr ? 'تشغيل التوليد' : 'Run Draft Generator'}
                onSubmit={runGenerator}
            >
                <p className="text-sm text-muted-foreground">
                    {isAr
                        ? 'يقوم المحرك بتوزيع الحصص غير المجدولة تلقائياً مع مراعاة تعارضات المعلمين والقاعات (لا ينشر الجدول أبداً تلقائياً).'
                        : 'Deterministically places unscheduled requirements while respecting teacher and classroom constraints. Never auto-publishes.'}
                </p>
                <label className="flex items-center gap-2 text-sm">
                    <input type="checkbox" checked={clearBeforeGen} onChange={(e) => setClearBeforeGen(e.target.checked)} />
                    {isAr ? 'مسح الحصص الحالية بالمسودة قبل البدء' : 'Clear existing draft entries before generating'}
                </label>
            </FormDialog>
        </>
    );
}
