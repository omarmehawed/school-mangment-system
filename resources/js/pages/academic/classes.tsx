import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import { Copy, DoorOpen, Eye, Layers, Pencil, Plus, Search, Users } from 'lucide-react';
import { useMemo, useState } from 'react';
import type { FormEvent } from 'react';
import { FormDialog } from '@/components/forms/form-dialog';
import { FormField } from '@/components/forms/form-field';
import { PageHeader } from '@/components/shared/page-header';
import { StatusBadge } from '@/components/shared/status-badge';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useInstantSearch } from '@/hooks/use-instant-search';
import { useResourceDialog } from '@/hooks/use-resource-dialog';
import { useLocale } from '@/lib/i18n';

type ClassRow = {
    id: number;
    academic_year_id: number;
    branch_id: number;
    grade_level_id: number;
    classroom_id: number | null;
    name_en: string;
    name_ar: string;
    code: string;
    section_name: string;
    capacity: number;
    students_count: number;
    status: string;
    notes: string | null;
    academic_year?: { id: number; name_en: string; name_ar?: string };
    branch?: { id: number; name_en: string; name_ar?: string };
    grade_level?: { id: number; name_en: string; name_ar?: string; stage?: { name_en: string; name_ar?: string } };
    classroom?: { id: number; name: string; code: string; building: string | null; floor: string | null; capacity: number } | null;
};

type Props = {
    classes: {
        data: ClassRow[];
        total: number;
        current_page: number;
        last_page: number;
        links: { url: string | null; label: string; active: boolean }[];
    };
    stats: {
        total_classes: number;
        active_classes: number;
        total_capacity: number;
        occupied_seats: number;
        available_seats: number;
        without_classroom: number;
    };
    academicYears: { id: number; name_en: string; name_ar?: string; status?: string; is_current?: boolean }[];
    branches: { id: number; name_en: string; name_ar?: string; is_default?: boolean }[];
    stages: { id: number; name_en: string; name_ar?: string }[];
    gradeLevels: { id: number; educational_stage_id: number; name_en: string; name_ar?: string; code: string; default_capacity: number }[];
    classrooms: { id: number; branch_id: number; name: string; code: string; building: string | null; floor: string | null; capacity: number }[];
    statuses: string[];
    filters: {
        search: string;
        academic_year_id: string | number;
        branch_id: string | number;
        educational_stage_id: string | number;
        grade_level_id: string | number;
        classroom_id: string | number;
        status: string;
    };
};

type BulkPreviewRow = {
    name_en: string;
    name_ar: string;
    code: string;
    section_name: string;
    capacity: number;
    exists: boolean;
};

