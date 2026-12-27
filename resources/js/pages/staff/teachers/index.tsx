import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    AlertTriangle,
    BookOpen,
    CheckCircle2,
    Clock,
    Edit3,
    Eye,
    GraduationCap,
    Plus,
    RotateCcw,
    Search,
    Trash2,
    UserCheck,
    Users,
} from 'lucide-react';
import { useState } from 'react';
import { AuditAttribution, type AuditActor } from '@/components/shared/audit-attribution';
import { LtrText } from '@/components/shared/ltr-text';
import { MobileRecordCard } from '@/components/shared/mobile-record-card';
import { PageHeader } from '@/components/shared/page-header';
import { PaginationBar, type LaravelPaginatorLike } from '@/components/shared/pagination-bar';
import { UserAvatar } from '@/components/shared/user-avatar';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useGlobalContext } from '@/hooks/use-global-context';
import { useLocale } from '@/lib/i18n';

type NamedOption = { id: number; name_en: string; name_ar: string };
type AcademicYearOption = NamedOption & { code: string; status: string; is_current: boolean };
type ClassOption = NamedOption & { grade_level_id: number; branch_id: number };

type TeacherRow = {
    id: number;
    employee_number: string;
    first_name_en: string;
    last_name_en: string;
    first_name_ar: string | null;
    last_name_ar: string | null;
    full_name_en: string;
    full_name_ar: string;
    job_title_en: string | null;
    job_title_ar: string | null;
    status: string;
    avatar_url?: string | null;
    audit?: {
        updated_by?: AuditActor;
        updated_at?: string | null;
        created_by?: AuditActor;
        created_at?: string | null;
    } | null;
    branch: NamedOption | null;
    department: NamedOption | null;
    user: { id: number; name: string; email: string | null; username: string; avatar_url?: string | null } | null;
    workload: {
        weekly_periods: number;
        max_weekly_periods: number;
        workload_status: 'unassigned' | 'normal' | 'high' | 'overloaded';
        conflict_count: number;
        subjects: NamedOption[];
        grades: NamedOption[];
        classes: NamedOption[];
        assignments_count: number;
    };
};

type Props = {
    kpis: {
        total_teachers: number;
        active_teachers: number;
        assigned_this_year: number;
        unassigned_this_year: number;
        overloaded_teachers: number;
        total_weekly_periods: number;
    };
    teachers: LaravelPaginatorLike & {
        data: TeacherRow[];
        total: number;
    };
    filters: {
        academic_year_id: number | null;
        branch_id: number | null;
        department_id: number | null;
        subject_id: number | null;
        grade_level_id: number | null;
        school_class_id: number | null;
        status: string | null;
        has_account: string | null;
        search: string;
    };
    options: {
        academicYears: AcademicYearOption[];
        branches: NamedOption[];
        departments: NamedOption[];
        subjects: NamedOption[];
        grades: NamedOption[];
        classes: ClassOption[];
    };
    can: {
        create: boolean;
        update: boolean;
        archive: boolean;
        manage_assignments: boolean;
    };
};

