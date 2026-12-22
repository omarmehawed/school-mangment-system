import { Head, router, useForm } from '@inertiajs/react';
import { Archive, Plus, Sliders } from 'lucide-react';
import type { FormEvent } from 'react';
import { useMemo, useState } from 'react';
import { ConfirmDialog } from '@/components/feedback/confirm-dialog';
import { FormDialog } from '@/components/forms/form-dialog';
import { FormField } from '@/components/forms/form-field';
import { PageHeader } from '@/components/shared/page-header';
import { TimetableSubNav } from '@/components/timetable/timetable-sub-nav';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useResourceDialog } from '@/hooks/use-resource-dialog';
import { useLocale } from '@/lib/i18n';

type StaffSummary = { first_name_en: string | null; last_name_en: string | null; first_name_ar: string | null; last_name_ar: string | null };
type TeacherOpt = { id: number; staff_profile?: StaffSummary | null };
type TeacherLoad = { teacher_profile_id: number; assigned_weekly_periods: number; max_weekly_periods: number };
type MatrixClass = {
    id: number;
    name_en: string;
    name_ar: string;
    code: string;
    branch_id: number;
    academic_year_id: number;
    grade_level_id: number;
    grade_level?: { id: number; name_en: string; name_ar: string } | null;
};
type MatrixOffering = {
    id: number;
    academic_year_id: number;
    branch_id: number;
    grade_level_id: number;
    subject_id: number;
    subject?: { id: number; name_en: string; name_ar: string; code: string } | null;
};
type MatrixCell = {
    requirement_id: number;
    school_class_id: number;
    subject_offering_id: number;
    subject_id: number | null;
    weekly_periods_required: number;
    assignment_id: number | null;
    teacher_profile_id: number | null;
    assignment_role: string;
    teachers_count: number;
};

type AssignmentRow = {
    id: number;
    assignment_role: string;
    status: string;
    weekly_periods: number | null;
    effective_from: string;
    teacher_profile?: TeacherOpt | null;
    school_class?: { name_en: string; name_ar: string } | null;
    subject?: { name_en: string; name_ar: string } | null;
};

type Props = {
    assignments: { data: AssignmentRow[]; total: number };
    teachers: TeacherOpt[];
    teacherLoads: TeacherLoad[];
    matrixClasses: MatrixClass[];
    matrixOfferings: MatrixOffering[];
    matrixCells: MatrixCell[];
    assignmentRoles: string[];
};

