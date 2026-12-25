import { Head, router, useForm } from '@inertiajs/react';
import { BookOpen, Plus, Sliders, Trash2, UserCheck, Users } from 'lucide-react';
import { useMemo, useState } from 'react';
import type { FormEvent } from 'react';
import { FormDialog } from '@/components/forms/form-dialog';
import { FormField } from '@/components/forms/form-field';
import { PageHeader } from '@/components/shared/page-header';
import { TimetableWorkspaceNav } from '@/components/timetable/timetable-workspace-nav';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';
import { assignmentRoleLabel, classroomTypeLabel, deliveryModeLabel } from '@/lib/timetable-labels';

type Option = { id: number; name_en: string; name_ar: string; code?: string };
type ClassRow = {
    id: number;
    grade_level_id: number;
    name_en: string;
    name_ar: string;
    code: string;
    section_name: string;
    grade_level?: { id: number; name_en: string; name_ar: string };
};
type SubjectRow = { id: number; name_en: string; name_ar: string; code: string; academic_department_id: number | null; display_color?: string | null };
type OfferingRow = { id: number; grade_level_id: number; subject_id: number; subject?: SubjectRow };
type TeacherOption = {
    id: number;
    teacher_code: string | null;
    academic_department_id: number | null;
    department_name_en: string;
    department_name_ar: string;
    name_en: string;
    name_ar: string;
    teachable_subject_ids: number[];
};
type RequirementRow = {
    id: number;
    school_class_id: number;
    subject_offering_id: number;
    weekly_periods_required: number;
    max_periods_per_day: number | null;
    delivery_mode: string;
    requires_physical_classroom: boolean;
    required_classroom_type: string | null;
    school_class?: ClassRow;
    subject_offering?: { subject?: SubjectRow };
};
type AssignmentRow = {
    id: number;
    teacher_profile_id: number;
    subject_id: number;
    school_class_id: number;
    weekly_periods: number | null;
    assignment_role: string;
    teacher_profile?: { staff_profile?: { full_name_en: string; full_name_ar: string } };
    subject?: SubjectRow;
};

type Props = {
    tab: string;
    branches: Option[];
    academicYears: Option[];
    departments: Option[];
    gradeLevels: Option[];
    classes: ClassRow[];
    subjectOfferings: OfferingRow[];
    requirements: RequirementRow[];
    departmentSubjects: SubjectRow[];
    teachers: TeacherOption[];
    assignments: AssignmentRow[];
    deliveryModes: string[];
    classroomTypes: string[];
    assignmentRoles: string[];
    ownership: { is_supervisory: boolean; managed_department_ids: number[] };
    filters: {
        branch_id: number | null;
        academic_year_id: number | null;
        academic_department_id: number | null;
        grade_level_id: number | null;
    };
};

