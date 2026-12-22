import { Head, Link, router, useForm } from '@inertiajs/react';
import { AlertTriangle, BookOpen, Eye, ListChecks, Pencil, Plus, Tag } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { FormDialog } from '@/components/forms/form-dialog';
import { FormField } from '@/components/forms/form-field';
import { LtrText } from '@/components/shared/ltr-text';
import { PageHeader } from '@/components/shared/page-header';
import { StatCard } from '@/components/shared/stat-card';
import { StatusBadge } from '@/components/shared/status-badge';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useInstantSearch } from '@/hooks/use-instant-search';
import { useResourceDialog } from '@/hooks/use-resource-dialog';
import { useLocale } from '@/lib/i18n';

type Option = { id: number; name_en: string; name_ar: string; code?: string };

type SubjectRow = {
    id: number;
    name_ar: string;
    name_en: string;
    code: string;
    description: string | null;
    subject_category_id: number | null;
    academic_department_id: number | null;
    subject_type: string;
    delivery_nature?: string;
    display_color: string | null;
    display_order: number;
    status: string;
    available_years_count: number;
    available_grades_count: number;
    category?: Option | null;
    academic_department?: Option | null;
};

type Props = {
    subjects: { data: SubjectRow[]; links: Array<{ url: string | null; label: string; active: boolean }>; total: number };
    allSubjects: Option[];
    stats: { total: number; active: number; core: number; elective_optional: number; without_department: number };
    categories: Option[];
    departments: Option[];
    academicYears: Array<Option & { is_current?: boolean }>;
    defaultYearId: number | null;
    branches: Option[];
    grades: Option[];
    subjectTypes: string[];
    deliveryNatures: string[];
    offeringTypes: string[];
    statuses: string[];
    filters: { search: string; department_id: string; category_id: string; subject_type: string; status: string };
};