export default function AcademicClassesPage({
    classes,
    stats,
    academicYears,
    branches,
    stages,
    gradeLevels,
    classrooms,
    statuses,
    filters,
}: Props) {
    const { t, locale, localized, formatNumber } = useLocale();
    const isAr = locale === 'ar';
    const { academicYearContext } = usePage<{ academicYearContext?: { is_historical_read_only?: boolean } }>().props;
    const isReadOnly = Boolean(academicYearContext?.is_historical_read_only);
    const hasMultipleBranches = branches.length > 1;
    const defaultBranchId = String(branches[0]?.id ?? '');
    const defaultYearId = String(filters.academic_year_id || academicYears[0]?.id || '');

    const [search, setSearch] = useState(filters.search ?? '');
    const [yearFilter, setYearFilter] = useState(String(filters.academic_year_id ?? ''));
    const [branchFilter, setBranchFilter] = useState(String(filters.branch_id ?? ''));
    const [stageFilter, setStageFilter] = useState(String(filters.educational_stage_id ?? ''));
    const [gradeFilter, setGradeFilter] = useState(String(filters.grade_level_id ?? ''));
    const [classroomFilter, setClassroomFilter] = useState(String(filters.classroom_id ?? ''));
    const [statusFilter, setStatusFilter] = useState(filters.status ?? '');

    useInstantSearch('/academic/classes', {
        search,
        academic_year_id: yearFilter,
        branch_id: branchFilter,
        educational_stage_id: stageFilter,
        grade_level_id: gradeFilter,
        classroom_id: classroomFilter,
        status: statusFilter,
    });

    // Dialog 1: Create / Edit single class
    const classDialog = useResourceDialog<ClassRow>();
    const classForm = useForm({
        academic_year_id: defaultYearId,
        branch_id: defaultBranchId,
        grade_level_id: String(gradeLevels[0]?.id ?? ''),
        classroom_id: '',
        name_ar: '',
        name_en: '',
        section_name: 'A',
        code: '',
        capacity: 30,
        status: 'active',
        notes: '',
    });

    // Dialog 2: Bulk Generate Classes
    const bulkDialog = useResourceDialog();
    const [sectionsText, setSectionsText] = useState('A, B, C');
    const [bulkPreview, setBulkPreview] = useState<BulkPreviewRow[]>([]);
    const [bulkSubmitting, setBulkSubmitting] = useState(false);
    const bulkForm = useForm({
        academic_year_id: defaultYearId,
        branch_id: defaultBranchId,
        grade_level_id: String(gradeLevels[0]?.id ?? ''),
        capacity: 30,
    });

    // Dialog 3: Copy Structure From Previous Year
    const copyDialog = useResourceDialog();
    const copyForm = useForm({
        source_academic_year_id: String(academicYears[1]?.id ?? academicYears[0]?.id ?? ''),
        target_academic_year_id: defaultYearId,
        branch_id: defaultBranchId,
    });

    const openCreateClass = () => {
        classForm.setData({
            academic_year_id: yearFilter || defaultYearId,
            branch_id: branchFilter || defaultBranchId,
            grade_level_id: gradeFilter || String(gradeLevels[0]?.id ?? ''),
            classroom_id: '',
            name_ar: '',
            name_en: '',
            section_name: 'A',
            code: '',
            capacity: gradeLevels[0]?.default_capacity ?? 30,
            status: 'active',
            notes: '',
        });
        classDialog.openCreate();
    };

    const openEditClass = (row: ClassRow) => {
        classForm.setData({
            academic_year_id: String(row.academic_year_id),
            branch_id: String(row.branch_id),
            grade_level_id: String(row.grade_level_id),
            classroom_id: row.classroom_id ? String(row.classroom_id) : '',
            name_ar: row.name_ar,
            name_en: row.name_en,
            section_name: row.section_name,
            code: row.code,
            capacity: row.capacity,
            status: row.status,
            notes: row.notes ?? '',
        });
        classDialog.openEdit(row);
    };

    const submitClass = (e: FormEvent) => {
        e.preventDefault();
        if (classDialog.editingItem) {
            classForm.put(`/academic/classes/${classDialog.editingItem.id}`, {
                onSuccess: () => classDialog.close(),
            });
            return;
        }
        classForm.post('/academic/classes', {
            onSuccess: () => classDialog.close(),
        });
    };

    const previewBulk = async () => {
        const sections = sectionsText
            .split(',')
            .map((s) => s.trim())
            .filter(Boolean);
        if (sections.length === 0) return;

        const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
        const res = await fetch('/academic/classes/bulk/preview', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrf,
            },
            body: JSON.stringify({ ...bulkForm.data, sections }),
        });
        if (res.ok) {
            const payload = (await res.json()) as { preview: BulkPreviewRow[] };
            setBulkPreview(payload.preview ?? []);
        }
    };

    const submitBulk = (e: FormEvent) => {
        e.preventDefault();
        const sections = sectionsText
            .split(',')
            .map((s) => s.trim())
            .filter(Boolean);
        setBulkSubmitting(true);
        router.post(
            '/academic/classes/bulk',
            { ...bulkForm.data, sections },
            {
                onSuccess: () => {
                    setBulkPreview([]);
                    bulkDialog.close();
                },
                onFinish: () => setBulkSubmitting(false),
            },
        );
    };

    const submitCopy = (e: FormEvent) => {
        e.preventDefault();
        copyForm.post('/academic/classes/copy-year', {
            onSuccess: () => copyDialog.close(),
        });
    };

    const availableClassroomsForBranch = useMemo(
        () => classrooms.filter((r) => !classForm.data.branch_id || String(r.branch_id) === String(classForm.data.branch_id)),
        [classrooms, classForm.data.branch_id],
    );

    const filteredGradesForFilter = useMemo(
        () => (stageFilter ? gradeLevels.filter((g) => String(g.educational_stage_id) === stageFilter) : gradeLevels),
        [gradeLevels, stageFilter],
    );

    useBreadcrumbs([
        { title: t('academic.section'), href: '/academic' },
        { title: t('academic.classes.title'), href: '/academic/classes' },
    ]);

    return (
        <>
            <Head title={t('academic.classes.title')} />
            <div className="mb-4 inline-flex items-center gap-1 rounded-xl border bg-muted/40 p-1">
                <Link
                    href="/academic/classes"
                    className="inline-flex items-center gap-2 rounded-lg bg-background px-3.5 py-1.5 text-sm font-medium text-foreground shadow-xs"
                >
                    <Users className="size-4" />
                    {t('navigation.academic_classes')}
                </Link>
                <Link
                    href="/academic/classrooms"
                    className="inline-flex items-center gap-2 rounded-lg px-3.5 py-1.5 text-sm font-medium text-muted-foreground transition hover:text-foreground"
                >
                    <DoorOpen className="size-4" />
                    {t('navigation.classrooms')}
                </Link>
            </div>
            <PageHeader
                title={t('academic.classes.title')}
                description={t('academic.classes.description')}
                actions={
                    <div className="flex flex-wrap gap-2">
                        <Button variant="outline" disabled={isReadOnly} onClick={copyDialog.openCreate}>
                            <Copy className="size-4" />
                            {isAr ? 'نسخ الهيكل من عام سابق' : 'Copy From Previous Year'}
                        </Button>
                        <Button variant="outline" disabled={isReadOnly} onClick={bulkDialog.openCreate}>
                            <Layers className="size-4" />
                            {t('academic.classes.bulk_create')}
                        </Button>
                        <Button disabled={isReadOnly} onClick={openCreateClass}>
                            <Plus className="size-4" />
                            {isAr ? 'إضافة فصل دراسي' : 'Add Academic Class'}
                        </Button>
                    </div>
                }
            />

            {/* Summary Cards */}
            <div className="mb-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-6">
                <Card>
                    <CardContent className="pt-4">
                        <div className="text-xs text-muted-foreground">{isAr ? 'إجمالي الفصول' : 'Total Classes'}</div>
                        <div className="text-2xl font-bold">{formatNumber(stats.total_classes)}</div>
                    </CardContent>
                </Card>
                <Card>
                    <CardContent className="pt-4">
                        <div className="text-xs text-muted-foreground">{isAr ? 'الفصول النشطة' : 'Active Classes'}</div>
                        <div className="text-2xl font-bold text-emerald-600">{formatNumber(stats.active_classes)}</div>
                    </CardContent>
                </Card>
                <Card>
                    <CardContent className="pt-4">
                        <div className="text-xs text-muted-foreground">{isAr ? 'السعة الإجمالية' : 'Total Capacity'}</div>
                        <div className="text-2xl font-bold">{formatNumber(stats.total_capacity)}</div>
                    </CardContent>
                </Card>
                <Card>
                    <CardContent className="pt-4">
                        <div className="text-xs text-muted-foreground">{isAr ? 'المقاعد المشغولة' : 'Occupied Seats'}</div>
                        <div className="flex items-center gap-1.5 text-2xl font-bold text-blue-600">
                            <Users className="size-5" />
                            {formatNumber(stats.occupied_seats)}
                        </div>
                    </CardContent>
                </Card>
                <Card>
                    <CardContent className="pt-4">
                        <div className="text-xs text-muted-foreground">{isAr ? 'المقاعد المتاحة' : 'Available Seats'}</div>
                        <div className="text-2xl font-bold">{formatNumber(stats.available_seats)}</div>
                    </CardContent>
                </Card>
                <Card>
                    <CardContent className="pt-4">
                        <div className="text-xs text-muted-foreground">{isAr ? 'بدون قاعة دراسية' : 'Without Classroom'}</div>
                        <div className="flex items-center gap-1.5 text-2xl font-bold text-amber-600">
                            <DoorOpen className="size-5" />
                            {formatNumber(stats.without_classroom)}
                        </div>
                    </CardContent>
                </Card>
            </div>

            {/* Filter Toolbar */}
            <Card className="mb-4">
                <CardContent className="grid gap-2 pt-4 sm:grid-cols-2 lg:grid-cols-7">
                    <div className="relative lg:col-span-2">
                        <Search className="pointer-events-none absolute top-2.5 left-2.5 size-4 text-muted-foreground" />
                        <Input
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            placeholder={isAr ? 'بحث بالاسم أو الشعبة أو الكود...' : 'Search by class, section, code...'}
                            className="pl-8"
                        />
                    </div>
                    <select
                        value={yearFilter}
                        onChange={(e) => setYearFilter(e.target.value)}
                        className="h-9 rounded-md border bg-background px-2 text-sm"
                    >
                        <option value="">{isAr ? 'كل الأعوام الدراسية' : 'All Academic Years'}</option>
                        {academicYears.map((y) => (
                            <option key={y.id} value={y.id}>
                                {localized(y)}
                            </option>
                        ))}
                    </select>
                    {hasMultipleBranches && (
                        <select
                            value={branchFilter}
                            onChange={(e) => setBranchFilter(e.target.value)}
                            className="h-9 rounded-md border bg-background px-2 text-sm"
                        >
                            <option value="">{isAr ? 'كل الفروع' : 'All Branches'}</option>
                            {branches.map((b) => (
                                <option key={b.id} value={b.id}>
                                    {localized(b)}
                                </option>
                            ))}
                        </select>
                    )}
                    <select
                        value={stageFilter}
                        onChange={(e) => {
                            setStageFilter(e.target.value);
                            setGradeFilter('');
                        }}
                        className="h-9 rounded-md border bg-background px-2 text-sm"
                    >
                        <option value="">{isAr ? 'كل المراحل' : 'All Stages'}</option>
                        {stages.map((s) => (
                            <option key={s.id} value={s.id}>
                                {localized(s)}
                            </option>
                        ))}
                    </select>
                    <select
                        value={gradeFilter}
                        onChange={(e) => setGradeFilter(e.target.value)}
                        className="h-9 rounded-md border bg-background px-2 text-sm"
                    >
                        <option value="">{isAr ? 'كل الصفوف' : 'All Grades'}</option>
                        {filteredGradesForFilter.map((g) => (
                            <option key={g.id} value={g.id}>
                                {localized(g)}
                            </option>
                        ))}
                    </select>
                    <select
                        value={classroomFilter}
                        onChange={(e) => setClassroomFilter(e.target.value)}
                        className="h-9 rounded-md border bg-background px-2 text-sm"
                    >
                        <option value="">{isAr ? 'كل القاعات' : 'All Classrooms'}</option>
                        {classrooms.map((r) => (
                            <option key={r.id} value={r.id}>
                                {r.name} ({r.code})
                            </option>
                        ))}
                    </select>
                    <select
                        value={statusFilter}
                        onChange={(e) => setStatusFilter(e.target.value)}
                        className="h-9 rounded-md border bg-background px-2 text-sm"
                    >
                        <option value="">{isAr ? 'كل الحالات' : 'All Statuses'}</option>
                        {statuses.map((s) => (
                            <option key={s} value={s}>
                                {s}
                            </option>
                        ))}
                    </select>
                </CardContent>
            </Card>

            {/* Classes Table */}
            <Card>
                <CardHeader>
                    <CardTitle>{t('academic.classes.list', { count: formatNumber(classes.total) })}</CardTitle>
                </CardHeader>
                <CardContent>
                    <div className="overflow-x-auto">
                        <table className="w-full text-sm">
                            <thead>
                                <tr className="border-b text-start text-xs text-muted-foreground">
                                    <th className="p-2 text-start">{isAr ? 'الفصل' : 'Class'}</th>
                                    <th className="p-2 text-start">{isAr ? 'الصف الدراسي' : 'Grade Level'}</th>
                                    <th className="p-2 text-start">{isAr ? 'العام الدراسي' : 'Academic Year'}</th>
                                    {hasMultipleBranches && <th className="p-2 text-start">{isAr ? 'الفرع' : 'Branch'}</th>}
                                    <th className="p-2 text-start">{isAr ? 'القاعة الدراسية' : 'Classroom'}</th>
                                    <th className="p-2 text-end">{isAr ? 'الطلاب' : 'Students'}</th>
                                    <th className="p-2 text-end">{isAr ? 'السعة' : 'Capacity'}</th>
                                    <th className="p-2 text-start">{isAr ? 'الحالة' : 'Status'}</th>
                                    <th className="p-2 text-end">{isAr ? 'إجراءات' : 'Actions'}</th>
                                </tr>
                            </thead>
                            <tbody>
                                {classes.data.length === 0 ? (
                                    <tr>
                                        <td colSpan={hasMultipleBranches ? 9 : 8} className="p-6 text-center text-muted-foreground">
                                            {t('common.no_data')}
                                        </td>
                                    </tr>
                                ) : (
                                    classes.data.map((c) => (
                                        <tr key={c.id} className="border-b hover:bg-muted/40">
                                            <td className="p-2">
                                                <div className="font-medium">{localized(c)}</div>
                                                <div className="flex items-center gap-1.5 text-xs text-muted-foreground">
                                                    <Badge variant="outline" className="text-[11px]">
                                                        {c.code}
                                                    </Badge>
                                                    <span>
                                                        {isAr ? 'شعبة' : 'Sec'} {c.section_name}
                                                    </span>
                                                </div>
                                            </td>
                                            <td className="p-2">
                                                <div>{localized(c.grade_level)}</div>
                                                {c.grade_level?.stage && (
                                                    <div className="text-xs text-muted-foreground">{localized(c.grade_level.stage)}</div>
                                                )}
                                            </td>
                                            <td className="p-2">{localized(c.academic_year)}</td>
                                            {hasMultipleBranches && <td className="p-2">{localized(c.branch)}</td>}
                                            <td className="p-2">
                                                {c.classroom ? (
                                                    <div>
                                                        <span className="font-medium">{c.classroom.name}</span>{' '}
                                                        <span className="text-xs text-muted-foreground">({c.classroom.code})</span>
                                                    </div>
                                                ) : (
                                                    <Badge variant="secondary">{isAr ? 'غير مخصص' : 'Unassigned'}</Badge>
                                                )}
                                            </td>
                                            <td className="p-2 text-end font-medium">{formatNumber(c.students_count)}</td>
                                            <td className="p-2 text-end">{formatNumber(c.capacity)}</td>
                                            <td className="p-2">
                                                <StatusBadge status={c.status} />
                                            </td>
                                            <td className="p-2 text-end">
                                                <div className="flex items-center justify-end gap-1.5">
                                                    <Button asChild size="sm" variant="outline" title={isAr ? 'عرض طلاب الفصل' : 'View Class Roster'}>
                                                        <Link href={`/academic/classes/${c.id}`}>
                                                            <Eye className="size-3.5 text-primary" />
                                                            {isAr ? 'الطلاب' : 'Roster'}
                                                        </Link>
                                                    </Button>
                                                    <Button
                                                        size="sm"
                                                        variant="outline"
                                                        disabled={isReadOnly}
                                                        onClick={() => openEditClass(c)}
                                                    >
                                                        <Pencil className="size-3.5" />
                                                        {isAr ? 'تعديل' : 'Edit'}
                                                    </Button>
                                                </div>
                                            </td>
                                        </tr>
                                    ))
                                )}
                            </tbody>
                        </table>
                    </div>

                    {classes.last_page > 1 && (
                        <div className="mt-4 flex flex-wrap items-center justify-end gap-1">
                            {classes.links.map((link, idx) =>
                                link.url ? (
                                    <Button key={idx} size="sm" variant={link.active ? 'default' : 'outline'} asChild>
                                        <Link href={link.url} dangerouslySetInnerHTML={{ __html: link.label }} />
                                    </Button>
                                ) : (
                                    <Button key={idx} size="sm" variant="ghost" disabled dangerouslySetInnerHTML={{ __html: link.label }} />
                                ),
                            )}
                        </div>
                    )}
                </CardContent>
            </Card>

            {/* Create / Edit Single Academic Class */}
            <FormDialog
                open={classDialog.isOpen}
                onOpenChange={classDialog.setOpen}
                title={
                    classDialog.editingItem
                        ? isAr
                            ? 'تعديل الفصل الدراسي'
                            : 'Edit Academic Class'
                        : isAr
                          ? 'إضافة فصل دراسي'
                          : 'Add Academic Class'
                }
                submitLabel={classDialog.editingItem ? t('actions.save') : t('actions.create')}
                processing={classForm.processing}
                isDirty={classForm.isDirty}
                onSubmit={submitClass}
            >
                <div className="grid gap-3 sm:grid-cols-2">
                    <FormField label={t('academic.offerings.academic_year')} required error={classForm.errors.academic_year_id}>
                        <select
                            value={classForm.data.academic_year_id}
                            onChange={(e) => classForm.setData('academic_year_id', e.target.value)}
                            className="h-9 rounded-md border bg-background px-3 text-sm"
                        >
                            {academicYears.map((y) => (
                                <option key={y.id} value={y.id}>
                                    {localized(y)}
                                </option>
                            ))}
                        </select>
                    </FormField>
                    {hasMultipleBranches && (
                        <FormField label={t('academic.offerings.branch')} required error={classForm.errors.branch_id}>
                            <select
                                value={classForm.data.branch_id}
                                onChange={(e) => {
                                    classForm.setData('branch_id', e.target.value);
                                    classForm.setData('classroom_id', '');
                                }}
                                className="h-9 rounded-md border bg-background px-3 text-sm"
                            >
                                {branches.map((b) => (
                                    <option key={b.id} value={b.id}>
                                        {localized(b)}
                                    </option>
                                ))}
                            </select>
                        </FormField>
                    )}
                </div>
                <div className="grid gap-3 sm:grid-cols-2">
                    <FormField label={t('academic.offerings.grade_level')} required error={classForm.errors.grade_level_id}>
                        <select
                            value={classForm.data.grade_level_id}
                            onChange={(e) => classForm.setData('grade_level_id', e.target.value)}
                            className="h-9 rounded-md border bg-background px-3 text-sm"
                        >
                            {gradeLevels.map((g) => (
                                <option key={g.id} value={g.id}>
                                    {localized(g)}
                                </option>
                            ))}
                        </select>
                    </FormField>
                    <FormField label={isAr ? 'القاعة الدراسية (اختياري)' : 'Assigned Classroom (Optional)'} error={classForm.errors.classroom_id}>
                        <select
                            value={classForm.data.classroom_id}
                            onChange={(e) => classForm.setData('classroom_id', e.target.value)}
                            className="h-9 rounded-md border bg-background px-3 text-sm"
                        >
                            <option value="">{isAr ? '— بدون قاعة —' : '— Unassigned —'}</option>
                            {availableClassroomsForBranch.map((r) => (
                                <option key={r.id} value={r.id}>
                                    {r.name} ({r.code}) · {isAr ? 'سعة' : 'Cap'} {r.capacity}
                                </option>
                            ))}
                        </select>
                    </FormField>
                </div>
                <div className="grid gap-3 sm:grid-cols-2">
                    <FormField label={t('common.name_ar')} required error={classForm.errors.name_ar}>
                        <Input value={classForm.data.name_ar} onChange={(e) => classForm.setData('name_ar', e.target.value)} required />
                    </FormField>
                    <FormField label={t('common.name_en')} required error={classForm.errors.name_en}>
                        <Input value={classForm.data.name_en} onChange={(e) => classForm.setData('name_en', e.target.value)} required />
                    </FormField>
                </div>
                <div className="grid gap-3 sm:grid-cols-3">
                    <FormField label={t('academic.classes.section_name')} required error={classForm.errors.section_name}>
                        <Input
                            value={classForm.data.section_name}
                            onChange={(e) => classForm.setData('section_name', e.target.value)}
                            placeholder="A"
                            required
                        />
                    </FormField>
                    <FormField label={t('common.code')} required error={classForm.errors.code}>
                        <Input value={classForm.data.code} onChange={(e) => classForm.setData('code', e.target.value)} required />
                    </FormField>
                    <FormField label={t('common.capacity')} required error={classForm.errors.capacity}>
                        <Input
                            type="number"
                            min={1}
                            value={classForm.data.capacity}
                            onChange={(e) => classForm.setData('capacity', Number(e.target.value))}
                            required
                        />
                    </FormField>
                </div>
                {classDialog.editingItem && (
                    <FormField label={isAr ? 'الحالة' : 'Status'} error={classForm.errors.status}>
                        <select
                            value={classForm.data.status}
                            onChange={(e) => classForm.setData('status', e.target.value)}
                            className="h-9 rounded-md border bg-background px-3 text-sm"
                        >
                            {statuses.map((s) => (
                                <option key={s} value={s}>
                                    {s}
                                </option>
                            ))}
                        </select>
                    </FormField>
                )}
                <FormField label={isAr ? 'ملاحظات (اختياري)' : 'Notes (Optional)'} error={classForm.errors.notes}>
                    <Input value={classForm.data.notes} onChange={(e) => classForm.setData('notes', e.target.value)} />
                </FormField>
            </FormDialog>

            {/* Bulk Generate Classes */}
            <FormDialog
                open={bulkDialog.isOpen}
                onOpenChange={bulkDialog.setOpen}
                title={t('academic.classes.bulk_create')}
                submitLabel={t('actions.generate')}
                processing={bulkSubmitting}
                isDirty={bulkForm.isDirty}
                onSubmit={submitBulk}
            >
                <FormField label={t('academic.offerings.academic_year')} required>
                    <select
                        value={bulkForm.data.academic_year_id}
                        onChange={(e) => bulkForm.setData('academic_year_id', e.target.value)}
                        className="h-9 rounded-md border bg-background px-3 text-sm"
                    >
                        {academicYears.map((y) => (
                            <option key={y.id} value={y.id}>
                                {localized(y)}
                            </option>
                        ))}
                    </select>
                </FormField>
                {hasMultipleBranches && (
                    <FormField label={t('academic.offerings.branch')} required>
                        <select
                            value={bulkForm.data.branch_id}
                            onChange={(e) => bulkForm.setData('branch_id', e.target.value)}
                            className="h-9 rounded-md border bg-background px-3 text-sm"
                        >
                            {branches.map((b) => (
                                <option key={b.id} value={b.id}>
                                    {localized(b)}
                                </option>
                            ))}
                        </select>
                    </FormField>
                )}
                <FormField label={t('academic.offerings.grade_level')} required>
                    <select
                        value={bulkForm.data.grade_level_id}
                        onChange={(e) => bulkForm.setData('grade_level_id', e.target.value)}
                        className="h-9 rounded-md border bg-background px-3 text-sm"
                    >
                        {gradeLevels.map((g) => (
                            <option key={g.id} value={g.id}>
                                {localized(g)}
                            </option>
                        ))}
                    </select>
                </FormField>
                <FormField label={t('academic.classes.section_name')} required>
                    <Input value={sectionsText} onChange={(e) => setSectionsText(e.target.value)} placeholder="A, B, C" />
                </FormField>
                <FormField label={t('academic.grade_levels.default_capacity')} required>
                    <Input
                        type="number"
                        min={1}
                        value={bulkForm.data.capacity}
                        onChange={(e) => bulkForm.setData('capacity', Number(e.target.value))}
                    />
                </FormField>
                <div className="space-y-2">
                    <Button type="button" variant="outline" size="sm" onClick={previewBulk}>
                        {isAr ? 'معاينة الفصول' : 'Preview Generated Classes'}
                    </Button>
                    {bulkPreview.length > 0 && (
                        <div className="max-h-36 space-y-1 overflow-y-auto rounded border p-2 text-xs">
                            {bulkPreview.map((row) => (
                                <div key={row.code} className="flex items-center justify-between">
                                    <span>
                                        {isAr ? row.name_ar : row.name_en} ({row.code})
                                    </span>
                                    <Badge variant={row.exists ? 'secondary' : 'default'}>
                                        {row.exists ? (isAr ? 'موجود مسبقاً' : 'Exists (skip)') : isAr ? 'جديد' : 'Will Create'}
                                    </Badge>
                                </div>
                            ))}
                        </div>
                    )}
                </div>
            </FormDialog>

            {/* Copy Structure From Previous Year */}
            <FormDialog
                open={copyDialog.isOpen}
                onOpenChange={copyDialog.setOpen}
                title={isAr ? 'نسخ هيكل الفصول من عام سابق' : 'Copy Class Structure From Previous Year'}
                description={
                    isAr
                        ? 'ينسخ الهيكل فقط (الصف، الشعبة، الكود، السعة) — لا ينسخ الطلاب أو التسجيلات أو الحضور أو الدرجات.'
                        : 'Copies structural metadata only (grade, section, code, capacity). Never copies student enrollments, attendance, or grades.'
                }
                submitLabel={isAr ? 'نسخ الهيكل' : 'Copy Structure'}
                processing={copyForm.processing}
                isDirty={copyForm.isDirty}
                onSubmit={submitCopy}
            >
                <FormField label={isAr ? 'العام الدراسي المصدر' : 'Source Academic Year'} required>
                    <select
                        value={copyForm.data.source_academic_year_id}
                        onChange={(e) => copyForm.setData('source_academic_year_id', e.target.value)}
                        className="h-9 rounded-md border bg-background px-3 text-sm"
                    >
                        {academicYears.map((y) => (
                            <option key={y.id} value={y.id}>
                                {localized(y)}
                            </option>
                        ))}
                    </select>
                </FormField>
                <FormField label={isAr ? 'العام الدراسي الهدف' : 'Target Academic Year'} required>
                    <select
                        value={copyForm.data.target_academic_year_id}
                        onChange={(e) => copyForm.setData('target_academic_year_id', e.target.value)}
                        className="h-9 rounded-md border bg-background px-3 text-sm"
                    >
                        {academicYears.map((y) => (
                            <option key={y.id} value={y.id}>
                                {localized(y)}
                            </option>
                        ))}
                    </select>
                </FormField>
                {hasMultipleBranches && (
                    <FormField label={t('academic.offerings.branch')} required>
                        <select
                            value={copyForm.data.branch_id}
                            onChange={(e) => copyForm.setData('branch_id', e.target.value)}
                            className="h-9 rounded-md border bg-background px-3 text-sm"
                        >
                            {branches.map((b) => (
                                <option key={b.id} value={b.id}>
                                    {localized(b)}
                                </option>
                            ))}
                        </select>
                    </FormField>
                )}
            </FormDialog>
        </>
    );
}
