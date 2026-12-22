import { Head, Link, router, useForm } from '@inertiajs/react';
import { BookOpen, CheckCircle2, ClipboardList, FileBarChart, Plus, Trash2, UserCheck, Users } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { LtrText } from '@/components/shared/ltr-text';
import { PageHeader } from '@/components/shared/page-header';
import { StatCard } from '@/components/shared/stat-card';
import { StatusBadge } from '@/components/shared/status-badge';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';

type Props = {
    department: any;
    eligibleHeads: any[];
    otherTeachers: any[];
    academicYears: Array<{ id: number; code: string; name_en: string; name_ar: string; is_current: boolean }>;
    selectedYearId: string;
    reports: {
        teachers_count: number;
        subjects_count: number;
        teaching_assignments_count: number;
        curricula_count: number;
        teaching_plans_count: number;
        responsibilities_total: number;
        responsibilities_completed: number;
        responsibilities_pending: number;
        responsibilities_overdue: number;
    };
};

export default function AcademicDepartmentShow({ department, eligibleHeads, otherTeachers, academicYears, selectedYearId, reports }: Props) {
    const { locale, t, localized, formatDate, formatNumber } = useLocale();
    const isAr = locale === 'ar';
    const [tab, setTab] = useState<'overview' | 'head' | 'teachers' | 'subjects' | 'responsibilities' | 'reports'>('overview');
    const [respSearch, setRespSearch] = useState('');
    const [respStatusFilter, setRespStatusFilter] = useState('');

    const headForm = useForm({
        teacher_profile_id: String(eligibleHeads[0]?.id ?? ''),
        started_at: new Date().toISOString().slice(0, 10),
        notes: '',
    });

    const addTeacherForm = useForm({
        teacher_profile_id: String(otherTeachers[0]?.id ?? ''),
    });

    const respForm = useForm({
        title: '',
        description: '',
        assigned_teacher_id: '',
        due_date: '',
        priority: 'normal',
        notes: '',
    });

    useBreadcrumbs([
        { title: t('navigation.academic_structure'), href: '/academic' },
        { title: t('navigation.academic_departments'), href: '/academic/departments' },
        { title: localized(department), href: `/academic/departments/${department.id}` },
    ]);

    const teacherFullName = (tp: any): string => {
        const sp = tp?.staff_profile;
        if (!sp) return '—';
        return `${sp.first_name ?? sp.first_name_en ?? ''} ${sp.last_name ?? sp.last_name_en ?? ''}`.trim() || sp.employee_number;
    };

    const submitHead = (e: FormEvent) => {
        e.preventDefault();
        headForm.post(`/academic/departments/${department.id}/head`, { onSuccess: () => headForm.reset('notes') });
    };

    const submitAddTeacher = (e: FormEvent) => {
        e.preventDefault();
        addTeacherForm.post(`/academic/departments/${department.id}/teachers`);
    };

    const submitResp = (e: FormEvent) => {
        e.preventDefault();
        respForm.post(`/academic/departments/${department.id}/responsibilities`, { onSuccess: () => respForm.reset() });
    };

    const filteredResps = (department.responsibilities ?? []).filter((r: any) => {
        if (respStatusFilter && r.status !== respStatusFilter) return false;
        if (respSearch && !String(r.title).toLowerCase().includes(respSearch.toLowerCase())) return false;
        return true;
    });

    return (
        <>
            <Head title={`${localized(department)} — ${t('navigation.academic_departments')}`} />
            <PageHeader
                title={localized(department)}
                description={`${department.code} • ${department.description || (isAr ? 'وحدة أكاديمية متكاملة' : 'Academic Department')}`}
                actions={
                    <select
                        value={selectedYearId}
                        onChange={(e) => router.get(`/academic/departments/${department.id}`, { academic_year_id: e.target.value })}
                        className="h-9 rounded-md border bg-background px-3 text-sm"
                    >
                        {academicYears.map((y) => <option key={y.id} value={y.id}>{localized(y)}</option>)}
                    </select>
                }
            />

            {/* 6 Tabs */}
            <div className="mb-5 flex flex-wrap gap-2">
                {([
                    ['overview', isAr ? '1. نظرة عامة' : '1. Overview'],
                    ['head', isAr ? '2. رئيس القسم' : '2. Department Head'],
                    ['teachers', isAr ? `3. المعلمون (${reports.teachers_count})` : `3. Teachers (${reports.teachers_count})`],
                    ['subjects', isAr ? `4. المواد (${reports.subjects_count})` : `4. Subjects (${reports.subjects_count})`],
                    ['responsibilities', isAr ? `5. المهام (${reports.responsibilities_total})` : `5. Responsibilities (${reports.responsibilities_total})`],
                    ['reports', isAr ? '6. التقارير' : '6. Reports'],
                ] as const).map(([key, label]) => (
                    <Button key={key} size="sm" variant={tab === key ? 'default' : 'outline'} onClick={() => setTab(key)}>
                        {label}
                    </Button>
                ))}
            </div>

            {tab === 'overview' && (
                <div className="space-y-4">
                    <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                        <StatCard label={isAr ? 'المعلمون' : 'Assigned Teachers'} value={formatNumber(reports.teachers_count)} icon={Users} />
                        <StatCard label={isAr ? 'المواد الدراسية' : 'Subjects'} value={formatNumber(reports.subjects_count)} icon={BookOpen} />
                        <StatCard label={isAr ? 'المهام النشطة' : 'Active Responsibilities'} value={formatNumber(reports.responsibilities_pending)} icon={ClipboardList} />
                        <StatCard label={isAr ? 'المهام المكتملة' : 'Completed Tasks'} value={formatNumber(reports.responsibilities_completed)} icon={CheckCircle2} />
                    </div>
                    <Card>
                        <CardHeader><CardTitle className="text-base">{isAr ? 'رئيس القسم الحالي' : 'Current Department Head'}</CardTitle></CardHeader>
                        <CardContent className="text-sm">
                            {department.active_head ? (
                                <div className="flex flex-wrap items-center justify-between gap-2">
                                    <div>
                                        <div className="font-semibold">{teacherFullName(department.active_head.teacher_profile)}</div>
                                        <div className="text-xs text-muted-foreground">
                                            {isAr ? 'تاريخ التعيين:' : 'Appointed:'} {formatDate(department.active_head.started_at)}
                                        </div>
                                    </div>
                                    <Button size="sm" variant="outline" onClick={() => setTab('head')}>
                                        {isAr ? 'إدارة رئيس القسم' : 'Manage Head'}
                                    </Button>
                                </div>
                            ) : (
                                <div className="flex items-center justify-between">
                                    <span className="text-amber-600">{isAr ? 'لم يتم تعيين رئيس قسم بعد.' : 'No Department Head assigned yet.'}</span>
                                    <Button size="sm" onClick={() => setTab('head')}>{isAr ? 'تعيين رئيس قسم' : 'Assign Head'}</Button>
                                </div>
                            )}
                        </CardContent>
                    </Card>
                </div>
            )}

            {tab === 'head' && (
                <div className="grid gap-5 lg:grid-cols-2">
                    <Card>
                        <CardHeader><CardTitle className="text-base">{isAr ? 'تعيين / تغيير رئيس القسم' : 'Assign or Change Department Head'}</CardTitle></CardHeader>
                        <CardContent>
                            {eligibleHeads.length === 0 ? (
                                <p className="text-sm text-muted-foreground">
                                    {isAr
                                        ? 'لا يوجد معلمون نشطون بحساب مستخدم نشط داخل هذا القسم حالياً. أضف معلماً للقسم أولاً.'
                                        : 'No active teachers with an active user account belong to this department yet. Assign a teacher in the Teachers tab first.'}
                                </p>
                            ) : (
                                <form onSubmit={submitHead} className="space-y-3">
                                    <select
                                        value={headForm.data.teacher_profile_id}
                                        onChange={(e) => headForm.setData('teacher_profile_id', e.target.value)}
                                        className="h-9 w-full rounded-md border bg-background px-3 text-sm"
                                        required
                                    >
                                        {eligibleHeads.map((tOpt) => (
                                            <option key={tOpt.id} value={tOpt.id}>
                                                {teacherFullName(tOpt)} ({tOpt.staff_profile?.employee_number})
                                            </option>
                                        ))}
                                    </select>
                                    <Input type="date" value={headForm.data.started_at} onChange={(e) => headForm.setData('started_at', e.target.value)} />
                                    <Input placeholder={isAr ? 'ملاحظات التعيين (اختياري)' : 'Appointment notes (optional)'} value={headForm.data.notes} onChange={(e) => headForm.setData('notes', e.target.value)} />
                                    <Button type="submit" size="sm" disabled={headForm.processing}>
                                        <UserCheck className="me-1.5 h-4 w-4" />
                                        {isAr ? 'حفظ تعيين رئيس القسم' : 'Assign Department Head'}
                                    </Button>
                                </form>
                            )}
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader><CardTitle className="text-base">{isAr ? 'سجل تعيينات رؤساء القسم' : 'Appointment History'}</CardTitle></CardHeader>
                        <CardContent className="space-y-2 text-sm">
                            {(department.head_assignments ?? []).length === 0 ? (
                                <p className="text-muted-foreground">{t('common.no_data')}</p>
                            ) : (
                                department.head_assignments.map((h: any) => (
                                    <div key={h.id} className="flex items-center justify-between rounded-lg border p-3">
                                        <div>
                                            <div className="font-medium">{teacherFullName(h.teacher_profile)}</div>
                                            <div className="text-xs text-muted-foreground">
                                                {formatDate(h.started_at)} → {h.ended_at ? formatDate(h.ended_at) : isAr ? 'حتى الآن' : 'Present'}
                                            </div>
                                        </div>
                                        <Badge variant={h.is_active ? 'default' : 'outline'}>{h.is_active ? (isAr ? 'حالي' : 'Active') : (isAr ? 'سابق' : 'Previous')}</Badge>
                                    </div>
                                ))
                            )}
                        </CardContent>
                    </Card>
                </div>
            )}

            {tab === 'teachers' && (
                <div className="space-y-4">
                    {otherTeachers.length > 0 && (
                        <Card>
                            <CardContent className="flex flex-wrap items-center gap-2 p-4">
                                <form onSubmit={submitAddTeacher} className="flex flex-wrap items-center gap-2">
                                    <select value={addTeacherForm.data.teacher_profile_id} onChange={(e) => addTeacherForm.setData('teacher_profile_id', e.target.value)} className="h-9 rounded-md border bg-background px-3 text-sm">
                                        {otherTeachers.map((ot) => (
                                            <option key={ot.id} value={ot.id}>
                                                {teacherFullName(ot)} ({ot.staff_profile?.employee_number})
                                            </option>
                                        ))}
                                    </select>
                                    <Button type="submit" size="sm"><Plus className="me-1 h-4 w-4" />{isAr ? 'إضافة معلم للقسم' : 'Add Teacher to Department'}</Button>
                                </form>
                            </CardContent>
                        </Card>
                    )}

                    <Card>
                        <CardContent className="overflow-x-auto p-0">
                            <table className="w-full text-sm">
                                <thead className="border-b bg-muted/40 text-xs uppercase text-muted-foreground">
                                    <tr>
                                        <th className="p-3 text-start">{isAr ? 'المعلم' : 'Teacher'}</th>
                                        <th className="p-3 text-start">{isAr ? 'المعرف / الكود' : 'ID / Code'}</th>
                                        <th className="p-3 text-start">{isAr ? 'التخصص' : 'Specialization'}</th>
                                        <th className="p-3 text-start">{isAr ? 'الفرع' : 'Branch'}</th>
                                        <th className="p-3 text-start">{isAr ? 'الحالة' : 'Status'}</th>
                                        <th className="p-3 text-end">{isAr ? 'إجراءات' : 'Actions'}</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y">
                                    {(department.teachers ?? []).map((tp: any) => (
                                        <tr key={tp.id}>
                                            <td className="p-3 font-medium">
                                                <Link href={`/staff/${tp.staff_profile_id}`} className="hover:underline">{teacherFullName(tp)}</Link>
                                            </td>
                                            <td className="p-3"><LtrText className="font-mono text-xs">{tp.staff_profile?.employee_number} / {tp.teacher_code || '—'}</LtrText></td>
                                            <td className="p-3 text-xs">{isAr ? tp.specialization_ar || tp.specialization_en : tp.specialization_en || '—'}</td>
                                            <td className="p-3 text-xs">{localized(tp.staff_profile?.branch)}</td>
                                            <td className="p-3"><StatusBadge status={tp.staff_profile?.status ?? 'active'} /></td>
                                            <td className="p-3 text-end">
                                                <Button size="sm" variant="ghost" onClick={() => router.delete(`/academic/departments/${department.id}/teachers/${tp.id}`)}>
                                                    <Trash2 className="h-3.5 w-3.5 text-destructive" />
                                                </Button>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </CardContent>
                    </Card>
                </div>
            )}

            {tab === 'subjects' && (
                <Card>
                    <CardContent className="overflow-x-auto p-0">
                        <table className="w-full text-sm">
                            <thead className="border-b bg-muted/40 text-xs uppercase text-muted-foreground">
                                <tr>
                                    <th className="p-3 text-start">{isAr ? 'المادة' : 'Subject'}</th>
                                    <th className="p-3 text-start">{isAr ? 'الكود' : 'Code'}</th>
                                    <th className="p-3 text-start">{isAr ? 'النوع' : 'Type'}</th>
                                    <th className="p-3 text-end">{isAr ? 'الإتاحات' : 'Offerings'}</th>
                                    <th className="p-3 text-start">{isAr ? 'الحالة' : 'Status'}</th>
                                    <th className="p-3 text-end">{isAr ? 'إجراءات' : 'Actions'}</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y">
                                {(department.subjects ?? []).map((subj: any) => (
                                    <tr key={subj.id}>
                                        <td className="p-3 font-medium">{localized(subj)}</td>
                                        <td className="p-3"><LtrText className="font-mono text-xs">{subj.code}</LtrText></td>
                                        <td className="p-3"><Badge variant="outline">{subj.subject_type}</Badge></td>
                                        <td className="p-3 text-end font-mono">{subj.offerings_count ?? 0}</td>
                                        <td className="p-3"><StatusBadge status={subj.status} /></td>
                                        <td className="p-3 text-end">
                                            <Button asChild size="sm" variant="outline">
                                                <Link href={`/academic/subjects/${subj.id}`}>{isAr ? 'تفاصيل المادة' : 'Subject Details'}</Link>
                                            </Button>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </CardContent>
                </Card>
            )}

            {tab === 'responsibilities' && (
                <div className="space-y-4">
                    <Card>
                        <CardHeader><CardTitle className="text-base">{isAr ? 'إضافة مهمة / مسؤولية جديدة للقسم' : 'Add Department Responsibility'}</CardTitle></CardHeader>
                        <CardContent>
                            <form onSubmit={submitResp} className="grid gap-3 md:grid-cols-3">
                                <Input placeholder={isAr ? 'عنوان المهمة' : 'Responsibility title'} value={respForm.data.title} onChange={(e) => respForm.setData('title', e.target.value)} required className="md:col-span-2" />
                                <select value={respForm.data.priority} onChange={(e) => respForm.setData('priority', e.target.value)} className="h-9 rounded-md border bg-background px-3 text-sm">
                                    <option value="low">Low</option>
                                    <option value="normal">Normal</option>
                                    <option value="high">High</option>
                                    <option value="urgent">Urgent</option>
                                </select>
                                <select value={respForm.data.assigned_teacher_id} onChange={(e) => respForm.setData('assigned_teacher_id', e.target.value)} className="h-9 rounded-md border bg-background px-3 text-sm">
                                    <option value="">{isAr ? 'إسناد لمعلم (اختياري)' : 'Assign to teacher (optional)'}</option>
                                    {(department.teachers ?? []).map((tp: any) => <option key={tp.id} value={tp.id}>{teacherFullName(tp)}</option>)}
                                </select>
                                <Input type="date" value={respForm.data.due_date} onChange={(e) => respForm.setData('due_date', e.target.value)} />
                                <Button type="submit" size="sm" disabled={respForm.processing}><Plus className="me-1 h-4 w-4" />{isAr ? 'إضافة' : 'Add Task'}</Button>
                            </form>
                        </CardContent>
                    </Card>

                    <div className="flex flex-wrap gap-2">
                        <Input value={respSearch} onChange={(e) => setRespSearch(e.target.value)} placeholder={isAr ? 'بحث في المهام...' : 'Search responsibilities...'} className="max-w-xs" />
                        <select value={respStatusFilter} onChange={(e) => setRespStatusFilter(e.target.value)} className="h-9 rounded-md border bg-background px-3 text-sm">
                            <option value="">{isAr ? 'كل الحالات' : 'All Statuses'}</option>
                            <option value="pending">Pending</option>
                            <option value="in_progress">In Progress</option>
                            <option value="completed">Completed</option>
                            <option value="cancelled">Cancelled</option>
                        </select>
                    </div>

                    <div className="space-y-2">
                        {filteredResps.map((r: any) => (
                            <Card key={r.id}>
                                <CardContent className="flex flex-wrap items-center justify-between gap-2 p-4 text-sm">
                                    <div>
                                        <div className="flex items-center gap-2 font-semibold">
                                            <span>{r.title}</span>
                                            <Badge variant="outline">{r.priority}</Badge>
                                            <StatusBadge status={r.status} />
                                        </div>
                                        <div className="text-xs text-muted-foreground">
                                            {r.assigned_teacher ? `${isAr ? 'المسؤول:' : 'Assigned:'} ${teacherFullName(r.assigned_teacher)}` : ''}
                                            {r.due_date ? ` • ${isAr ? 'تاريخ الاستحقاق:' : 'Due:'} ${formatDate(r.due_date)}` : ''}
                                        </div>
                                    </div>
                                    <div className="flex gap-1.5">
                                        {r.status !== 'completed' && (
                                            <Button size="sm" variant="outline" onClick={() => router.patch(`/academic/department-responsibilities/${r.id}/status`, { status: 'completed' })}>
                                                {isAr ? 'إتمام' : 'Complete'}
                                            </Button>
                                        )}
                                        {r.status === 'pending' && (
                                            <Button size="sm" variant="secondary" onClick={() => router.patch(`/academic/department-responsibilities/${r.id}/status`, { status: 'in_progress' })}>
                                                {isAr ? 'بدء التنفيذ' : 'Start'}
                                            </Button>
                                        )}
                                    </div>
                                </CardContent>
                            </Card>
                        ))}
                    </div>
                </div>
            )}

            {tab === 'reports' && (
                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <StatCard label={isAr ? 'المعلمون بالقسم' : 'Department Teachers'} value={formatNumber(reports.teachers_count)} icon={Users} />
                    <StatCard label={isAr ? 'المواد الدراسية' : 'Department Subjects'} value={formatNumber(reports.subjects_count)} icon={BookOpen} />
                    <StatCard label={isAr ? 'إسنادات التدريس النشطة' : 'Active Teaching Assignments'} value={formatNumber(reports.teaching_assignments_count)} icon={FileBarChart} />
                    <StatCard label={isAr ? 'المناهج المسجلة' : 'Curricula Defined'} value={formatNumber(reports.curricula_count)} icon={BookOpen} />
                    <StatCard label={isAr ? 'خطط تغطية المنهج' : 'Curriculum Coverage Plans'} value={formatNumber(reports.teaching_plans_count)} icon={ClipboardList} />
                    <StatCard label={isAr ? 'مهام متأخرة' : 'Overdue Responsibilities'} value={formatNumber(reports.responsibilities_overdue)} icon={ClipboardList} />
                </div>
            )}
        </>
    );
}