export default function TeachersIndex({ kpis, teachers, filters, options, can }: Props) {
    const { locale, localized } = useLocale();
    const isAr = locale === 'ar';
    const { isAllBranches } = useGlobalContext();

    useBreadcrumbs([
        { title: isAr ? 'الموظفون والمعلمون' : 'Staff & Teachers', href: '/staff' },
        { title: isAr ? 'إدارة المعلمين' : 'Teachers Management', href: '/staff/teachers' },
    ]);

    const [search, setSearch] = useState(filters.search ?? '');
    const [editingTeacher, setEditingTeacher] = useState<TeacherRow | null>(null);
    const [archivingTeacher, setArchivingTeacher] = useState<TeacherRow | null>(null);
    const [archivingBusy, setArchivingBusy] = useState(false);
    const [classesModalTeacher, setClassesModalTeacher] = useState<TeacherRow | null>(null);

    const editForm = useForm({
        first_name_en: '',
        last_name_en: '',
        first_name_ar: '',
        last_name_ar: '',
        job_title_en: '',
        job_title_ar: '',
        status: 'active',
    });

    const applyFilters = (patch: Record<string, string | number | null | undefined>) => {
        const next: Record<string, string | number> = {};
        const merged = { ...filters, search, ...patch };
        Object.entries(merged).forEach(([key, val]) => {
            if (key === 'academic_year_id') return;
            if (val !== null && val !== undefined && val !== '' && val !== 'all') {
                next[key] = val as string | number;
            }
        });
        router.get('/staff/teachers', next, { preserveState: true, preserveScroll: true });
    };

    const resetFilters = () => {
        setSearch('');
        router.get('/staff/teachers', {}, { preserveState: true });
    };

    const openEdit = (row: TeacherRow) => {
        setEditingTeacher(row);
        editForm.setData({
            first_name_en: row.first_name_en ?? '',
            last_name_en: row.last_name_en ?? '',
            first_name_ar: row.first_name_ar ?? '',
            last_name_ar: row.last_name_ar ?? '',
            job_title_en: row.job_title_en ?? '',
            job_title_ar: row.job_title_ar ?? '',
            status: row.status ?? 'active',
        });
    };

    const submitEdit = (e: React.FormEvent) => {
        e.preventDefault();
        if (!editingTeacher) return;
        editForm.patch(`/staff/teachers/${editingTeacher.id}`, {
            preserveScroll: true,
            onSuccess: () => setEditingTeacher(null),
        });
    };

    const confirmArchive = () => {
        if (!archivingTeacher) return;
        setArchivingBusy(true);
        router.delete(`/staff/teachers/${archivingTeacher.id}/archive`, {
            preserveScroll: true,
            onFinish: () => {
                setArchivingBusy(false);
                setArchivingTeacher(null);
            },
        });
    };

    const filteredClasses = options.classes.filter((c) => {
        if (filters.grade_level_id && c.grade_level_id !== filters.grade_level_id) return false;
        if (filters.branch_id && c.branch_id !== filters.branch_id) return false;
        return true;
    });

    const teacherDisplayName = (row: TeacherRow) =>
        (isAr && row.full_name_ar ? row.full_name_ar : row.full_name_en) || row.employee_number;

    const workloadBadge = (status: TeacherRow['workload']['workload_status']) => {
        switch (status) {
            case 'overloaded':
                return <Badge className="bg-red-100 px-1.5 py-0 text-[10px] text-red-800 hover:bg-red-100">{isAr ? 'عبء زائد' : 'Overloaded'}</Badge>;
            case 'high':
                return <Badge className="bg-amber-100 px-1.5 py-0 text-[10px] text-amber-800 hover:bg-amber-100">{isAr ? 'مرتفع' : 'High'}</Badge>;
            case 'normal':
                return <Badge className="bg-emerald-100 px-1.5 py-0 text-[10px] text-emerald-800 hover:bg-emerald-100">{isAr ? 'طبيعي' : 'Normal'}</Badge>;
            default:
                return <Badge variant="outline" className="px-1.5 py-0 text-[10px]">{isAr ? 'غير مكلف' : 'Unassigned'}</Badge>;
        }
    };

    const workloadBarColor = (status: TeacherRow['workload']['workload_status']) => {
        switch (status) {
            case 'overloaded':
                return 'bg-red-500';
            case 'high':
                return 'bg-amber-500';
            case 'normal':
                return 'bg-emerald-500';
            default:
                return 'bg-slate-300';
        }
    };

    const statusBadge = (status: string) => {
        if (status === 'active') {
            return <Badge className="whitespace-nowrap bg-emerald-100 text-emerald-800 hover:bg-emerald-100">{isAr ? 'نشط' : 'Active'}</Badge>;
        }
        if (status === 'archived') {
            return <Badge variant="secondary" className="whitespace-nowrap">{isAr ? 'مؤرشف' : 'Archived'}</Badge>;
        }
        return <Badge variant="outline" className="whitespace-nowrap">{status}</Badge>;
    };

    const renderWorkloadMeter = (w: TeacherRow['workload']) => {
        const max = Math.max(w.max_weekly_periods || 24, 1);
        const pct = Math.min(100, Math.round((w.weekly_periods / max) * 100));
        return (
            <div className="min-w-[105px] space-y-1">
                <div className="flex items-center justify-between gap-2">
                    <span className="whitespace-nowrap text-xs font-semibold tabular-nums text-foreground" dir="ltr">
                        {w.weekly_periods} / {w.max_weekly_periods}
                    </span>
                    {workloadBadge(w.workload_status)}
                </div>
                <div className="h-1.5 w-full overflow-hidden rounded-full bg-slate-100">
                    <div className={`h-full rounded-full transition-all ${workloadBarColor(w.workload_status)}`} style={{ width: `${pct}%` }} />
                </div>
                {w.conflict_count > 0 && (
                    <span className="inline-flex items-center gap-1 whitespace-nowrap text-[11px] font-medium text-red-600">
                        <AlertTriangle className="h-3 w-3" />
                        {w.conflict_count} {isAr ? 'تعارض' : 'conflict(s)'}
                    </span>
                )}
            </div>
        );
    };

    const renderCompactClasses = (row: TeacherRow) => {
        const classes = row.workload.classes;
        if (classes.length === 0) {
            return <span className="text-xs text-muted-foreground">—</span>;
        }
        const visible = classes.slice(0, 2);
        const hiddenCount = classes.length - visible.length;
        return (
            <div className="flex flex-wrap items-center gap-1">
                {visible.map((c) => (
                    <Badge key={c.id} variant="outline" className="whitespace-nowrap text-[11px] font-normal">
                        {localized(c)}
                    </Badge>
                ))}
                {hiddenCount > 0 && (
                    <button
                        type="button"
                        onClick={() => setClassesModalTeacher(row)}
                        className="inline-flex items-center rounded-full border border-primary/25 bg-primary/5 px-2 py-0.5 text-[11px] font-medium whitespace-nowrap text-primary transition-colors hover:bg-primary/15"
                    >
                        +{hiddenCount} {isAr ? 'فصول أخرى' : 'more'}
                    </button>
                )}
            </div>
        );
    };

    const renderCompactSubjects = (row: TeacherRow) => {
        const subjects = row.workload.subjects;
        if (subjects.length === 0) {
            return <span className="text-xs text-muted-foreground">—</span>;
        }
        const visible = subjects.slice(0, 2);
        const hiddenCount = subjects.length - visible.length;
        return (
            <div className="flex max-w-[170px] flex-wrap items-center gap-1">
                {visible.map((s) => (
                    <Badge
                        key={s.id}
                        variant="outline"
                        className="whitespace-nowrap border-indigo-200 bg-indigo-50 text-[11px] text-indigo-800"
                    >
                        {localized(s)}
                    </Badge>
                ))}
                {hiddenCount > 0 && (
                    <button
                        type="button"
                        onClick={() => setClassesModalTeacher(row)}
                        className="inline-flex items-center rounded-full border border-indigo-200 bg-indigo-50/70 px-1.5 py-0.5 text-[10px] font-medium whitespace-nowrap text-indigo-700 hover:bg-indigo-100"
                    >
                        +{hiddenCount}
                    </button>
                )}
            </div>
        );
    };

    return (
        <div className="space-y-6 pb-16 md:pb-0">
            <Head title={isAr ? 'إدارة المعلمين' : 'Teachers Management'} />

            <PageHeader
                title={isAr ? 'إدارة المعلمين والنصاب التدريسي' : 'Teachers Management & Workload'}
                description={
                    isAr
                        ? 'دليل المعلمين، التصفية حسب المادة والصف والفصل، ومتابعة النصاب الأسبوعي.'
                        : 'Comprehensive teachers directory with subject, grade, and class filtering plus weekly workload tracking.'
                }
                actions={
                    <div className="flex flex-wrap items-center gap-2">
                        {can.manage_assignments && (
                            <Button variant="outline" size="sm" asChild>
                                <Link href="/staff/teaching-assignments">
                                    <BookOpen className="me-1.5 h-4 w-4" />
                                    {isAr ? 'التكليفات التدريسية' : 'Teaching Assignments'}
                                </Link>
                            </Button>
                        )}
                        {can.create && (
                            <Button size="sm" asChild>
                                <Link href="/staff/create?staff_type=teacher">
                                    <Plus className="me-1.5 h-4 w-4" />
                                    {isAr ? 'إضافة معلم' : 'Add Teacher'}
                                </Link>
                            </Button>
                        )}
                    </div>
                }
            />

            {/* KPI Dashboard */}
            <div className="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
                <Card className="bg-white">
                    <CardContent className="p-4">
                        <div className="flex items-center justify-between">
                            <span className="text-xs font-medium text-muted-foreground">{isAr ? 'إجمالي المعلمين' : 'Total Teachers'}</span>
                            <Users className="h-4 w-4 text-primary" />
                        </div>
                        <p className="mt-1.5 text-2xl font-bold">{kpis.total_teachers}</p>
                    </CardContent>
                </Card>

                <Card className="bg-white">
                    <CardContent className="p-4">
                        <div className="flex items-center justify-between">
                            <span className="text-xs font-medium text-muted-foreground">{isAr ? 'معلمون نشطون' : 'Active'}</span>
                            <CheckCircle2 className="h-4 w-4 text-emerald-600" />
                        </div>
                        <p className="mt-1.5 text-2xl font-bold text-emerald-700">{kpis.active_teachers}</p>
                    </CardContent>
                </Card>

                <Card className="bg-white">
                    <CardContent className="p-4">
                        <div className="flex items-center justify-between">
                            <span className="text-xs font-medium text-muted-foreground">{isAr ? 'مكلفون هذا العام' : 'Assigned (Year)'}</span>
                            <UserCheck className="h-4 w-4 text-sky-600" />
                        </div>
                        <p className="mt-1.5 text-2xl font-bold text-sky-700">{kpis.assigned_this_year}</p>
                    </CardContent>
                </Card>

                <Card className="bg-white">
                    <CardContent className="p-4">
                        <div className="flex items-center justify-between">
                            <span className="text-xs font-medium text-muted-foreground">{isAr ? 'غير مكلفين' : 'Unassigned'}</span>
                            <GraduationCap className="h-4 w-4 text-amber-600" />
                        </div>
                        <p className="mt-1.5 text-2xl font-bold text-amber-700">{kpis.unassigned_this_year}</p>
                    </CardContent>
                </Card>

                <Card className="bg-white">
                    <CardContent className="p-4">
                        <div className="flex items-center justify-between">
                            <span className="text-xs font-medium text-muted-foreground">{isAr ? 'عبء زائد' : 'Overloaded'}</span>
                            <AlertTriangle className="h-4 w-4 text-red-600" />
                        </div>
                        <p className="mt-1.5 text-2xl font-bold text-red-700">{kpis.overloaded_teachers}</p>
                    </CardContent>
                </Card>

                <Card className="bg-white">
                    <CardContent className="p-4">
                        <div className="flex items-center justify-between">
                            <span className="text-xs font-medium text-muted-foreground">{isAr ? 'الحصص الأسبوعية' : 'Weekly Periods'}</span>
                            <Clock className="h-4 w-4 text-violet-600" />
                        </div>
                        <p className="mt-1.5 text-2xl font-bold text-violet-700">{kpis.total_weekly_periods}</p>
                    </CardContent>
                </Card>
            </div>

            {/* Unified Compact Filter Bar (Respects Global Top-Bar Branch & Academic Year) */}
            <Card className="bg-white">
                <CardContent className="p-4">
                    <div className="grid grid-cols-1 items-center gap-3 sm:grid-cols-2 lg:grid-cols-6">
                        <div className="relative lg:col-span-2">
                            <Search className="pointer-events-none absolute start-3 top-2.5 h-4 w-4 text-muted-foreground" />
                            <Input
                                value={search}
                                onChange={(e) => setSearch(e.target.value)}
                                onKeyDown={(e) => e.key === 'Enter' && applyFilters({ search })}
                                placeholder={
                                    isAr
                                        ? 'ابحث بالاسم أو الرقم الوظيفي أو البريد...'
                                        : 'Search by name, employee ID, or email...'
                                }
                                className="ps-9"
                            />
                        </div>

                        {isAllBranches && options.branches.length > 1 && (
                            <Select
                                value={filters.branch_id ? String(filters.branch_id) : 'all'}
                                onValueChange={(v) => applyFilters({ branch_id: v, school_class_id: null })}
                            >
                                <SelectTrigger>
                                    <SelectValue placeholder={isAr ? 'الفرع' : 'All Branches'} />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="all">{isAr ? 'كل الفروع' : 'All Branches'}</SelectItem>
                                    {options.branches.map((b) => (
                                        <SelectItem key={b.id} value={String(b.id)}>
                                            {localized(b)}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        )}

                        <Select
                            value={filters.department_id ? String(filters.department_id) : 'all'}
                            onValueChange={(v) => applyFilters({ department_id: v })}
                        >
                            <SelectTrigger>
                                <SelectValue placeholder={isAr ? 'القسم' : 'Department'} />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="all">{isAr ? 'كل الأقسام' : 'All Departments'}</SelectItem>
                                {options.departments.map((d) => (
                                    <SelectItem key={d.id} value={String(d.id)}>
                                        {localized(d)}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>

                        <Select
                            value={filters.subject_id ? String(filters.subject_id) : 'all'}
                            onValueChange={(v) => applyFilters({ subject_id: v })}
                        >
                            <SelectTrigger>
                                <SelectValue placeholder={isAr ? 'المادة' : 'Subject'} />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="all">{isAr ? 'كل المواد' : 'All Subjects'}</SelectItem>
                                {options.subjects.map((s) => (
                                    <SelectItem key={s.id} value={String(s.id)}>
                                        {localized(s)}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>

                        <Select
                            value={filters.grade_level_id ? String(filters.grade_level_id) : 'all'}
                            onValueChange={(v) => applyFilters({ grade_level_id: v, school_class_id: null })}
                        >
                            <SelectTrigger>
                                <SelectValue placeholder={isAr ? 'الصف' : 'Grade'} />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="all">{isAr ? 'كل الصفوف' : 'All Grades'}</SelectItem>
                                {options.grades.map((g) => (
                                    <SelectItem key={g.id} value={String(g.id)}>
                                        {localized(g)}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>

                        <Select
                            value={filters.school_class_id ? String(filters.school_class_id) : 'all'}
                            onValueChange={(v) => applyFilters({ school_class_id: v })}
                        >
                            <SelectTrigger>
                                <SelectValue placeholder={isAr ? 'الفصل' : 'Class'} />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="all">{isAr ? 'كل الفصول' : 'All Classes'}</SelectItem>
                                {filteredClasses.map((c) => (
                                    <SelectItem key={c.id} value={String(c.id)}>
                                        {localized(c)}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>

                        <Select value={filters.status ?? 'all'} onValueChange={(v) => applyFilters({ status: v })}>
                            <SelectTrigger>
                                <SelectValue placeholder={isAr ? 'الحالة' : 'Status'} />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="all">{isAr ? 'كل الحالات' : 'All Statuses'}</SelectItem>
                                <SelectItem value="active">{isAr ? 'نشط' : 'Active'}</SelectItem>
                                <SelectItem value="on_leave">{isAr ? 'في إجازة' : 'On Leave'}</SelectItem>
                                <SelectItem value="suspended">{isAr ? 'موقوف' : 'Suspended'}</SelectItem>
                                <SelectItem value="archived">{isAr ? 'مؤرشف' : 'Archived'}</SelectItem>
                            </SelectContent>
                        </Select>

                        <div className="flex items-center gap-2 lg:col-span-2 lg:justify-end">
                            <Button size="sm" onClick={() => applyFilters({ search })} className="flex-1 lg:flex-none">
                                <Search className="me-1.5 h-3.5 w-3.5" />
                                {isAr ? 'بحث' : 'Filter'}
                            </Button>
                            <Button size="sm" variant="outline" onClick={resetFilters}>
                                <RotateCcw className="me-1.5 h-3.5 w-3.5" />
                                {isAr ? 'إعادة ضبط' : 'Reset'}
                            </Button>
                        </div>
                    </div>
                </CardContent>
            </Card>

            {/* Mobile Card View (< md) */}
            <div className="space-y-3 md:hidden">
                {teachers.data.length === 0 ? (
                    <Card className="bg-white">
                        <CardContent className="py-10 text-center text-sm text-muted-foreground">
                            {isAr ? 'لا يوجد معلمون مطابقون لخيارات التصفية.' : 'No teachers match the selected filters.'}
                        </CardContent>
                    </Card>
                ) : (
                    teachers.data.map((row) => (
                        <MobileRecordCard
                            key={row.id}
                            avatar={<UserAvatar src={row.avatar_url ?? row.user?.avatar_url} name={teacherDisplayName(row)} size="sm" />}
                            title={
                                <Link href={`/staff/${row.id}`} className="hover:text-primary hover:underline">
                                    {teacherDisplayName(row)}
                                </Link>
                            }
                            subtitle={
                                <span className="inline-flex items-center gap-1.5">
                                    <span className="font-mono"><LtrText>{row.employee_number}</LtrText></span>
                                    {row.user?.email && <span className="truncate"><LtrText>{row.user.email}</LtrText></span>}
                                </span>
                            }
                            status={statusBadge(row.status)}
                            fields={[
                                {
                                    label: isAr ? 'الفرع / القسم' : 'Branch & Dept',
                                    value: [row.branch ? localized(row.branch) : null, row.department ? localized(row.department) : null]
                                        .filter(Boolean)
                                        .join(' · ') || '—',
                                },
                                {
                                    label: isAr ? 'النصاب الأسبوعي' : 'Weekly Load',
                                    value: renderWorkloadMeter(row.workload),
                                },
                                {
                                    label: isAr ? 'المواد' : 'Subjects',
                                    value: renderCompactSubjects(row),
                                    fullWidth: true,
                                },
                                {
                                    label: isAr ? 'الصفوف والفصول' : 'Grades & Classes',
                                    value: renderCompactClasses(row),
                                    fullWidth: true,
                                },
                            ]}
                            actions={
                                <>
                                    <Button variant="outline" size="sm" asChild>
                                        <Link href={`/staff/${row.id}`}>
                                            <Eye className="me-1.5 size-3.5" />
                                            {isAr ? 'عرض' : 'View'}
                                        </Link>
                                    </Button>
                                    {can.update && (
                                        <Button variant="outline" size="sm" onClick={() => openEdit(row)}>
                                            <Edit3 className="me-1.5 size-3.5" />
                                            {isAr ? 'تعديل' : 'Edit'}
                                        </Button>
                                    )}
                                    {can.archive && row.status !== 'archived' && (
                                        <Button variant="destructive" size="sm" onClick={() => setArchivingTeacher(row)}>
                                            <Trash2 className="me-1.5 size-3.5" />
                                            {isAr ? 'أرشفة' : 'Archive'}
                                        </Button>
                                    )}
                                </>
                            }
                        >
                            {row.audit?.updated_by && (
                                <AuditAttribution actor={row.audit.updated_by} timestamp={row.audit.updated_at} action="updated" />
                            )}
                        </MobileRecordCard>
                    ))
                )}
                <PaginationBar paginator={teachers} />
            </div>

            {/* Crisp Uniform Desktop Table (>= md) */}
            <Card className="hidden bg-white md:block">
                <CardHeader className="pb-3">
                    <CardTitle className="text-base">
                        {isAr ? `قائمة المعلمين (${teachers.total})` : `Teachers Directory (${teachers.total})`}
                    </CardTitle>
                    <CardDescription>
                        {isAr
                            ? 'يظل حساب المستخدم دائماً عبر السنوات الدراسية، بينما تتجدد التكليفات التدريسية لكل عام دراسي.'
                            : 'User accounts persist across academic years while teaching assignments are scoped per academic year.'}
                    </CardDescription>
                </CardHeader>
                <CardContent className="p-0">
                    <div className="overflow-x-auto">
                        <Table>
                            <TableHeader>
                                <TableRow className="bg-muted/30">
                                    <TableHead>{isAr ? 'المعلم' : 'Teacher'}</TableHead>
                                    <TableHead>{isAr ? 'الفرع / القسم' : 'Branch & Dept'}</TableHead>
                                    <TableHead>{isAr ? 'المواد' : 'Subjects'}</TableHead>
                                    <TableHead>{isAr ? 'الصفوف والفصول' : 'Grades & Classes'}</TableHead>
                                    <TableHead>{isAr ? 'النصاب الأسبوعي' : 'Weekly Load'}</TableHead>
                                    <TableHead>{isAr ? 'الحالة' : 'Status'}</TableHead>
                                    <TableHead className="text-end">{isAr ? 'إجراءات' : 'Actions'}</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {teachers.data.length === 0 ? (
                                    <TableRow>
                                        <TableCell colSpan={7} className="py-10 text-center text-sm text-muted-foreground">
                                            {isAr ? 'لا يوجد معلمون مطابقون لخيارات التصفية.' : 'No teachers match the selected filters.'}
                                        </TableCell>
                                    </TableRow>
                                ) : (
                                    teachers.data.map((row) => (
                                        <TableRow key={row.id} className="hover:bg-muted/20">
                                            <TableCell className="py-3">
                                                <div className="flex items-center gap-3">
                                                    <UserAvatar
                                                        src={row.avatar_url ?? row.user?.avatar_url}
                                                        name={teacherDisplayName(row)}
                                                        size="sm"
                                                    />
                                                    <div className="min-w-0 space-y-1">
                                                        <Link
                                                            href={`/staff/${row.id}`}
                                                            className="block truncate font-semibold text-foreground hover:text-primary hover:underline"
                                                        >
                                                            {teacherDisplayName(row)}
                                                        </Link>
                                                        <div className="flex items-center gap-1.5">
                                                            <Badge variant="outline" className="px-1.5 py-0 font-mono text-[10px] whitespace-nowrap">
                                                                <LtrText>{row.employee_number}</LtrText>
                                                            </Badge>
                                                            {row.user?.email && (
                                                                <span className="max-w-[180px] truncate text-xs text-muted-foreground" title={row.user.email}>
                                                                    <LtrText>{row.user.email}</LtrText>
                                                                </span>
                                                            )}
                                                        </div>
                                                    </div>
                                                </div>
                                            </TableCell>
                                            <TableCell className="whitespace-nowrap py-3">
                                                <div className="text-sm font-medium text-foreground">
                                                    {row.branch ? localized(row.branch) : '—'}
                                                </div>
                                                <div className="text-xs text-muted-foreground">
                                                    {row.department ? localized(row.department) : '—'}
                                                </div>
                                            </TableCell>
                                            <TableCell className="py-3">{renderCompactSubjects(row)}</TableCell>
                                            <TableCell className="max-w-[260px] py-3">{renderCompactClasses(row)}</TableCell>
                                            <TableCell className="py-3">{renderWorkloadMeter(row.workload)}</TableCell>
                                            <TableCell className="py-3">{statusBadge(row.status)}</TableCell>
                                            <TableCell className="py-3 text-end">
                                                <div className="flex items-center justify-end gap-1 whitespace-nowrap">
                                                    <Button variant="ghost" size="icon" className="size-8" asChild title={isAr ? 'عرض الملف' : 'View Profile'}>
                                                        <Link href={`/staff/${row.id}`}>
                                                            <Eye className="h-4 w-4" />
                                                        </Link>
                                                    </Button>
                                                    {can.update && (
                                                        <Button
                                                            variant="ghost"
                                                            size="icon"
                                                            className="size-8"
                                                            onClick={() => openEdit(row)}
                                                            title={isAr ? 'تعديل' : 'Edit'}
                                                        >
                                                            <Edit3 className="h-4 w-4" />
                                                        </Button>
                                                    )}
                                                    {can.archive && row.status !== 'archived' && (
                                                        <Button
                                                            variant="ghost"
                                                            size="icon"
                                                            className="size-8 text-destructive hover:bg-rose-50 hover:text-destructive"
                                                            onClick={() => setArchivingTeacher(row)}
                                                            title={isAr ? 'أرشفة / حذف' : 'Archive'}
                                                        >
                                                            <Trash2 className="h-4 w-4" />
                                                        </Button>
                                                    )}
                                                </div>
                                            </TableCell>
                                        </TableRow>
                                    ))
                                )}
                            </TableBody>
                        </Table>
                    </div>
                    <div className="border-t p-4">
                        <PaginationBar paginator={teachers} />
                    </div>
                </CardContent>
            </Card>

            {/* Assigned Classes & Subjects Detail Modal */}
            <Dialog open={classesModalTeacher !== null} onOpenChange={(open) => !open && setClassesModalTeacher(null)}>
                <DialogContent className="max-h-[90dvh] overflow-y-auto sm:max-w-lg">
                    <DialogHeader>
                        <DialogTitle className="flex items-center gap-2 text-base">
                            {classesModalTeacher && (
                                <UserAvatar
                                    src={classesModalTeacher.avatar_url ?? classesModalTeacher.user?.avatar_url}
                                    name={teacherDisplayName(classesModalTeacher)}
                                    size="xs"
                                />
                            )}
                            <span>{classesModalTeacher ? teacherDisplayName(classesModalTeacher) : ''}</span>
                        </DialogTitle>
                        <DialogDescription>
                            {isAr
                                ? 'جميع المواد والفصول المسندة للمعلم خلال العام الدراسي الحالي.'
                                : 'All subjects and classes assigned to this teacher for the selected academic year.'}
                        </DialogDescription>
                    </DialogHeader>
                    {classesModalTeacher && (
                        <div className="space-y-4">
                            <div>
                                <p className="mb-2 text-xs font-semibold text-muted-foreground">
                                    {isAr ? `المواد (${classesModalTeacher.workload.subjects.length})` : `Subjects (${classesModalTeacher.workload.subjects.length})`}
                                </p>
                                <div className="flex flex-wrap gap-1.5">
                                    {classesModalTeacher.workload.subjects.map((s) => (
                                        <Badge key={s.id} variant="outline" className="border-indigo-200 bg-indigo-50 text-xs text-indigo-800">
                                            {localized(s)}
                                        </Badge>
                                    ))}
                                </div>
                            </div>
                            <div className="border-t pt-3">
                                <p className="mb-2 text-xs font-semibold text-muted-foreground">
                                    {isAr ? `الفصول المسندة (${classesModalTeacher.workload.classes.length})` : `Assigned Classes (${classesModalTeacher.workload.classes.length})`}
                                </p>
                                <div className="grid grid-cols-1 gap-1.5 sm:grid-cols-2">
                                    {classesModalTeacher.workload.classes.map((c) => (
                                        <div key={c.id} className="rounded-md border bg-muted/20 px-3 py-1.5 text-xs font-medium">
                                            {localized(c)}
                                        </div>
                                    ))}
                                </div>
                            </div>
                        </div>
                    )}
                    <DialogFooter>
                        <Button variant="outline" size="sm" onClick={() => setClassesModalTeacher(null)}>
                            {isAr ? 'إغلاق' : 'Close'}
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>

            {/* Quick Edit Dialog */}
            <Dialog open={editingTeacher !== null} onOpenChange={(open) => !open && setEditingTeacher(null)}>
                <DialogContent className="max-h-[90dvh] overflow-y-auto">
                    <DialogHeader>
                        <DialogTitle>{isAr ? 'تعديل بيانات المعلم' : 'Edit Teacher Profile'}</DialogTitle>
                        <DialogDescription>
                            {isAr
                                ? 'تعديل الاسم والمسمى الوظيفي وحالة المعلم.'
                                : 'Update teacher display names, job title, and active status.'}
                        </DialogDescription>
                    </DialogHeader>
                    <form onSubmit={submitEdit} className="space-y-4">
                        <div className="grid gap-3 sm:grid-cols-2">
                            <div className="space-y-1.5">
                                <Label>{isAr ? 'الاسم الأول (EN)' : 'First Name (EN)'}</Label>
                                <Input
                                    value={editForm.data.first_name_en}
                                    onChange={(e) => editForm.setData('first_name_en', e.target.value)}
                                    required
                                />
                            </div>
                            <div className="space-y-1.5">
                                <Label>{isAr ? 'الاسم الأخير (EN)' : 'Last Name (EN)'}</Label>
                                <Input
                                    value={editForm.data.last_name_en}
                                    onChange={(e) => editForm.setData('last_name_en', e.target.value)}
                                    required
                                />
                            </div>
                            <div className="space-y-1.5">
                                <Label>{isAr ? 'الاسم الأول (AR)' : 'First Name (AR)'}</Label>
                                <Input
                                    value={editForm.data.first_name_ar}
                                    onChange={(e) => editForm.setData('first_name_ar', e.target.value)}
                                />
                            </div>
                            <div className="space-y-1.5">
                                <Label>{isAr ? 'الاسم الأخير (AR)' : 'Last Name (AR)'}</Label>
                                <Input
                                    value={editForm.data.last_name_ar}
                                    onChange={(e) => editForm.setData('last_name_ar', e.target.value)}
                                />
                            </div>
                        </div>

                        <div className="grid gap-3 sm:grid-cols-2">
                            <div className="space-y-1.5">
                                <Label>{isAr ? 'المسمى الوظيفي (EN)' : 'Job Title (EN)'}</Label>
                                <Input
                                    value={editForm.data.job_title_en}
                                    onChange={(e) => editForm.setData('job_title_en', e.target.value)}
                                />
                            </div>
                            <div className="space-y-1.5">
                                <Label>{isAr ? 'الحالة' : 'Status'}</Label>
                                <Select
                                    value={editForm.data.status}
                                    onValueChange={(v) => editForm.setData('status', v)}
                                >
                                    <SelectTrigger>
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="active">{isAr ? 'نشط' : 'Active'}</SelectItem>
                                        <SelectItem value="on_leave">{isAr ? 'في إجازة' : 'On Leave'}</SelectItem>
                                        <SelectItem value="suspended">{isAr ? 'موقوف' : 'Suspended'}</SelectItem>
                                        <SelectItem value="archived">{isAr ? 'مؤرشف' : 'Archived'}</SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>
                        </div>

                        <DialogFooter>
                            <Button type="button" variant="outline" onClick={() => setEditingTeacher(null)}>
                                {isAr ? 'إلغاء' : 'Cancel'}
                            </Button>
                            <Button type="submit" disabled={editForm.processing}>
                                {isAr ? 'حفظ التغييرات' : 'Save Changes'}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            {/* Archive Confirmation Dialog */}
            <Dialog open={archivingTeacher !== null} onOpenChange={(open) => !open && setArchivingTeacher(null)}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>{isAr ? 'أرشفة ملف المعلم' : 'Archive Teacher Profile'}</DialogTitle>
                        <DialogDescription>
                            {isAr
                                ? 'سيتم أرشفة ملف المعلم مع الحفاظ الكامل على حساب المستخدم والتاريخ الأكاديمي.'
                                : 'This will archive the teacher profile while preserving their User account and historical academic records.'}
                        </DialogDescription>
                    </DialogHeader>
                    <DialogFooter>
                        <Button variant="outline" onClick={() => setArchivingTeacher(null)} disabled={archivingBusy}>
                            {isAr ? 'إلغاء' : 'Cancel'}
                        </Button>
                        <Button variant="destructive" onClick={confirmArchive} disabled={archivingBusy}>
                            {isAr ? 'تأكيد الأرشفة' : 'Confirm Archive'}
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </div>
    );
}