export default function SubjectsPage({
    subjects,
    allSubjects,
    stats,
    categories,
    departments,
    academicYears,
    defaultYearId,
    branches,
    grades,
    subjectTypes,
    deliveryNatures,
    offeringTypes,
    statuses,
    filters,
}: Props) {
    const { locale, t, localized, formatNumber } = useLocale();
    const isAr = locale === 'ar';
    const dialog = useResourceDialog<SubjectRow>();
    const [availOpen, setAvailOpen] = useState(false);
    const [availSubjectSearch, setAvailSubjectSearch] = useState('');

    const [search, setSearch] = useState(filters.search);
    const [deptId, setDeptId] = useState(filters.department_id);
    const [catId, setCatId] = useState(filters.category_id);
    const [type, setType] = useState(filters.subject_type);
    const [status, setStatus] = useState(filters.status);

    useInstantSearch('/academic/subjects', {
        search,
        department_id: deptId,
        category_id: catId,
        subject_type: type,
        status,
    });

    const form = useForm({
        name_en: '',
        name_ar: '',
        code: '',
        description: '',
        academic_department_id: '',
        subject_category_id: '',
        subject_type: 'core',
        delivery_nature: 'theoretical',
        display_color: '#1d4ed8',
        display_order: 1,
        status: 'active',
    });

    const availForm = useForm({
        academic_year_id: String(defaultYearId ?? academicYears[0]?.id ?? ''),
        branch_id: String(branches[0]?.id ?? ''),
        grade_level_ids: [] as number[],
        subject_ids: [] as number[],
        offering_type: 'required',
    });

    useBreadcrumbs([
        { title: t('navigation.academic_structure'), href: '/academic' },
        { title: t('navigation.subjects'), href: '/academic/subjects' },
    ]);

    const openCreate = () => {
        form.reset();
        form.clearErrors();
        dialog.openCreate();
    };

    const openEdit = (row: SubjectRow) => {
        form.setData({
            name_en: row.name_en,
            name_ar: row.name_ar,
            code: row.code,
            description: row.description ?? '',
            academic_department_id: row.academic_department_id ? String(row.academic_department_id) : '',
            subject_category_id: row.subject_category_id ? String(row.subject_category_id) : '',
            subject_type: row.subject_type,
            delivery_nature: row.delivery_nature ?? 'theoretical',
            display_color: row.display_color ?? '#1d4ed8',
            display_order: row.display_order,
            status: row.status,
        });
        form.clearErrors();
        dialog.openEdit(row);
    };

    const submit = (e: FormEvent) => {
        e.preventDefault();
        if (dialog.isEdit && dialog.editingItem) {
            form.put(`/academic/subjects/${dialog.editingItem.id}`, { onSuccess: () => dialog.close() });
            return;
        }
        form.post('/academic/subjects', { onSuccess: () => dialog.close() });
    };

    const submitAvail = (e: FormEvent) => {
        e.preventDefault();
        availForm.post('/academic/subjects/availability', {
            onSuccess: () => {
                setAvailOpen(false);
                availForm.setData('grade_level_ids', []);
                availForm.setData('subject_ids', []);
            },
        });
    };

    const toggleId = (field: 'grade_level_ids' | 'subject_ids', id: number) => {
        const cur = availForm.data[field];
        availForm.setData(field, cur.includes(id) ? cur.filter((x) => x !== id) : [...cur, id]);
    };

    const filteredAvailSubjects = allSubjects.filter((s) =>
        `${s.name_en} ${s.name_ar} ${s.code ?? ''}`.toLowerCase().includes(availSubjectSearch.toLowerCase()),
    );

    return (
        <>
            <Head title={t('navigation.subjects')} />
            <PageHeader
                title={t('navigation.subjects')}
                description={isAr ? 'الفهرس المركزي للمواد الدراسية، إتاحة المواد حسب الصفوف، المناهج، وخطط التغطية.' : 'Central subject catalog — create each subject once, manage availability, curricula, and coverage plans.'}
                actions={
                    <div className="flex flex-wrap gap-2">
                        <Button asChild size="sm" variant="outline">
                            <Link href="/academic/subject-categories">
                                <Tag className="me-1.5 h-4 w-4" />
                                {isAr ? 'إدارة التصنيفات' : 'Manage Categories'}
                            </Link>
                        </Button>
                        <Button size="sm" variant="secondary" onClick={() => setAvailOpen(true)}>
                            <ListChecks className="me-1.5 h-4 w-4" />
                            {isAr ? 'إدارة إتاحة المواد' : 'Manage Subject Availability'}
                        </Button>
                        <Button size="sm" onClick={openCreate}>
                            <Plus className="me-1.5 h-4 w-4" />
                            {isAr ? 'إضافة مادة' : 'Add Subject'}
                        </Button>
                    </div>
                }
            />

            <div className="mb-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
                <StatCard label={isAr ? 'إجمالي المواد' : 'Total Subjects'} value={formatNumber(stats.total)} icon={BookOpen} />
                <StatCard label={isAr ? 'المواد النشطة' : 'Active Subjects'} value={formatNumber(stats.active)} icon={BookOpen} />
                <StatCard label={isAr ? 'المواد الأساسية' : 'Core Subjects'} value={formatNumber(stats.core)} icon={ListChecks} />
                <StatCard label={isAr ? 'اختيارية / إثرائية' : 'Elective / Optional'} value={formatNumber(stats.elective_optional)} icon={Tag} />
                <StatCard label={isAr ? 'بدون قسم أكاديمي' : 'Without Department'} value={formatNumber(stats.without_department)} icon={AlertTriangle} />
            </div>

            <Card className="mb-4">
                <CardContent className="grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-5">
                    <Input value={search} onChange={(e) => setSearch(e.target.value)} placeholder={isAr ? 'بحث بالاسم أو الكود...' : 'Search by name or code...'} />
                    <select value={deptId} onChange={(e) => setDeptId(e.target.value)} className="h-9 rounded-md border bg-background px-2 text-sm">
                        <option value="">{isAr ? 'كل الأقسام الأكاديمية' : 'All Departments'}</option>
                        {departments.map((d) => <option key={d.id} value={d.id}>{localized(d)}</option>)}
                    </select>
                    <select value={type} onChange={(e) => setType(e.target.value)} className="h-9 rounded-md border bg-background px-2 text-sm">
                        <option value="">{isAr ? 'كل الأنواع' : 'All Types'}</option>
                        {subjectTypes.map((st) => <option key={st} value={st}>{st}</option>)}
                    </select>
                    <select value={catId} onChange={(e) => setCatId(e.target.value)} className="h-9 rounded-md border bg-background px-2 text-sm">
                        <option value="">{isAr ? 'كل التصنيفات' : 'All Categories'}</option>
                        {categories.map((c) => <option key={c.id} value={c.id}>{localized(c)}</option>)}
                    </select>
                    <select value={status} onChange={(e) => setStatus(e.target.value)} className="h-9 rounded-md border bg-background px-2 text-sm">
                        <option value="">{isAr ? 'كل الحالات' : 'All Statuses'}</option>
                        {statuses.map((s) => <option key={s} value={s}>{s}</option>)}
                    </select>
                </CardContent>
            </Card>

            <Card>
                <CardContent className="overflow-x-auto p-0">
                    <table className="w-full text-sm">
                        <thead className="border-b bg-muted/40 text-xs uppercase text-muted-foreground">
                            <tr>
                                <th className="p-3 text-start">{isAr ? 'المادة' : 'Subject'}</th>
                                <th className="p-3 text-start">{isAr ? 'الكود' : 'Code'}</th>
                                <th className="p-3 text-start">{isAr ? 'القسم الأكاديمي' : 'Department'}</th>
                                <th className="p-3 text-start">{isAr ? 'النوع / الطبيعة' : 'Type / Nature'}</th>
                                <th className="p-3 text-end">{isAr ? 'السنوات المتاحة' : 'Avail. Years'}</th>
                                <th className="p-3 text-end">{isAr ? 'الصفوف المتاحة' : 'Avail. Grades'}</th>
                                <th className="p-3 text-start">{isAr ? 'الحالة' : 'Status'}</th>
                                <th className="p-3 text-end">{isAr ? 'الإجراءات' : 'Actions'}</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y">
                            {subjects.data.map((row) => (
                                <tr key={row.id} className="hover:bg-muted/20">
                                    <td className="p-3">
                                        <Link href={`/academic/subjects/${row.id}`} className="flex items-center gap-2 font-semibold hover:underline">
                                            {row.display_color && <span className="h-2.5 w-2.5 rounded-full" style={{ backgroundColor: row.display_color }} />}
                                            <span>{localized(row)}</span>
                                        </Link>
                                    </td>
                                    <td className="p-3"><LtrText className="font-mono text-xs">{row.code}</LtrText></td>
                                    <td className="p-3 text-xs">{localized(row.academic_department) || '—'}</td>
                                    <td className="p-3">
                                        <div className="flex flex-wrap gap-1">
                                            <Badge variant="outline">{row.subject_type}</Badge>
                                            {row.delivery_nature && <Badge variant="secondary" className="text-[10px]">{row.delivery_nature}</Badge>}
                                        </div>
                                    </td>
                                    <td className="p-3 text-end font-mono">{row.available_years_count}</td>
                                    <td className="p-3 text-end font-mono">{row.available_grades_count}</td>
                                    <td className="p-3"><StatusBadge status={row.status} /></td>
                                    <td className="p-3 text-end">
                                        <div className="flex justify-end gap-1.5">
                                            <Button asChild size="sm" variant="outline">
                                                <Link href={`/academic/subjects/${row.id}`}>
                                                    <Eye className="me-1 h-3.5 w-3.5" />
                                                    {isAr ? 'التفاصيل' : 'Details'}
                                                </Link>
                                            </Button>
                                            <Button size="sm" variant="ghost" onClick={() => openEdit(row)}>
                                                <Pencil className="h-3.5 w-3.5" />
                                            </Button>
                                        </div>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </CardContent>
            </Card>

            {subjects.links.length > 3 && (
                <div className="mt-4 flex flex-wrap justify-end gap-1.5">
                    {subjects.links.map((link, idx) => (
                        <Button
                            key={idx}
                            size="sm"
                            variant={link.active ? 'default' : 'outline'}
                            disabled={!link.url}
                            onClick={() => link.url && router.visit(link.url, { preserveState: true })}
                            dangerouslySetInnerHTML={{ __html: link.label }}
                        />
                    ))}
                </div>
            )}

            {/* Create / Edit Subject Dialog (manual Subject Code) */}
            <FormDialog
                open={dialog.isOpen}
                onOpenChange={(o) => !o && dialog.close()}
                title={dialog.isEdit ? (isAr ? 'تعديل مادة دراسية' : 'Edit Subject') : (isAr ? 'إضافة مادة دراسية جديدة' : 'Add Subject')}
                onSubmit={submit}
                processing={form.processing}
            >
                <div className="grid gap-3 md:grid-cols-2">
                    <FormField label="Name (EN)" required error={form.errors.name_en}>
                        <Input value={form.data.name_en} onChange={(e) => form.setData('name_en', e.target.value)} required />
                    </FormField>
                    <FormField label="الاسم (AR)" required error={form.errors.name_ar}>
                        <Input dir="rtl" value={form.data.name_ar} onChange={(e) => form.setData('name_ar', e.target.value)} required />
                    </FormField>
                    <FormField label={isAr ? 'كود المادة (إدخال يدوي فريد)' : 'Subject Code (manual, unique)'} required error={form.errors.code}>
                        <Input value={form.data.code} onChange={(e) => form.setData('code', e.target.value)} placeholder="MATH, ARB, PHY..." required />
                    </FormField>
                    <FormField label={isAr ? 'القسم الأكاديمي' : 'Academic Department'} error={form.errors.academic_department_id}>
                        <select value={form.data.academic_department_id} onChange={(e) => form.setData('academic_department_id', e.target.value)} className="h-9 w-full rounded-md border bg-background px-3 text-sm">
                            <option value="">{t('common.none')}</option>
                            {departments.map((d) => <option key={d.id} value={d.id}>{localized(d)}</option>)}
                        </select>
                    </FormField>
                    <FormField label={isAr ? 'نوع المتطلب' : 'Subject Type'} required error={form.errors.subject_type}>
                        <select value={form.data.subject_type} onChange={(e) => form.setData('subject_type', e.target.value)} className="h-9 w-full rounded-md border bg-background px-3 text-sm">
                            {subjectTypes.map((st) => <option key={st} value={st}>{st}</option>)}
                        </select>
                    </FormField>
                    <FormField label={isAr ? 'طبيعة التدريس' : 'Delivery / Nature'} error={form.errors.delivery_nature}>
                        <select value={form.data.delivery_nature} onChange={(e) => form.setData('delivery_nature', e.target.value)} className="h-9 w-full rounded-md border bg-background px-3 text-sm">
                            {deliveryNatures.map((dn) => <option key={dn} value={dn}>{dn}</option>)}
                        </select>
                    </FormField>
                    <FormField label={isAr ? 'تصنيف المادة (اختياري)' : 'Subject Category (Optional)'} error={form.errors.subject_category_id}>
                        <select value={form.data.subject_category_id} onChange={(e) => form.setData('subject_category_id', e.target.value)} className="h-9 w-full rounded-md border bg-background px-3 text-sm">
                            <option value="">{t('common.none')}</option>
                            {categories.map((c) => <option key={c.id} value={c.id}>{localized(c)}</option>)}
                        </select>
                    </FormField>
                    <FormField label={isAr ? 'ترتيب العرض' : 'Display Order'} required error={form.errors.display_order}>
                        <Input type="number" min={1} value={form.data.display_order} onChange={(e) => form.setData('display_order', Number(e.target.value))} required />
                    </FormField>
                </div>
            </FormDialog>

            {/* Manage Subject Availability Modal */}
            <FormDialog
                open={availOpen}
                onOpenChange={setAvailOpen}
                title={isAr ? 'إدارة إتاحة المواد حسب الصف والعام الدراسي' : 'Manage Subject Availability'}
                onSubmit={submitAvail}
                processing={availForm.processing}
            >
                <div className="space-y-4">
                    <div className="grid gap-3 md:grid-cols-3">
                        <FormField label={isAr ? 'العام الدراسي' : 'Academic Year'} required>
                            <select value={availForm.data.academic_year_id} onChange={(e) => availForm.setData('academic_year_id', e.target.value)} className="h-9 w-full rounded-md border bg-background px-2 text-sm">
                                {academicYears.map((y) => <option key={y.id} value={y.id}>{localized(y)}</option>)}
                            </select>
                        </FormField>
                        {branches.length > 1 && (
                            <FormField label={isAr ? 'الفرع' : 'Branch'} required>
                                <select value={availForm.data.branch_id} onChange={(e) => availForm.setData('branch_id', e.target.value)} className="h-9 w-full rounded-md border bg-background px-2 text-sm">
                                    {branches.map((b) => <option key={b.id} value={b.id}>{localized(b)}</option>)}
                                </select>
                            </FormField>
                        )}
                        <FormField label={isAr ? 'نوع الإتاحة' : 'Offering Type'} required>
                            <select value={availForm.data.offering_type} onChange={(e) => availForm.setData('offering_type', e.target.value)} className="h-9 w-full rounded-md border bg-background px-2 text-sm">
                                {offeringTypes.map((ot) => <option key={ot} value={ot}>{ot}</option>)}
                            </select>
                        </FormField>
                    </div>

                    <div>
                        <div className="mb-1.5 text-xs font-semibold">{isAr ? 'اختر الصفوف الدراسية:' : 'Select Grade Level(s):'}</div>
                        <div className="grid max-h-32 gap-1.5 overflow-y-auto rounded-md border p-2 text-xs sm:grid-cols-3">
                            {grades.map((g) => (
                                <label key={g.id} className="flex items-center gap-1.5">
                                    <input type="checkbox" checked={availForm.data.grade_level_ids.includes(g.id)} onChange={() => toggleId('grade_level_ids', g.id)} />
                                    <span>{localized(g)}</span>
                                </label>
                            ))}
                        </div>
                    </div>

                    <div>
                        <div className="mb-1.5 flex items-center justify-between gap-2">
                            <span className="text-xs font-semibold">{isAr ? 'اختر المواد:' : 'Select Subject(s):'}</span>
                            <Input value={availSubjectSearch} onChange={(e) => setAvailSubjectSearch(e.target.value)} placeholder={isAr ? 'بحث في المواد...' : 'Search subjects...'} className="h-7 max-w-xs text-xs" />
                        </div>
                        <div className="grid max-h-40 gap-1.5 overflow-y-auto rounded-md border p-2 text-xs sm:grid-cols-2">
                            {filteredAvailSubjects.map((s) => (
                                <label key={s.id} className="flex items-center gap-1.5">
                                    <input type="checkbox" checked={availForm.data.subject_ids.includes(s.id)} onChange={() => toggleId('subject_ids', s.id)} />
                                    <span>{localized(s)} ({s.code})</span>
                                </label>
                            ))}
                        </div>
                    </div>
                </div>
            </FormDialog>
        </>
    );
}