export default function ClassPlanning({
    tab,
    branches,
    academicYears,
    departments,
    gradeLevels,
    classes,
    subjectOfferings,
    requirements,
    departmentSubjects,
    teachers,
    assignments,
    deliveryModes,
    classroomTypes,
    assignmentRoles,
    ownership,
    filters,
}: Props) {
    const { t, locale } = useLocale();
    const isAr = locale === 'ar';

    useBreadcrumbs([
        { title: t('tt.workspace.title'), href: '/timetable' },
        { title: t('tt.nav.class_planning'), href: '/timetable/class-planning' },
    ]);

    const [activeTab, setActiveTab] = useState<'subject-load' | 'teacher-allocation'>(
        tab === 'teacher-allocation' ? 'teacher-allocation' : 'subject-load',
    );
    const [reqDialogOpen, setReqDialogOpen] = useState(false);
    const [allocDialogOpen, setAllocDialogOpen] = useState(false);
    const [workloadDialogOpen, setWorkloadDialogOpen] = useState(false);
    const [allocTargetClass, setAllocTargetClass] = useState<ClassRow | null>(null);

    const reqForm = useForm({
        school_class_id: String(classes[0]?.id ?? ''),
        subject_offering_id: '',
        weekly_periods_required: 4,
        max_periods_per_day: 2,
        delivery_mode: 'in_person',
        requires_physical_classroom: true,
        required_classroom_type: '',
    });

    const allocForm = useForm({
        school_class_id: '',
        subject_id: '',
        teacher_profile_id: '',
        academic_year_id: String(filters.academic_year_id ?? academicYears[0]?.id ?? ''),
        weekly_periods: '',
        assignment_role: 'primary',
        effective_from: new Date().toISOString().slice(0, 10),
    });

    const workloadForm = useForm({
        teacher_profile_id: String(teachers[0]?.id ?? ''),
        academic_year_id: String(filters.academic_year_id ?? ''),
        max_periods_per_day: 6,
        max_periods_per_week: 24,
        max_consecutive_periods: 3,
        min_break_minutes: 0,
        min_branch_travel_minutes: 30,
    });

    const applyFilter = (patch: Record<string, string | null | undefined>) => {
        router.get(
            '/timetable/class-planning',
            { ...filters, tab: activeTab, ...patch },
            { preserveState: true, replace: true },
        );
    };

    const canManageSelectedDept =
        ownership.is_supervisory ||
        (filters.academic_department_id !== null && ownership.managed_department_ids.includes(filters.academic_department_id));

    // Group classes by Grade Level for the Roster-style Department Allocation Matrix
    const classesByGrade = useMemo(() => {
        const map = new Map<number, { gradeName: string; items: ClassRow[] }>();
        for (const c of classes) {
            const gName = c.grade_level ? (isAr ? c.grade_level.name_ar : c.grade_level.name_en) : '—';
            const existing = map.get(c.grade_level_id);
            if (existing) {
                existing.items.push(c);
            } else {
                map.set(c.grade_level_id, { gradeName: gName, items: [c] });
            }
        }
        return Array.from(map.entries());
    }, [classes, isAr]);

    // Filter teachers strictly by selected subject's department or teachable specialization
    const filteredTeachersForAlloc = useMemo(() => {
        const subjId = Number(allocForm.data.subject_id);
        const subj = departmentSubjects.find((s) => s.id === subjId);
        return teachers.filter((tp) => {
            if (subj?.academic_department_id && tp.academic_department_id === subj.academic_department_id) {
                return true;
            }
            if (subjId && tp.teachable_subject_ids.includes(subjId)) {
                return true;
            }
            return !subj?.academic_department_id;
        });
    }, [teachers, departmentSubjects, allocForm.data.subject_id]);

    const openAssignCell = (cls: ClassRow, subj?: SubjectRow) => {
        setAllocTargetClass(cls);
        allocForm.setData({
            school_class_id: String(cls.id),
            subject_id: subj ? String(subj.id) : String(departmentSubjects[0]?.id ?? ''),
            teacher_profile_id: '',
            academic_year_id: String(filters.academic_year_id ?? academicYears[0]?.id ?? ''),
            weekly_periods: '',
            assignment_role: 'primary',
            effective_from: new Date().toISOString().slice(0, 10),
        });
        setAllocDialogOpen(true);
    };

    const submitRequirement = (e: FormEvent) => {
        e.preventDefault();
        reqForm.post('/timetable/requirements', {
            onSuccess: () => setReqDialogOpen(false),
        });
    };

    const submitAllocation = (e: FormEvent) => {
        e.preventDefault();
        allocForm.post('/timetable/allocations', {
            onSuccess: () => setAllocDialogOpen(false),
        });
    };

    const submitWorkload = (e: FormEvent) => {
        e.preventDefault();
        workloadForm.post('/timetable/workload-rules', {
            onSuccess: () => setWorkloadDialogOpen(false),
        });
    };

    const findCellAssignments = (classId: number, subjectId: number) =>
        assignments.filter((a) => a.school_class_id === classId && a.subject_id === subjectId);

    const selectedClassObj = classes.find((c) => String(c.id) === reqForm.data.school_class_id);
    const offeringsForSelectedClass = subjectOfferings.filter(
        (o) => !selectedClassObj || o.grade_level_id === selectedClassObj.grade_level_id,
    );

    return (
        <>
            <Head title={t('tt.nav.class_planning')} />
            <PageHeader
                title={t('tt.nav.class_planning')}
                description={
                    isAr
                        ? 'تحديد نصاب المواد الأسبوعي للفصول وإسناد المعلمين حسب الأقسام الأكاديمية قبل بناء الجدول'
                        : 'Configure weekly subject loads per class and allocate teachers by academic department before building schedules'
                }
                actions={
                    <div className="flex flex-wrap gap-2">
                        <Button variant="outline" onClick={() => setWorkloadDialogOpen(true)}>
                            <Sliders className="size-4" />
                            {isAr ? 'قواعد نصاب المعلمين' : 'Teacher Workload Rules'}
                        </Button>
                        {activeTab === 'subject-load' && (
                            <Button onClick={() => setReqDialogOpen(true)}>
                                <Plus className="size-4" />
                                {isAr ? 'إضافة متطلب مادة' : 'Add Subject Load'}
                            </Button>
                        )}
                    </div>
                }
            />

            <TimetableWorkspaceNav active="class-planning" />

            {/* Two-tab switcher inside Class Planning */}
            <div className="mb-4 flex flex-wrap items-center justify-between gap-3">
                <div className="inline-flex rounded-xl border bg-muted/40 p-1">
                    <button
                        type="button"
                        onClick={() => setActiveTab('subject-load')}
                        className={`inline-flex items-center gap-2 rounded-lg px-3.5 py-1.5 text-sm font-medium transition ${
                            activeTab === 'subject-load' ? 'bg-background shadow-xs' : 'text-muted-foreground hover:text-foreground'
                        }`}
                    >
                        <BookOpen className="size-4" />
                        {isAr ? 'أ. نصاب المواد للفصول' : 'Tab A: Subject Load'}
                    </button>
                    <button
                        type="button"
                        onClick={() => setActiveTab('teacher-allocation')}
                        className={`inline-flex items-center gap-2 rounded-lg px-3.5 py-1.5 text-sm font-medium transition ${
                            activeTab === 'teacher-allocation' ? 'bg-background shadow-xs' : 'text-muted-foreground hover:text-foreground'
                        }`}
                    >
                        <UserCheck className="size-4" />
                        {isAr ? 'ب. إسناد المعلمين بالأقسام' : 'Tab B: Teacher Allocation'}
                    </button>
                </div>

                {/* Filters */}
                <div className="flex flex-wrap gap-2">
                    <select
                        className="h-9 rounded-md border bg-background px-2.5 text-sm"
                        value={filters.branch_id ?? ''}
                        onChange={(e) => applyFilter({ branch_id: e.target.value })}
                    >
                        {branches.map((b) => (
                            <option key={b.id} value={b.id}>
                                {isAr ? b.name_ar : b.name_en}
                            </option>
                        ))}
                    </select>
                    <select
                        className="h-9 rounded-md border bg-background px-2.5 text-sm"
                        value={filters.academic_year_id ?? ''}
                        onChange={(e) => applyFilter({ academic_year_id: e.target.value })}
                    >
                        {academicYears.map((y) => (
                            <option key={y.id} value={y.id}>
                                {isAr ? y.name_ar : y.name_en}
                            </option>
                        ))}
                    </select>
                    <select
                        className="h-9 rounded-md border bg-background px-2.5 text-sm"
                        value={filters.grade_level_id ?? ''}
                        onChange={(e) => applyFilter({ grade_level_id: e.target.value || undefined })}
                    >
                        <option value="">{isAr ? 'جميع الصفوف' : 'All Grades'}</option>
                        {gradeLevels.map((g) => (
                            <option key={g.id} value={g.id}>
                                {isAr ? g.name_ar : g.name_en}
                            </option>
                        ))}
                    </select>
                    {activeTab === 'teacher-allocation' && (
                        <select
                            className="h-9 rounded-md border border-primary/40 bg-background px-2.5 text-sm font-medium"
                            value={filters.academic_department_id ?? ''}
                            onChange={(e) => applyFilter({ academic_department_id: e.target.value })}
                        >
                            {departments.map((d) => (
                                <option key={d.id} value={d.id}>
                                    {isAr ? d.name_ar : d.name_en}
                                </option>
                            ))}
                        </select>
                    )}
                </div>
            </div>

            {activeTab === 'subject-load' ? (
                <Card>
                    <CardHeader>
                        <CardTitle>{isAr ? 'متطلبات الحصص الأسبوعية لكل فصل' : 'Class Subject Weekly Requirements'}</CardTitle>
                        <CardDescription>
                            {isAr
                                ? 'يحدد عدد الحصص الأسبوعية المطلوبة لكل مادة في كل فصل للتحقق من اكتمال الجدول قبل النشر'
                                : 'Defines weekly periods required per subject per class so validation can guarantee 100% completeness'}
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <div className="overflow-x-auto rounded-lg border">
                            <table className="w-full text-sm">
                                <thead className="bg-muted/50 text-xs text-muted-foreground">
                                    <tr>
                                        <th className="px-3 py-2 text-start">{isAr ? 'الفصل' : 'Class'}</th>
                                        <th className="px-3 py-2 text-start">{isAr ? 'المادة' : 'Subject'}</th>
                                        <th className="px-3 py-2 text-center">{isAr ? 'حصص/أسبوع' : 'Weekly Periods'}</th>
                                        <th className="px-3 py-2 text-center">{isAr ? 'حد يومي' : 'Max / Day'}</th>
                                        <th className="px-3 py-2 text-start">{isAr ? 'نمط التدريس' : 'Delivery Mode'}</th>
                                        <th className="px-3 py-2 text-end">{isAr ? 'إجراء' : 'Action'}</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y">
                                    {requirements.length === 0 ? (
                                        <tr>
                                            <td colSpan={6} className="px-3 py-8 text-center text-muted-foreground">
                                                {isAr ? 'لا توجد متطلبات مواد مسجلة بعد.' : 'No class subject requirements configured yet.'}
                                            </td>
                                        </tr>
                                    ) : (
                                        requirements.map((r) => (
                                            <tr key={r.id}>
                                                <td className="px-3 py-2 font-medium">
                                                    {r.school_class ? (isAr ? r.school_class.name_ar : r.school_class.name_en) : '—'}
                                                </td>
                                                <td className="px-3 py-2">
                                                    {r.subject_offering?.subject
                                                        ? isAr
                                                            ? r.subject_offering.subject.name_ar
                                                            : r.subject_offering.subject.name_en
                                                        : '—'}
                                                </td>
                                                <td className="px-3 py-2 text-center font-semibold">{r.weekly_periods_required}</td>
                                                <td className="px-3 py-2 text-center">{r.max_periods_per_day ?? '—'}</td>
                                                <td className="px-3 py-2">
                                                    <Badge variant="outline">{deliveryModeLabel(r.delivery_mode, isAr)}</Badge>
                                                </td>
                                                <td className="px-3 py-2 text-end">
                                                    <Button
                                                        size="icon"
                                                        variant="ghost"
                                                        onClick={() => router.delete(`/timetable/requirements/${r.id}`)}
                                                    >
                                                        <Trash2 className="size-3.5 text-destructive" />
                                                    </Button>
                                                </td>
                                            </tr>
                                        ))
                                    )}
                                </tbody>
                            </table>
                        </div>
                    </CardContent>
                </Card>
            ) : (
                <div className="space-y-4">
                    {!canManageSelectedDept && (
                        <div className="rounded-lg border border-amber-300 bg-amber-50 px-4 py-2.5 text-sm text-amber-900 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-200">
                            {isAr
                                ? 'عرض للقراءة فقط: يمكنك تعديل إسناد المعلمين للقسم الأكاديمي الذي ترأسه فقط.'
                                : 'Read-only view: you can only modify teacher allocations for your own managed academic department.'}
                        </div>
                    )}

                    {classesByGrade.length === 0 || departmentSubjects.length === 0 ? (
                        <Card>
                            <CardContent className="py-10 text-center text-sm text-muted-foreground">
                                {isAr
                                    ? 'اختر قسماً أكاديمياً يحتوي على مواد وفصول نشطة لبدء إسناد المعلمين.'
                                    : 'Select an academic department with active subjects and classes to allocate teachers.'}
                            </CardContent>
                        </Card>
                    ) : (
                        classesByGrade.map(([gradeId, group]) => (
                            <Card key={gradeId}>
                                <CardHeader className="pb-3">
                                    <div className="flex items-center justify-between">
                                        <CardTitle className="flex items-center gap-2 text-base">
                                            <Users className="size-4 text-primary" />
                                            {group.gradeName}
                                            <Badge variant="secondary">
                                                {group.items.length} {isAr ? 'فصل' : 'classes'}
                                            </Badge>
                                        </CardTitle>
                                    </div>
                                </CardHeader>
                                <CardContent>
                                    <div className="overflow-x-auto rounded-lg border">
                                        <table className="w-full text-sm">
                                            <thead className="bg-muted/50 text-xs text-muted-foreground">
                                                <tr>
                                                    <th className="min-w-[160px] px-3 py-2 text-start">{isAr ? 'الفصل' : 'Class'}</th>
                                                    {departmentSubjects.map((s) => (
                                                        <th key={s.id} className="min-w-[170px] px-3 py-2 text-center">
                                                            {isAr ? s.name_ar : s.name_en}
                                                        </th>
                                                    ))}
                                                </tr>
                                            </thead>
                                            <tbody className="divide-y">
                                                {group.items.map((cls) => (
                                                    <tr key={cls.id}>
                                                        <td className="px-3 py-2.5 font-medium">
                                                            <div>{isAr ? cls.name_ar : cls.name_en}</div>
                                                            <div className="text-xs text-muted-foreground">{cls.code}</div>
                                                        </td>
                                                        {departmentSubjects.map((subj) => {
                                                            const cellAllocs = findCellAssignments(cls.id, subj.id);
                                                            return (
                                                                <td key={subj.id} className="p-2 text-center">
                                                                    {cellAllocs.length > 0 ? (
                                                                        <div className="space-y-1">
                                                                            {cellAllocs.map((a) => (
                                                                                <div
                                                                                    key={a.id}
                                                                                    className="flex items-center justify-between gap-1 rounded-lg border bg-primary/5 px-2.5 py-1.5 text-xs"
                                                                                >
                                                                                    <span className="truncate font-medium">
                                                                                        {isAr
                                                                                            ? a.teacher_profile?.staff_profile?.full_name_ar
                                                                                            : a.teacher_profile?.staff_profile?.full_name_en}
                                                                                    </span>
                                                                                    {canManageSelectedDept && (
                                                                                        <button
                                                                                            type="button"
                                                                                            onClick={() => router.delete(`/timetable/allocations/${a.id}`)}
                                                                                            className="text-muted-foreground hover:text-destructive"
                                                                                            title={isAr ? 'إزالة' : 'Remove'}
                                                                                        >
                                                                                            <Trash2 className="size-3.5" />
                                                                                        </button>
                                                                                    )}
                                                                                </div>
                                                                            ))}
                                                                        </div>
                                                                    ) : (
                                                                        <button
                                                                            type="button"
                                                                            disabled={!canManageSelectedDept}
                                                                            onClick={() => openAssignCell(cls, subj)}
                                                                            className="w-full rounded-lg border border-dashed border-muted-foreground/40 px-3 py-2.5 text-xs font-medium text-muted-foreground transition hover:border-primary hover:bg-primary/5 hover:text-primary disabled:cursor-not-allowed disabled:opacity-40"
                                                                        >
                                                                            {t('tt.assign_plus')}
                                                                        </button>
                                                                    )}
                                                                </td>
                                                            );
                                                        })}
                                                    </tr>
                                                ))}
                                            </tbody>
                                        </table>
                                    </div>
                                </CardContent>
                            </Card>
                        ))
                    )}
                </div>
            )}

            {/* Add Subject Requirement Dialog */}
            <FormDialog
                open={reqDialogOpen}
                onOpenChange={setReqDialogOpen}
                title={isAr ? 'إضافة متطلب مادة للفصل' : 'Add Class Subject Requirement'}
                onSubmit={submitRequirement}
                processing={reqForm.processing}
            >
                <FormField label={isAr ? 'الفصل' : 'Academic Class'} required>
                    <select
                        className="h-9 w-full rounded-md border bg-background px-2.5 text-sm"
                        value={reqForm.data.school_class_id}
                        onChange={(e) => reqForm.setData('school_class_id', e.target.value)}
                    >
                        {classes.map((c) => (
                            <option key={c.id} value={c.id}>
                                {isAr ? c.name_ar : c.name_en}
                            </option>
                        ))}
                    </select>
                </FormField>
                <FormField label={isAr ? 'المادة (من عروض الصف)' : 'Subject Offering'} required>
                    <select
                        className="h-9 w-full rounded-md border bg-background px-2.5 text-sm"
                        value={reqForm.data.subject_offering_id}
                        onChange={(e) => reqForm.setData('subject_offering_id', e.target.value)}
                    >
                        <option value="">{isAr ? 'اختر المادة...' : 'Select subject...'}</option>
                        {offeringsForSelectedClass.map((o) => (
                            <option key={o.id} value={o.id}>
                                {o.subject ? (isAr ? o.subject.name_ar : o.subject.name_en) : `#${o.id}`}
                            </option>
                        ))}
                    </select>
                </FormField>
                <div className="grid gap-3 sm:grid-cols-2">
                    <FormField label={isAr ? 'الحصص الأسبوعية المطلوبة' : 'Weekly Periods Required'} required>
                        <Input
                            type="number"
                            min={1}
                            max={25}
                            value={reqForm.data.weekly_periods_required}
                            onChange={(e) => reqForm.setData('weekly_periods_required', Number(e.target.value))}
                        />
                    </FormField>
                    <FormField label={isAr ? 'الحد الأقصى يومياً' : 'Max Periods / Day'}>
                        <Input
                            type="number"
                            min={1}
                            max={10}
                            value={reqForm.data.max_periods_per_day}
                            onChange={(e) => reqForm.setData('max_periods_per_day', Number(e.target.value))}
                        />
                    </FormField>
                </div>
                <div className="grid gap-3 sm:grid-cols-2">
                    <FormField label={isAr ? 'نمط التدريس' : 'Delivery Mode'}>
                        <select
                            className="h-9 w-full rounded-md border bg-background px-2.5 text-sm"
                            value={reqForm.data.delivery_mode}
                            onChange={(e) => reqForm.setData('delivery_mode', e.target.value)}
                        >
                            {deliveryModes.map((m) => (
                                <option key={m} value={m}>
                                    {deliveryModeLabel(m, isAr)}
                                </option>
                            ))}
                        </select>
                    </FormField>
                    <FormField label={isAr ? 'نوع القاعة المطلوبة (اختياري)' : 'Required Classroom Type'}>
                        <select
                            className="h-9 w-full rounded-md border bg-background px-2.5 text-sm"
                            value={reqForm.data.required_classroom_type}
                            onChange={(e) => reqForm.setData('required_classroom_type', e.target.value)}
                        >
                            <option value="">{isAr ? 'قاعة الفصل الافتراضية' : 'Default Class Room'}</option>
                            {classroomTypes.map((ct) => (
                                <option key={ct} value={ct}>
                                    {classroomTypeLabel(ct, isAr)}
                                </option>
                            ))}
                        </select>
                    </FormField>
                </div>
            </FormDialog>

            {/* 3-Step Department Teacher Allocation Dialog */}
            <FormDialog
                open={allocDialogOpen}
                onOpenChange={setAllocDialogOpen}
                title={
                    allocTargetClass
                        ? `${isAr ? 'إسناد معلم —' : 'Allocate Teacher —'} ${isAr ? allocTargetClass.name_ar : allocTargetClass.name_en}`
                        : isAr
                          ? 'إسناد معلم'
                          : 'Allocate Teacher'
                }
                onSubmit={submitAllocation}
                processing={allocForm.processing}
            >
                <FormField label={isAr ? '1. اختر المادة (حسب القسم)' : '1. Select Subject (Department)'} required>
                    <select
                        className="h-9 w-full rounded-md border bg-background px-2.5 text-sm"
                        value={allocForm.data.subject_id}
                        onChange={(e) => allocForm.setData({ ...allocForm.data, subject_id: e.target.value, teacher_profile_id: '' })}
                    >
                        <option value="">{isAr ? 'اختر المادة...' : 'Select subject...'}</option>
                        {departmentSubjects.map((s) => (
                            <option key={s.id} value={s.id}>
                                {isAr ? s.name_ar : s.name_en}
                            </option>
                        ))}
                    </select>
                </FormField>
                <FormField label={isAr ? '2. اختر المعلم المؤهل من القسم' : '2. Select Qualified Department Teacher'} required>
                    <select
                        className="h-9 w-full rounded-md border bg-background px-2.5 text-sm"
                        value={allocForm.data.teacher_profile_id}
                        onChange={(e) => allocForm.setData('teacher_profile_id', e.target.value)}
                    >
                        <option value="">{isAr ? 'اختر المعلم...' : 'Select teacher...'}</option>
                        {filteredTeachersForAlloc.map((tp) => (
                            <option key={tp.id} value={tp.id}>
                                {isAr ? tp.name_ar : tp.name_en} {tp.teacher_code ? `(${tp.teacher_code})` : ''}
                            </option>
                        ))}
                    </select>
                </FormField>
                <div className="grid gap-3 sm:grid-cols-2">
                    <FormField label={isAr ? 'دور الإسناد' : 'Role'}>
                        <select
                            className="h-9 w-full rounded-md border bg-background px-2.5 text-sm"
                            value={allocForm.data.assignment_role}
                            onChange={(e) => allocForm.setData('assignment_role', e.target.value)}
                        >
                            {assignmentRoles.map((r) => (
                                <option key={r} value={r}>
                                    {assignmentRoleLabel(r, isAr)}
                                </option>
                            ))}
                        </select>
                    </FormField>
                    <FormField label={isAr ? 'ساري من تاريخ' : 'Effective From'} required>
                        <Input type="date" value={allocForm.data.effective_from} onChange={(e) => allocForm.setData('effective_from', e.target.value)} />
                    </FormField>
                </div>
            </FormDialog>

            {/* Teacher Workload Rules Dialog */}
            <FormDialog
                open={workloadDialogOpen}
                onOpenChange={setWorkloadDialogOpen}
                title={isAr ? 'ضبط قواعد النصاب التدريسي للمعلم' : 'Configure Teacher Workload Rule'}
                onSubmit={submitWorkload}
                processing={workloadForm.processing}
            >
                <FormField label={isAr ? 'المعلم' : 'Teacher'} required>
                    <select
                        className="h-9 w-full rounded-md border bg-background px-2.5 text-sm"
                        value={workloadForm.data.teacher_profile_id}
                        onChange={(e) => workloadForm.setData('teacher_profile_id', e.target.value)}
                    >
                        {teachers.map((tp) => (
                            <option key={tp.id} value={tp.id}>
                                {isAr ? tp.name_ar : tp.name_en}
                            </option>
                        ))}
                    </select>
                </FormField>
                <div className="grid gap-3 sm:grid-cols-3">
                    <FormField label={isAr ? 'حد يومي' : 'Max / Day'} required>
                        <Input type="number" min={1} value={workloadForm.data.max_periods_per_day} onChange={(e) => workloadForm.setData('max_periods_per_day', Number(e.target.value))} />
                    </FormField>
                    <FormField label={isAr ? 'حد أسبوعي' : 'Max / Week'} required>
                        <Input type="number" min={1} value={workloadForm.data.max_periods_per_week} onChange={(e) => workloadForm.setData('max_periods_per_week', Number(e.target.value))} />
                    </FormField>
                    <FormField label={isAr ? 'حصص متتالية' : 'Max Consec.'} required>
                        <Input type="number" min={1} value={workloadForm.data.max_consecutive_periods} onChange={(e) => workloadForm.setData('max_consecutive_periods', Number(e.target.value))} />
                    </FormField>
                </div>
            </FormDialog>
        </>
    );
}