export default function TeachingAssignmentsPage({
    assignments,
    teachers,
    teacherLoads,
    matrixClasses,
    matrixOfferings,
    matrixCells,
    assignmentRoles,
}: Props) {
    const { locale, t, enumLabel, formatDate, formatNumber } = useLocale();
    const cellDialog = useResourceDialog<{ schoolClass: MatrixClass; offering: MatrixOffering; existing?: MatrixCell }>();
    const [workloadOpen, setWorkloadOpen] = useState(false);
    const [archiving, setArchiving] = useState<AssignmentRow | null>(null);
    const [gradeFilter, setGradeFilter] = useState<string>('');
    const [subjectFilter, setSubjectFilter] = useState<string>('');

    const cellForm = useForm({
        school_class_id: '',
        subject_offering_id: '',
        weekly_periods_required: 4,
        teacher_profile_id: '',
        assignment_role: 'primary',
    });

    const workloadForm = useForm({
        teacher_profile_id: String(teachers[0]?.id ?? ''),
        max_periods_per_day: 6,
        max_periods_per_week: 24,
        max_consecutive_periods: 3,
        min_break_minutes: 0,
        min_branch_travel_minutes: 30,
    });

    useBreadcrumbs([
        { title: t('navigation.groups.timetable'), href: '/timetable/views' },
        { title: t('tt.matrix.title'), href: '/timetable/assignments' },
    ]);

    const teacherName = (tp?: TeacherOpt | null): string => {
        const s = tp?.staff_profile;
        if (!s) return '—';
        const ar = `${s.first_name_ar ?? ''} ${s.last_name_ar ?? ''}`.trim();
        const en = `${s.first_name_en ?? ''} ${s.last_name_en ?? ''}`.trim();
        return locale === 'ar' ? ar || en : en || ar;
    };

    const teacherById = useMemo(() => {
        const map = new Map<number, TeacherOpt>();
        teachers.forEach((tp) => map.set(tp.id, tp));
        return map;
    }, [teachers]);

    const loadByTeacher = useMemo(() => {
        const map = new Map<number, TeacherLoad>();
        teacherLoads.forEach((l) => map.set(l.teacher_profile_id, l));
        return map;
    }, [teacherLoads]);

    const grades = useMemo(() => {
        const seen = new Map<number, { id: number; name_en: string; name_ar: string }>();
        matrixClasses.forEach((c) => {
            if (c.grade_level && !seen.has(c.grade_level.id)) {
                seen.set(c.grade_level.id, c.grade_level);
            }
        });
        return Array.from(seen.values());
    }, [matrixClasses]);

    const subjects = useMemo(() => {
        const seen = new Map<number, { id: number; name_en: string; name_ar: string }>();
        matrixOfferings.forEach((o) => {
            if (o.subject && !seen.has(o.subject.id)) {
                seen.set(o.subject.id, o.subject);
            }
        });
        return Array.from(seen.values());
    }, [matrixOfferings]);

    const filteredClasses = useMemo(
        () => matrixClasses.filter((c) => !gradeFilter || String(c.grade_level_id) === gradeFilter),
        [matrixClasses, gradeFilter],
    );

    const filteredSubjects = useMemo(
        () => subjects.filter((s) => !subjectFilter || String(s.id) === subjectFilter),
        [subjects, subjectFilter],
    );

    const openCellEditor = (schoolClass: MatrixClass, offering: MatrixOffering, existing?: MatrixCell) => {
        cellForm.setData({
            school_class_id: String(schoolClass.id),
            subject_offering_id: String(offering.id),
            weekly_periods_required: existing?.weekly_periods_required ?? 4,
            teacher_profile_id: existing?.teacher_profile_id ? String(existing.teacher_profile_id) : String(teachers[0]?.id ?? ''),
            assignment_role: existing?.assignment_role ?? 'primary',
        });
        cellDialog.openEdit({ schoolClass, offering, existing });
    };

    const submitCell = (e: FormEvent) => {
        e.preventDefault();
        cellForm.post('/timetable/assignments/matrix-cell', {
            onSuccess: () => cellDialog.close(),
        });
    };

    const submitWorkload = (e: FormEvent) => {
        e.preventDefault();
        workloadForm.post('/timetable/workload-rules', {
            onSuccess: () => setWorkloadOpen(false),
        });
    };

    return (
        <>
            <Head title={t('tt.matrix.title')} />
            <PageHeader
                title={t('tt.matrix.title')}
                description={t('tt.matrix.description')}
                actions={
                    <Button type="button" variant="outline" onClick={() => setWorkloadOpen(true)}>
                        <Sliders className="me-1.5 h-4 w-4" />
                        {t('tt.assignments.workload_rule')}
                    </Button>
                }
            />
            <TimetableSubNav group="assignments" />

            {/* Live Teacher Workloads Summary Strip */}
            {teachers.length > 0 && (
                <Card className="mb-4">
                    <CardHeader className="pb-2">
                        <CardTitle className="text-sm">{t('tt.matrix.workload_summary')}</CardTitle>
                    </CardHeader>
                    <CardContent className="flex flex-wrap gap-2">
                        {teachers.slice(0, 16).map((tp) => {
                            const load = loadByTeacher.get(tp.id);
                            const assigned = load?.assigned_weekly_periods ?? 0;
                            const max = load?.max_weekly_periods ?? 24;
                            const over = assigned > max;
                            return (
                                <Badge key={tp.id} variant={over ? 'destructive' : 'secondary'} className="gap-1.5 py-1">
                                    <span>{teacherName(tp)}</span>
                                    <span className="font-mono text-[11px]">
                                        {formatNumber(assigned)}/{formatNumber(max)}
                                    </span>
                                </Badge>
                            );
                        })}
                    </CardContent>
                </Card>
            )}

            {/* Matrix Filters */}
            <div className="mb-3 flex flex-wrap items-center gap-3">
                <select className="h-9 rounded-md border bg-background px-3 text-sm" value={gradeFilter} onChange={(e) => setGradeFilter(e.target.value)}>
                    <option value="">{t('tt.matrix.filter_grade')}</option>
                    {grades.map((g) => (
                        <option key={g.id} value={g.id}>
                            {locale === 'ar' ? g.name_ar : g.name_en}
                        </option>
                    ))}
                </select>
                <select className="h-9 rounded-md border bg-background px-3 text-sm" value={subjectFilter} onChange={(e) => setSubjectFilter(e.target.value)}>
                    <option value="">{t('tt.matrix.filter_subject')}</option>
                    {subjects.map((s) => (
                        <option key={s.id} value={s.id}>
                            {locale === 'ar' ? s.name_ar : s.name_en}
                        </option>
                    ))}
                </select>
            </div>

            {/* Unified Class x Subject Assignment Matrix */}
            <Card className="mb-4">
                <CardContent className="overflow-x-auto pt-4">
                    {filteredClasses.length === 0 || filteredSubjects.length === 0 ? (
                        <p className="py-6 text-center text-sm text-muted-foreground">{t('common.no_data')}</p>
                    ) : (
                        <table className="w-full border-collapse text-xs">
                            <thead>
                                <tr className="border-b bg-muted/40">
                                    <th className="p-2 text-start">{t('tt.builder.select_class')}</th>
                                    {filteredSubjects.map((s) => (
                                        <th key={s.id} className="p-2 text-start">
                                            {locale === 'ar' ? s.name_ar : s.name_en}
                                        </th>
                                    ))}
                                </tr>
                            </thead>
                            <tbody>
                                {filteredClasses.map((cls) => (
                                    <tr key={cls.id} className="border-b">
                                        <td className="p-2 font-medium whitespace-nowrap">
                                            {locale === 'ar' ? cls.name_ar : cls.name_en} ({cls.code})
                                        </td>
                                        {filteredSubjects.map((subj) => {
                                            const offering = matrixOfferings.find(
                                                (o) =>
                                                    o.subject_id === subj.id &&
                                                    o.grade_level_id === cls.grade_level_id &&
                                                    o.branch_id === cls.branch_id &&
                                                    o.academic_year_id === cls.academic_year_id,
                                            );
                                            if (!offering) {
                                                return (
                                                    <td key={subj.id} className="p-2 text-center text-muted-foreground">
                                                        —
                                                    </td>
                                                );
                                            }
                                            const cell = matrixCells.find(
                                                (c) => c.school_class_id === cls.id && c.subject_offering_id === offering.id,
                                            );
                                            const assignedTeacher = cell?.teacher_profile_id ? teacherById.get(cell.teacher_profile_id) : null;

                                            return (
                                                <td key={subj.id} className="min-w-[140px] p-1.5">
                                                    <button
                                                        type="button"
                                                        onClick={() => openCellEditor(cls, offering, cell)}
                                                        className={`w-full rounded border p-2 text-start transition-colors hover:border-primary ${
                                                            assignedTeacher ? 'bg-card' : 'border-dashed bg-muted/20'
                                                        }`}
                                                    >
                                                        {assignedTeacher ? (
                                                            <>
                                                                <div className="truncate font-medium">{teacherName(assignedTeacher)}</div>
                                                                <div className="mt-0.5 text-[11px] text-muted-foreground">
                                                                    {formatNumber(cell?.weekly_periods_required ?? 0)} / {t('tt.requirements.weekly_periods')}
                                                                </div>
                                                            </>
                                                        ) : (
                                                            <div className="flex items-center gap-1 text-muted-foreground">
                                                                <Plus className="h-3 w-3" />
                                                                <span>{t('tt.matrix.unassigned')}</span>
                                                            </div>
                                                        )}
                                                    </button>
                                                </td>
                                            );
                                        })}
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    )}
                </CardContent>
            </Card>

            {/* Active Assignments List */}
            <Card>
                <CardHeader>
                    <CardTitle>
                        {t('navigation.tt_assignments')} ({formatNumber(assignments.total)})
                    </CardTitle>
                </CardHeader>
                <CardContent className="space-y-2 text-sm">
                    {assignments.data.length === 0 ? (
                        <p className="text-muted-foreground">{t('common.no_data')}</p>
                    ) : (
                        assignments.data.map((a) => (
                            <div key={a.id} className="flex flex-wrap items-center justify-between gap-2 rounded border p-3">
                                <div className="space-y-1">
                                    <div className="flex flex-wrap items-center gap-2 font-medium">
                                        <span>{teacherName(a.teacher_profile)}</span>
                                        <Badge variant="outline">{enumLabel('assignment_role', a.assignment_role)}</Badge>
                                        <Badge variant="secondary">{a.status}</Badge>
                                    </div>
                                    <div className="text-xs text-muted-foreground">
                                        {a.school_class ? (locale === 'ar' ? a.school_class.name_ar : a.school_class.name_en) : '—'} ·{' '}
                                        {a.subject ? (locale === 'ar' ? a.subject.name_ar : a.subject.name_en) : '—'} ·{' '}
                                        {formatDate(a.effective_from)}
                                    </div>
                                </div>
                                {a.status === 'active' && (
                                    <Button type="button" size="sm" variant="ghost" onClick={() => setArchiving(a)}>
                                        <Archive className="h-4 w-4" />
                                    </Button>
                                )}
                            </div>
                        ))
                    )}
                </CardContent>
            </Card>

            <FormDialog
                open={cellDialog.isOpen}
                onOpenChange={cellDialog.setOpen}
                title={t('tt.matrix.edit_cell')}
                submitLabel={t('actions.save')}
                processing={cellForm.processing}
                isDirty={cellForm.isDirty}
                onSubmit={submitCell}
            >
                <FormField label={t('tt.requirements.weekly_periods')} required error={cellForm.errors.weekly_periods_required}>
                    <Input
                        type="number"
                        min={1}
                        max={20}
                        value={cellForm.data.weekly_periods_required}
                        onChange={(e) => cellForm.setData('weekly_periods_required', Number(e.target.value))}
                        required
                    />
                </FormField>
                <FormField label={t('tt.builder.teachers')} error={cellForm.errors.teacher_profile_id}>
                    <select
                        className="h-9 w-full rounded-md border bg-background px-3 text-sm"
                        value={cellForm.data.teacher_profile_id}
                        onChange={(e) => cellForm.setData('teacher_profile_id', e.target.value)}
                    >
                        <option value="">—</option>
                        {teachers.map((tp) => {
                            const load = loadByTeacher.get(tp.id);
                            return (
                                <option key={tp.id} value={tp.id}>
                                    {teacherName(tp)} ({load?.assigned_weekly_periods ?? 0}/{load?.max_weekly_periods ?? 24})
                                </option>
                            );
                        })}
                    </select>
                </FormField>
                <FormField label={t('tt.assignments.role')} error={cellForm.errors.assignment_role}>
                    <select
                        className="h-9 w-full rounded-md border bg-background px-3 text-sm"
                        value={cellForm.data.assignment_role}
                        onChange={(e) => cellForm.setData('assignment_role', e.target.value)}
                    >
                        {assignmentRoles.map((role) => (
                            <option key={role} value={role}>
                                {enumLabel('assignment_role', role)}
                            </option>
                        ))}
                    </select>
                </FormField>
            </FormDialog>

            <FormDialog
                open={workloadOpen}
                onOpenChange={setWorkloadOpen}
                title={t('tt.assignments.workload_rule')}
                submitLabel={t('actions.save')}
                processing={workloadForm.processing}
                isDirty={workloadForm.isDirty}
                onSubmit={submitWorkload}
            >
                <FormField label={t('tt.builder.teachers')} required error={workloadForm.errors.teacher_profile_id}>
                    <select
                        className="h-9 w-full rounded-md border bg-background px-3 text-sm"
                        value={workloadForm.data.teacher_profile_id}
                        onChange={(e) => workloadForm.setData('teacher_profile_id', e.target.value)}
                    >
                        {teachers.map((tp) => (
                            <option key={tp.id} value={tp.id}>
                                {teacherName(tp)}
                            </option>
                        ))}
                    </select>
                </FormField>
                <div className="grid gap-3 sm:grid-cols-2">
                    <FormField label={t('tt.settings.max_day')} required error={workloadForm.errors.max_periods_per_day}>
                        <Input type="number" min={1} max={14} value={workloadForm.data.max_periods_per_day} onChange={(e) => workloadForm.setData('max_periods_per_day', Number(e.target.value))} />
                    </FormField>
                    <FormField label={t('tt.settings.max_week')} required error={workloadForm.errors.max_periods_per_week}>
                        <Input type="number" min={1} max={60} value={workloadForm.data.max_periods_per_week} onChange={(e) => workloadForm.setData('max_periods_per_week', Number(e.target.value))} />
                    </FormField>
                    <FormField label={t('tt.settings.max_consec')} required error={workloadForm.errors.max_consecutive_periods}>
                        <Input type="number" min={1} max={10} value={workloadForm.data.max_consecutive_periods} onChange={(e) => workloadForm.setData('max_consecutive_periods', Number(e.target.value))} />
                    </FormField>
                    <FormField label={t('tt.settings.travel_min')} required error={workloadForm.errors.min_branch_travel_minutes}>
                        <Input type="number" min={0} max={180} value={workloadForm.data.min_branch_travel_minutes} onChange={(e) => workloadForm.setData('min_branch_travel_minutes', Number(e.target.value))} />
                    </FormField>
                </div>
            </FormDialog>

            <ConfirmDialog
                open={archiving !== null}
                onOpenChange={(open) => !open && setArchiving(null)}
                title={t('actions.archive')}
                description={archiving ? teacherName(archiving.teacher_profile) : ''}
                onConfirm={() => {
                    if (!archiving) return;
                    router.patch(`/timetable/assignments/${archiving.id}/archive`, {}, { onSuccess: () => setArchiving(null) });
                }}
            />
        </>
    );
}
