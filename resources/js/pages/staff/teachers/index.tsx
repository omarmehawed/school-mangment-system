import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    AlertTriangle,
    Archive,
    BookOpen,
    Calendar,
    CheckCircle2,
    Clock,
    Edit3,
    Eye,
    Filter,
    GraduationCap,
    Plus,
    RotateCcw,
    Search,
    UserCheck,
    Users,
} from 'lucide-react';
import { useState } from 'react';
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
    branch: NamedOption | null;
    department: NamedOption | null;
    user: { id: number; name: string; email: string | null; username: string } | null;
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
    teachers: {
        data: TeacherRow[];
        current_page: number;
        last_page: number;
        total: number;
        links: { url: string | null; label: string; active: boolean }[];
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

    useBreadcrumbs([
        { title: isAr ? 'الموظفون والمعلمون' : 'Staff & Teachers', href: '/staff' },
        { title: isAr ? 'إدارة المعلمين' : 'Teachers Management', href: '/staff/teachers' },
    ]);

    const [search, setSearch] = useState(filters.search ?? '');
    const [editingTeacher, setEditingTeacher] = useState<TeacherRow | null>(null);
    const [archivingTeacher, setArchivingTeacher] = useState<TeacherRow | null>(null);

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
        router.delete(`/staff/teachers/${archivingTeacher.id}/archive`, {
            preserveScroll: true,
            onSuccess: () => setArchivingTeacher(null),
        });
    };

    const filteredClasses = options.classes.filter((c) => {
        if (filters.grade_level_id && c.grade_level_id !== filters.grade_level_id) return false;
        if (filters.branch_id && c.branch_id !== filters.branch_id) return false;
        return true;
    });

    const workloadBadge = (status: TeacherRow['workload']['workload_status']) => {
        switch (status) {
            case 'overloaded':
                return <Badge className="bg-red-100 text-red-800 hover:bg-red-100">{isAr ? 'عبء زائد' : 'Overloaded'}</Badge>;
            case 'high':
                return <Badge className="bg-amber-100 text-amber-800 hover:bg-amber-100">{isAr ? 'مرتفع' : 'High Load'}</Badge>;
            case 'normal':
                return <Badge className="bg-emerald-100 text-emerald-800 hover:bg-emerald-100">{isAr ? 'متوازن' : 'Balanced'}</Badge>;
            default:
                return <Badge variant="outline">{isAr ? 'غير مكلف' : 'Unassigned'}</Badge>;
        }
    };

    const statusBadge = (status: string) => {
        if (status === 'active') {
            return <Badge className="bg-emerald-100 text-emerald-800 hover:bg-emerald-100">{isAr ? 'نشط' : 'Active'}</Badge>;
        }
        if (status === 'archived') {
            return <Badge variant="secondary">{isAr ? 'مؤرشف' : 'Archived'}</Badge>;
        }
        return <Badge variant="outline">{status}</Badge>;
    };

    return (
        <div className="space-y-6">
            <Head title={isAr ? 'إدارة المعلمين' : 'Teachers Management'} />

            {/* Header */}
            <div className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 className="text-2xl font-bold tracking-tight text-foreground">
                        {isAr ? 'إدارة المعلمين والنصاب التدريسي' : 'Teachers Management & Workload'}
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        {isAr
                            ? 'دليل المعلمين، التصفية حسب العام الدراسي والمادة والصف والفصل، ومتابعة النصاب الأسبوعي.'
                            : 'Comprehensive teachers directory with academic-year, subject, grade, and class filtering plus weekly workload tracking.'}
                    </p>
                </div>

                <div className="flex flex-wrap items-center gap-2">
                    {can.manage_assignments && (
                        <Button variant="outline" asChild>
                            <Link href="/staff/teaching-assignments">
                                <BookOpen className="me-2 h-4 w-4" />
                                {isAr ? 'التكليفات التدريسية' : 'Teaching Assignments'}
                            </Link>
                        </Button>
                    )}
                    {can.create && (
                        <Button asChild>
                            <Link href="/staff/create?staff_type=teacher">
                                <Plus className="me-2 h-4 w-4" />
                                {isAr ? 'إضافة معلم' : 'Add Teacher'}
                            </Link>
                        </Button>
                    )}
                </div>
            </div>

            {/* KPI Dashboard */}
            <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-6">
                <Card className="bg-white">
                    <CardContent className="pt-5">
                        <div className="flex items-center justify-between">
                            <span className="text-xs font-medium text-muted-foreground">
                                {isAr ? 'إجمالي المعلمين' : 'Total Teachers'}
                            </span>
                            <Users className="h-4 w-4 text-primary" />
                        </div>
                        <p className="mt-2 text-2xl font-bold">{kpis.total_teachers}</p>
                    </CardContent>
                </Card>

                <Card className="bg-white">
                    <CardContent className="pt-5">
                        <div className="flex items-center justify-between">
                            <span className="text-xs font-medium text-muted-foreground">
                                {isAr ? 'معلمون نشطون' : 'Active'}
                            </span>
                            <CheckCircle2 className="h-4 w-4 text-emerald-600" />
                        </div>
                        <p className="mt-2 text-2xl font-bold text-emerald-700">{kpis.active_teachers}</p>
                    </CardContent>
                </Card>

                <Card className="bg-white">
                    <CardContent className="pt-5">
                        <div className="flex items-center justify-between">
                            <span className="text-xs font-medium text-muted-foreground">
                                {isAr ? 'مكلفون هذا العام' : 'Assigned (Year)'}
                            </span>
                            <UserCheck className="h-4 w-4 text-sky-600" />
                        </div>
                        <p className="mt-2 text-2xl font-bold text-sky-700">{kpis.assigned_this_year}</p>
                    </CardContent>
                </Card>

                <Card className="bg-white">
                    <CardContent className="pt-5">
                        <div className="flex items-center justify-between">
                            <span className="text-xs font-medium text-muted-foreground">
                                {isAr ? 'غير مكلفين' : 'Unassigned'}
                            </span>
                            <GraduationCap className="h-4 w-4 text-amber-600" />
                        </div>
                        <p className="mt-2 text-2xl font-bold text-amber-700">{kpis.unassigned_this_year}</p>
                    </CardContent>
                </Card>

                <Card className="bg-white">
                    <CardContent className="pt-5">
                        <div className="flex items-center justify-between">
                            <span className="text-xs font-medium text-muted-foreground">
                                {isAr ? 'عبء زائد' : 'Overloaded'}
                            </span>
                            <AlertTriangle className="h-4 w-4 text-red-600" />
                        </div>
                        <p className="mt-2 text-2xl font-bold text-red-700">{kpis.overloaded_teachers}</p>
                    </CardContent>
                </Card>

                <Card className="bg-white">
                    <CardContent className="pt-5">
                        <div className="flex items-center justify-between">
                            <span className="text-xs font-medium text-muted-foreground">
                                {isAr ? 'الحصص الأسبوعية' : 'Weekly Periods'}
                            </span>
                            <Clock className="h-4 w-4 text-violet-600" />
                        </div>
                        <p className="mt-2 text-2xl font-bold text-violet-700">{kpis.total_weekly_periods}</p>
                    </CardContent>
                </Card>
            </div>

            {/* Filters Card */}
            <Card className="bg-white">
                <CardHeader className="pb-3">
                    <div className="flex items-center justify-between">
                        <CardTitle className="flex items-center gap-2 text-base">
                            <Filter className="h-4 w-4 text-primary" />
                            {isAr ? 'تصفية وبحث المعلمين' : 'Filter & Search Teachers'}
                        </CardTitle>
                        <Button variant="ghost" size="sm" onClick={resetFilters}>
                            <RotateCcw className="me-1.5 h-3.5 w-3.5" />
                            {isAr ? 'إعادة ضبط' : 'Reset'}
                        </Button>
                    </div>
                </CardHeader>
                <CardContent className="space-y-3">
                    <div className="grid gap-3 md:grid-cols-4">
                        <div className="relative md:col-span-2">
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

                        <Select
                            value={filters.academic_year_id ? String(filters.academic_year_id) : 'all'}
                            onValueChange={(v) => applyFilters({ academic_year_id: v, school_class_id: null })}
                        >
                            <SelectTrigger>
                                <Calendar className="me-2 h-4 w-4 text-muted-foreground" />
                                <SelectValue placeholder={isAr ? 'العام الدراسي' : 'Academic Year'} />
                            </SelectTrigger>
                            <SelectContent>
                                {options.academicYears.map((y) => (
                                    <SelectItem key={y.id} value={String(y.id)}>
                                        {localized(y)} {y.is_current ? (isAr ? '(الحالي)' : '(Current)') : ''}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>

                        <Button onClick={() => applyFilters({ search })} variant="secondary">
                            <Search className="me-2 h-4 w-4" />
                            {isAr ? 'بحث' : 'Search'}
                        </Button>
                    </div>

                    <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-6">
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

                        <Select
                            value={filters.department_id ? String(filters.department_id) : 'all'}
                            onValueChange={(v) => applyFilters({ department_id: v })}
                        >
                            <SelectTrigger>
                                <SelectValue placeholder={isAr ? 'القسم الأكاديمي' : 'All Departments'} />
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
                                <SelectValue placeholder={isAr ? 'المادة' : 'All Subjects'} />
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
                                <SelectValue placeholder={isAr ? 'الصف الدراسي' : 'All Grades'} />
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
                                <SelectValue placeholder={isAr ? 'الفصل' : 'All Classes'} />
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

                        <Select
                            value={filters.status ?? 'all'}
                            onValueChange={(v) => applyFilters({ status: v })}
                        >
                            <SelectTrigger>
                                <SelectValue placeholder={isAr ? 'الحالة' : 'All Statuses'} />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="all">{isAr ? 'كل الحالات' : 'All Statuses'}</SelectItem>
                                <SelectItem value="active">{isAr ? 'نشط' : 'Active'}</SelectItem>
                                <SelectItem value="on_leave">{isAr ? 'في إجازة' : 'On Leave'}</SelectItem>
                                <SelectItem value="suspended">{isAr ? 'موقوف' : 'Suspended'}</SelectItem>
                                <SelectItem value="archived">{isAr ? 'مؤرشف' : 'Archived'}</SelectItem>
                            </SelectContent>
                        </Select>
                    </div>
                </CardContent>
            </Card>

            {/* Teachers Table */}
            <Card className="bg-white">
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
                                <TableRow>
                                    <TableHead>{isAr ? 'المعلم' : 'Teacher'}</TableHead>
                                    <TableHead>{isAr ? 'الفرع / القسم' : 'Branch & Dept'}</TableHead>
                                    <TableHead>{isAr ? 'المواد' : 'Subjects'}</TableHead>
                                    <TableHead>{isAr ? 'الصفوف والفصول' : 'Grades & Classes'}</TableHead>
                                    <TableHead>{isAr ? 'النصاب الأسبوعي' : 'Weekly Workload'}</TableHead>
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
                                        <TableRow key={row.id}>
                                            <TableCell>
                                                <div className="space-y-0.5">
                                                    <div className="font-semibold text-foreground">
                                                        {isAr && row.full_name_ar ? row.full_name_ar : row.full_name_en}
                                                    </div>
                                                    <div className="flex items-center gap-2 text-xs text-muted-foreground">
                                                        <span dir="ltr">{row.employee_number}</span>
                                                        {row.user?.email && <span dir="ltr">· {row.user.email}</span>}
                                                    </div>
                                                </div>
                                            </TableCell>
                                            <TableCell>
                                                <div className="text-sm">
                                                    {row.branch ? localized(row.branch) : '—'}
                                                </div>
                                                <div className="text-xs text-muted-foreground">
                                                    {row.department ? localized(row.department) : '—'}
                                                </div>
                                            </TableCell>
                                            <TableCell>
                                                <div className="flex flex-wrap gap-1">
                                                    {row.workload.subjects.length > 0 ? (
                                                        row.workload.subjects.map((s) => (
                                                            <Badge key={s.id} variant="secondary" className="text-xs">
                                                                {localized(s)}
                                                            </Badge>
                                                        ))
                                                    ) : (
                                                        <span className="text-xs text-muted-foreground">—</span>
                                                    )}
                                                </div>
                                            </TableCell>
                                            <TableCell>
                                                <div className="flex flex-wrap gap-1">
                                                    {row.workload.classes.length > 0 ? (
                                                        row.workload.classes.map((c) => (
                                                            <Badge key={c.id} variant="outline" className="text-xs">
                                                                {localized(c)}
                                                            </Badge>
                                                        ))
                                                    ) : (
                                                        <span className="text-xs text-muted-foreground">—</span>
                                                    )}
                                                </div>
                                            </TableCell>
                                            <TableCell>
                                                <div className="space-y-1">
                                                    <div className="flex items-center gap-2">
                                                        <span className="text-sm font-medium">
                                                            {row.workload.weekly_periods} / {row.workload.max_weekly_periods}
                                                        </span>
                                                        {workloadBadge(row.workload.workload_status)}
                                                    </div>
                                                    {row.workload.conflict_count > 0 && (
                                                        <span className="inline-flex items-center gap-1 text-xs font-medium text-red-600">
                                                            <AlertTriangle className="h-3 w-3" />
                                                            {row.workload.conflict_count} {isAr ? 'تعارض' : 'conflict(s)'}
                                                        </span>
                                                    )}
                                                </div>
                                            </TableCell>
                                            <TableCell>{statusBadge(row.status)}</TableCell>
                                            <TableCell className="text-end">
                                                <div className="flex items-center justify-end gap-1">
                                                    <Button variant="ghost" size="icon" asChild title={isAr ? 'عرض الملف' : 'View Profile'}>
                                                        <Link href={`/staff/${row.id}`}>
                                                            <Eye className="h-4 w-4" />
                                                        </Link>
                                                    </Button>
                                                    {can.update && (
                                                        <Button
                                                            variant="ghost"
                                                            size="icon"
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
                                                            className="text-destructive hover:text-destructive"
                                                            onClick={() => setArchivingTeacher(row)}
                                                            title={isAr ? 'أرشفة' : 'Archive'}
                                                        >
                                                            <Archive className="h-4 w-4" />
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
                </CardContent>
            </Card>

            {/* Quick Edit Dialog */}
            <Dialog open={editingTeacher !== null} onOpenChange={(open) => !open && setEditingTeacher(null)}>
                <DialogContent>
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
                        <Button variant="outline" onClick={() => setArchivingTeacher(null)}>
                            {isAr ? 'إلغاء' : 'Cancel'}
                        </Button>
                        <Button variant="destructive" onClick={confirmArchive}>
                            {isAr ? 'تأكيد الأرشفة' : 'Confirm Archive'}
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </div>
    );
}
